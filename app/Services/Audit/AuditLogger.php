<?php

declare(strict_types=1);

namespace App\Services\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuditLogger
{
    /**
     * Fail-safe audit logging. Uses Spatie Activitylog when available,
     * otherwise falls back to Laravel's log so nothing is ever lost
     * and the primary operation never crashes.
     *
     * @param  array<string, mixed>  $properties
     */
    public function log(string $event, ?Model $subject = null, ?Model $causer = null, array $properties = []): void
    {
        try {
            if (function_exists('activity')) {
                $activity = activity('scraping');

                if ($subject !== null) {
                    $activity->performedOn($subject);
                }

                if ($causer !== null) {
                    $activity->causedBy($causer);
                }

                if ($properties !== []) {
                    $activity->withProperties($properties);
                }

                $activity->log($event);

                return;
            }
        } catch (Throwable $e) {
            Log::warning('Activitylog unavailable; falling back to standard log.', [
                'error' => $e->getMessage(),
            ]);
        }

        Log::info('scraping.audit', [
            'event' => $event,
            'subject_id' => $subject?->getKey(),
            'causer_id' => $causer?->getKey(),
            'properties' => $properties,
        ]);
    }
}