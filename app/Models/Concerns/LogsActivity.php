<?php

namespace App\Models\Concerns;

use App\Support\ActivityLogger;

/**
 * Logs created / updated / deleted / restored events of a model to the activity log,
 * with the changed fields (old -> new). Bulk query-builder updates and deletes fire no
 * model events, so they are not logged here.
 */
trait LogsActivity
{
    /** Never stored in the log. */
    protected static array $activitySecretFields = [
        'password', 'remember_token', 'setup_code_hash', 'setup_code_expires_at', 'setup_code_attempts',
    ];

    /** Changes to only these are not worth a log row. */
    protected static array $activityIgnoredFields = ['created_at', 'updated_at', 'deleted_at', 'last_login_at'];

    public static function bootLogsActivity(): void
    {
        static::created(fn($model) => $model->logModelActivity('created'));
        static::updated(fn($model) => $model->logModelActivity('updated'));

        static::deleted(function ($model) {
            $soft = method_exists($model, 'isForceDeleting') && !$model->isForceDeleting();
            $model->logModelActivity($soft ? 'deleted' : 'force_deleted');
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(fn($model) => $model->logModelActivity('restored'));
        }
    }

    protected function logModelActivity(string $event): void
    {
        $name = ActivityLogger::subjectName($this);
        $label = ActivityLogger::labelFor($this);

        if ($event === 'updated') {
            $changed = array_keys($this->getChanges());

            // A password change gets its own row, without any value.
            if (in_array('password', $changed, true)) {
                ActivityLogger::log('password_changed', "Password changed for {$name} \"{$label}\"", $this, [], null, 'auth');
            }

            $fields = array_values(array_diff($changed, static::$activitySecretFields, static::$activityIgnoredFields));
            if ($fields === []) {
                return;
            }

            $changes = [];
            foreach ($fields as $field) {
                $changes[$field] = [
                    'old' => $this->stringForLog($this->getOriginal($field)),
                    'new' => $this->stringForLog($this->getAttribute($field)),
                ];
            }

            ActivityLogger::log('updated', "Updated {$name} \"{$label}\"", $this, ['changes' => $changes]);

            return;
        }

        $verb = [
            'created' => 'Created',
            'deleted' => 'Deleted',
            'force_deleted' => 'Permanently deleted',
            'restored' => 'Restored',
        ][$event];

        ActivityLogger::log($event, "{$verb} {$name} \"{$label}\"", $this);
    }

    private function stringForLog(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_array($value) || is_object($value)) {
            return mb_substr(json_encode($value, JSON_UNESCAPED_UNICODE), 0, 300);
        }

        return mb_substr((string) $value, 0, 300);
    }
}
