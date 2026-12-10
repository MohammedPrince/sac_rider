<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\Admin\PlanService;
use App\Support\Training;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlanController extends Controller
{
    public function __construct(protected PlanService $planService)
    {
    }

    public function index()
    {
        return view('admin.plans.index', ['plans' => $this->planService->getPlans()]);
    }

    public function show(int $id)
    {
        return view('admin.plans.show', [
            'plan' => $this->planService->getPlan($id),
            'riders' => $this->planService->riderOptions(),
            'groups' => $this->planService->groupOptions(),
        ]);
    }

    public function create()
    {
        return $this->form(null);
    }

    public function edit(int $id)
    {
        return $this->form($this->planService->getPlan($id));
    }

    public function store(Request $request)
    {
        $result = $this->planService->savePlan(null, $this->validated($request), (array) $request->input('grid', []));

        return $result['success']
            ? redirect()->route('admin.plans.show', $result['plan']->id)->with('success', $result['message'])
            : back()->withInput()->with('error', $result['message']);
    }

    public function update(Request $request, int $id)
    {
        $result = $this->planService->savePlan($id, $this->validated($request), (array) $request->input('grid', []));

        return $this->redirectWith($result, 'admin.plans.show', [$id]);
    }

    public function assign(Request $request, int $id)
    {
        $data = $request->validate([
            'target_type' => ['required', Rule::in(['rider', 'group'])],
            'rider_id' => ['required_if:target_type,rider', 'nullable', 'integer', 'exists:tbl_riders,id'],
            'group_id' => ['required_if:target_type,group', 'nullable', 'integer', 'exists:tbl_groups,id'],
            'start_date' => ['required', 'date'],
        ]);

        return $this->redirectWith($this->planService->assignPlan($id, $data), 'admin.plans.show', [$id]);
    }

    public function unassign(int $id, int $assignment)
    {
        return $this->redirectWith($this->planService->removeAssignment($id, $assignment), 'admin.plans.show', [$id]);
    }

    public function destroy(int $id)
    {
        return $this->redirectWith($this->planService->deletePlan($id), 'admin.plans.index');
    }

    private function form(?Plan $plan)
    {
        return view('admin.plans.form', [
            'plan' => $plan,
            'grid' => $plan ? $plan->grid() : [],
            'workouts' => $this->planService->workoutOptions(),
        ]);
    }

    private function validated(Request $request): array
    {
        $request->validate([
            'grid' => ['nullable', 'array'],
            'grid.*' => ['array'],
            'grid.*.*' => ['nullable', 'integer', 'exists:tbl_workouts,id'],
        ]);

        return $request->validate([
            'title_en' => ['required', 'string', 'max:150'],
            'title_ar' => ['required', 'string', 'max:150'],
            'description_en' => ['nullable', 'string', 'max:3000'],
            'description_ar' => ['nullable', 'string', 'max:3000'],
            'level' => ['required', Rule::in(Training::LEVELS)],
            'weeks' => ['required', 'integer', 'between:1,' . Plan::MAX_WEEKS],
            'rides_per_week' => ['nullable', 'string', 'max:20'],
            'equipment' => ['required', Rule::in(Training::EQUIPMENT)],
            'visibility' => ['required', Rule::in(Training::VISIBILITIES)],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
