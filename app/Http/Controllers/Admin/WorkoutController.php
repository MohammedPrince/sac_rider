<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\WorkoutService;
use App\Support\Training;
use App\Support\WorkoutSteps;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkoutController extends Controller
{
    public function __construct(protected WorkoutService $workoutService)
    {
    }

    public function index(Request $request)
    {
        $type = in_array($request->query('type'), Training::WORKOUT_TYPES, true) ? $request->query('type') : null;
        $search = trim((string) $request->query('q')) ?: null;

        return view('admin.workouts.index', [
            'workouts' => $this->workoutService->getWorkouts($type, $search),
            'type' => $type,
            'search' => $search,
        ]);
    }

    public function create()
    {
        return view('admin.workouts.form', ['workout' => null]);
    }

    public function edit(int $id)
    {
        return view('admin.workouts.form', ['workout' => $this->workoutService->getWorkout($id)]);
    }

    public function store(Request $request)
    {
        $result = $this->workoutService->saveWorkout(null, $this->validated($request));

        return $result['success']
            ? redirect()->route('admin.workouts.edit', $result['workout']->id)->with('success', $result['message'])
            : back()->withInput()->with('error', $result['message']);
    }

    public function update(Request $request, int $id)
    {
        return $this->redirectWith($this->workoutService->saveWorkout($id, $this->validated($request)), 'admin.workouts.edit', [$id]);
    }

    public function duplicate(int $id)
    {
        $result = $this->workoutService->duplicateWorkout($id);

        return $result['success']
            ? redirect()->route('admin.workouts.edit', $result['workout']->id)->with('success', $result['message'])
            : back()->with('error', $result['message']);
    }

    public function destroy(int $id)
    {
        return $this->redirectWith($this->workoutService->deleteWorkout($id), 'admin.workouts.index');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title_en' => ['required', 'string', 'max:150'],
            'title_ar' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(Training::WORKOUT_TYPES)],
            'visibility' => ['required', Rule::in(Training::VISIBILITIES)],
            'description_en' => ['nullable', 'string', 'max:3000'],
            'description_ar' => ['nullable', 'string', 'max:3000'],
            'is_active' => ['required', 'boolean'],
            'steps_json' => ['required', 'string', 'max:60000'],
        ]);

        $data['steps'] = WorkoutSteps::normalize($data['steps_json']);
        unset($data['steps_json']);

        return $data;
    }
}
