<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rider;
use App\Services\Admin\RiderService;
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

    public function edit(int $id)
    {
        return view('admin.riders.form', [
            'rider' => $this->riderService->getRider($id),
            'groups' => $this->riderService->groupOptions(),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30', Rule::unique('tbl_riders', 'phone')->ignore($id)],
            'email' => ['nullable', 'required_with:password', 'email', 'max:191', Rule::unique('tbl_riders', 'email')->ignore($id)],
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
}
