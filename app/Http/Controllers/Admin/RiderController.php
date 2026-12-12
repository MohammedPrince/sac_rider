<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rider;
use App\Services\Admin\RiderService;
use App\Support\Baserow\RegistrationForm;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RiderController extends Controller
{
    public function __construct(protected RiderService $riderService)
    {
    }

    public function index(Request $request)
    {
        $status = in_array($request->query('status'), Rider::STATUSES, true) ? $request->query('status') : null;
        $search = trim((string) $request->query('q')) ?: null;

        return view('admin.riders.index', [
            'riders' => $this->riderService->getRiders($status, $search),
            'counts' => $this->riderService->statusCounts(),
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function show(int $id)
    {
        return view('admin.riders.show', ['rider' => $this->riderService->getRider($id)]);
    }

    public function create()
    {
        return view('admin.riders.create', ['groups' => $this->riderService->groupOptions()]);
    }

    /** Saves the rider here and sends the registration (with the photo) to the club's Baserow form. */
    public function store(Request $request)
    {
        Phone::normalizeInput($request);
        $data = $request->validate([
            // Saved in tbl_riders (and sent to the form)
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'regex:' . Phone::ANY_PATTERN, Rule::unique('tbl_riders', 'phone')],
            'email' => ['nullable', 'email', 'max:191', Rule::unique('tbl_riders', 'email')],
            'birth_date' => ['required', 'date', 'before:today'],
            'city' => ['required', Rule::in(array_keys(RegistrationForm::CITIES))],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'language' => ['required', Rule::in(['en', 'ar'])],
            'status' => ['required', Rule::in(['approved', 'pending'])],
            'bike_type' => ['required', Rule::in(Rider::BIKE_TYPES)],
            'weight_kg' => ['nullable', 'numeric', 'between:25,200'],
            'ftp_watts' => ['nullable', 'integer', 'between:50,600'],
            'threshold_hr' => ['nullable', 'integer', 'between:90,220'],
            'max_hr' => ['nullable', 'integer', 'between:100,230'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'group_ids' => ['nullable', 'array'],
            'group_ids.*' => ['integer', 'exists:tbl_groups,id'],
            // Sent to the registration form only
            'skill_level' => ['required', Rule::in(array_keys(RegistrationForm::SKILLS))],
            'emergency_name' => ['required', 'string', 'max:150'],
            'emergency_phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ]{7,19}$/'],
            'blood_type' => ['required', Rule::in(array_keys(RegistrationForm::BLOOD_TYPES))],
            'medical_notes' => ['required', 'string', 'max:2000'],
            'address' => ['required', 'string', 'max:255'],
            'has_passport' => ['required', Rule::in(array_keys(RegistrationForm::PASSPORT))],
            'passport_expiry' => ['nullable', 'required_if:has_passport,yes', 'date'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'terms' => ['accepted'],
        ]);

        $result = $this->riderService->createRider($data, $request->file('photo'));

        if (!$result['success']) {
            return back()->withInput()->with('error', $result['message']);
        }

        return redirect()->route('admin.riders.show', $result['id'])
            ->with('success', $result['message'])
            ->with('setup_code', $result['code']);
    }

    public function edit(int $id)
    {
        return view('admin.riders.form', [
            'rider' => $this->riderService->getRider($id),
            'groups' => $this->riderService->groupOptions(),
        ]);
    }

    public function update(Request $request, int $id)
    {
        Phone::normalizeInput($request);
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'regex:' . Phone::ANY_PATTERN, Rule::unique('tbl_riders', 'phone')->ignore($id)],
            'email' => ['nullable', 'email', 'max:191', Rule::unique('tbl_riders', 'email')->ignore($id)],
            // The rider's app password; blank keeps the current one.
            'password' => ['nullable', 'string', 'min:8', 'max:255', 'confirmed'],
            'city' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'weight_kg' => ['nullable', 'numeric', 'between:25,200'],
            'bike_type' => ['required', Rule::in(Rider::BIKE_TYPES)],
            'ftp_watts' => ['nullable', 'integer', 'between:50,600'],
            'threshold_hr' => ['nullable', 'integer', 'between:90,220'],
            'max_hr' => ['nullable', 'integer', 'between:100,230'],
            'language' => ['required', Rule::in(['en', 'ar'])],
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'group_ids' => ['nullable', 'array'],
            'group_ids.*' => ['integer', 'exists:tbl_groups,id'],
        ]);

        return $this->redirectWith($this->riderService->updateRider($id, $data), 'admin.riders.show', [$id]);
    }

    public function changeStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject', 'suspend', 'reactivate'])],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $result = $this->riderService->changeStatus($id, $data['action'], $data['note'] ?? null);

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /** Turns the app on or off for this rider only (they stay signed in and see the club's message). */
    public function appAccess(Request $request, int $id)
    {
        $data = $request->validate(['enabled' => ['required', Rule::in(['0', '1'])]]);
        $result = $this->riderService->setAppAccess($id, $data['enabled'] === '1');

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /** The admin sets a new app password for the rider (rider page, "App sign-in"). Signs them out on every phone. */
    public function changePassword(Request $request, int $id)
    {
        $data = $request->validate(['password' => ['required', 'string', 'min:8', 'max:255', 'confirmed']]);
        $result = $this->riderService->changePassword($id, $data['password']);

        return redirect()->to(route('admin.riders.show', $id) . '#app-access')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /** Makes a one-time setup code; the rider page shows it once (flash), never again. */
    public function resetPassword(int $id)
    {
        $result = $this->riderService->resetPassword($id);

        return redirect()->route('admin.riders.show', $id)
            ->with($result['success'] ? 'success' : 'error', $result['message'])
            ->with('setup_code', $result['code'] ?? null);
    }

    public function destroy(int $id)
    {
        return $this->redirectWith($this->riderService->deleteRider($id), 'admin.riders.index');
    }

    /** The riders ticked on the list ("Delete selected"). */
    public function destroyMany(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:200'],
            'ids.*' => ['integer', 'distinct'],
        ]);

        return back()->with(...$this->flash($this->riderService->deleteRiders($data['ids'])));
    }

    private function flash(array $result): array
    {
        return [$result['success'] ? 'success' : 'error', $result['message']];
    }
}
