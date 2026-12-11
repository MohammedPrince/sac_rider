<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

/**
 * Writes rows to tbl_activity_logs. Logging must never break the action being
 * logged, so every failure is reported and swallowed.
 */
class ActivityLogger
{
    /** Model class => [readable name, category]. */
    public const SUBJECTS = [
        \App\Models\Admin::class => ['admin account', 'admins'],
        \App\Models\Rider::class => ['rider', 'riders'],
        \App\Models\Group::class => ['group', 'riders'],
        \App\Models\Workout::class => ['workout', 'training'],
        \App\Models\Plan::class => ['plan', 'training'],
        \App\Models\PlanAssignment::class => ['plan assignment', 'training'],
        \App\Models\Announcement::class => ['announcement', 'club'],
        \App\Models\AppRelease::class => ['app release', 'system'],
    ];

    public static function log(
        string $action,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?array $actor = null,
        ?string $category = null
    ): void {
        try {
            $actor ??= self::currentActor();

            ActivityLog::create([
                'actor_type' => $actor['type'],
                'actor_id' => $actor['id'],
                'actor_name' => $actor['name'],
                'action' => $action,
                'category' => $category ?? ($subject ? (self::SUBJECTS[$subject::class][1] ?? null) : null),
                'description' => Str::limit($description, 495),
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'properties' => $properties ?: null,
                'ip_address' => request()?->ip(),
                'user_agent' => Str::limit((string) request()?->userAgent(), 250, ''),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** @return array{type: string, id: ?int, name: ?string} */
    public static function currentActor(): array
    {
        $admin = Auth::guard('admin')->user();
        if ($admin) {
            return self::actorFor($admin);
        }

        // Rider API: auth:sanctum makes the rider the default guard's user.
        $rider = request()?->is('api/*') ? request()->user() : null;

        return $rider instanceof \App\Models\Rider
            ? ['type' => 'rider', 'id' => $rider->id, 'name' => $rider->full_name]
            : ['type' => 'system', 'id' => null, 'name' => null];
    }

    public static function actorFor(Admin $admin): array
    {
        return ['type' => 'admin', 'id' => $admin->id, 'name' => $admin->name];
    }

    public static function guest(?string $name): array
    {
        return ['type' => 'guest', 'id' => null, 'name' => $name];
    }

    public static function subjectName(Model $model): string
    {
        return self::SUBJECTS[$model::class][0] ?? Str::snake(class_basename($model), ' ');
    }

    /** A short readable label for a record: its name or title, else #id. */
    public static function labelFor(Model $model): string
    {
        foreach (['name', 'full_name', 'title_en', 'username'] as $field) {
            if (!empty($model->{$field})) {
                return (string) $model->{$field};
            }
        }

        return '#' . $model->getKey();
    }
}
