<?php

namespace App\Providers;

use App\Database\Connectors\ResilientMariaDbConnector;
use App\Database\Connectors\ResilientMySqlConnector;
use App\Models\ActivityLog;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind('db.connector.mysql', fn () => new ResilientMySqlConnector);
        $this->app->bind('db.connector.mariadb', fn () => new ResilientMariaDbConnector);
    }

    public function boot(): void
    {
        // Release DB connections immediately when each request finishes so shared MySQL slots are freed promptly.
        // Tests mein disconnect na karein — RefreshDatabase ka transaction wrap toot jata hai.
        $this->app->terminating(function () {
            if ($this->app->runningUnitTests()) {
                return;
            }

            try {
                DB::disconnect();
            } catch (Throwable) {
                // Ignore cleanup failures if no connection was open
            }
        });
        $writeActivity = function (
            string $action,
            Model $model,
            array $oldValues = [],
            array $newValues = []
        ) {
            try {
                if (!str_starts_with(get_class($model), 'App\\Models\\')) {
                    return;
                }

                $excludedTables = [
                    'activity_logs',
                    'backups',
                    'sessions',
                    'cache',
                    'cache_locks',
                    'jobs',
                    'job_batches',
                    'failed_jobs',
                    'password_reset_tokens',
                ];

                if (in_array($model->getTable(), $excludedTables, true)) {
                    return;
                }

                $sensitiveFields = [
                    'password',
                    'plain_password',
                    'remember_token',
                    'token',
                    'api_key',
                    'secret',
                    'otp',
                ];

                $cleanValues = function (array $values) use ($sensitiveFields) {
                    foreach ($values as $key => $value) {
                        $field = strtolower((string) $key);

                        foreach ($sensitiveFields as $sensitive) {
                            if (
                                $field === $sensitive ||
                                str_contains($field, $sensitive)
                            ) {
                                unset($values[$key]);
                                continue 2;
                            }
                        }
                    }

                    return $values;
                };

                $user = Auth::user();

                ActivityLog::create([
                    'model_type' => get_class($model),
                    'record_id' => $model->getKey()
                        ? (string) $model->getKey()
                        : null,
                    'action' => $action,
                    'old_values' => $cleanValues($oldValues),
                    'new_values' => $cleanValues($newValues),
                    'causer_id' => $user?->getAuthIdentifier(),
                    'causer_name' => $user?->name,
                ]);

            } catch (Throwable $e) {
                report($e);
            }
        };

        Event::listen('eloquent.created: *', function ($eventName, $models) use ($writeActivity) {
            $model = $models[0] ?? null;

            if ($model instanceof Model) {
                $writeActivity('created', $model, [], $model->getAttributes());
            }
        });

        Event::listen('eloquent.updated: *', function ($eventName, $models) use ($writeActivity) {
            $model = $models[0] ?? null;

            if ($model instanceof Model) {
                $writeActivity(
                    'updated',
                    $model,
                    $model->getOriginal(),
                    $model->getChanges()
                );
            }
        });

        Event::listen('eloquent.deleted: *', function ($eventName, $models) use ($writeActivity) {
            $model = $models[0] ?? null;

            if ($model instanceof Model) {
                $writeActivity(
                    'deleted',
                    $model,
                    $model->getOriginal(),
                    []
                );
            }
        });
    }
}
