<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\ActivityVersion;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

class ActivityVersionService
{
    public function createBaseline(Activity $activity, User $actor): ActivityVersion
    {
        return $activity->versions()->create([
            'version_number' => 1,
            'changed_by' => $actor->id,
            'change_reason' => 'Création de l’activité',
            'snapshot' => [
                'schema_version' => 1,
                'kind' => 'baseline',
                'state' => $this->captureState($activity),
            ],
            'created_at' => now(),
        ]);
    }

    /**
     * @param  Closure(Activity): void  $applyChange
     */
    public function recordChange(
        Activity $activity,
        User $actor,
        Closure $applyChange,
        ?string $reason = null,
    ): ?ActivityVersion {
        return DB::transaction(function () use ($activity, $actor, $applyChange, $reason): ?ActivityVersion {
            $lockedActivity = Activity::query()
                ->lockForUpdate()
                ->findOrFail($activity->getKey());

            $previousState = $this->captureState($lockedActivity);
            $latestVersion = $lockedActivity->versions()
                ->orderByDesc('version_number')
                ->lockForUpdate()
                ->first();

            if ($latestVersion === null) {
                $latestVersion = $lockedActivity->versions()->create([
                    'version_number' => 1,
                    'changed_by' => $actor->id,
                    'change_reason' => 'État de référence avant le premier changement suivi',
                    'snapshot' => [
                        'schema_version' => 1,
                        'kind' => 'baseline',
                        'state' => $previousState,
                    ],
                    'created_at' => now(),
                ]);
            }

            $applyChange($lockedActivity);
            $lockedActivity->refresh();

            $currentState = $this->captureState($lockedActivity);
            $changes = [];

            foreach ($currentState as $field => $newValue) {
                $oldValue = $previousState[$field];

                if ($oldValue !== $newValue) {
                    $changes[$field] = [
                        'from' => $oldValue,
                        'to' => $newValue,
                    ];
                }
            }

            if ($changes === []) {
                return null;
            }

            return $lockedActivity->versions()->create([
                'version_number' => (int) $latestVersion->version_number + 1,
                'changed_by' => $actor->id,
                'change_reason' => $reason,
                'snapshot' => [
                    'schema_version' => 1,
                    'kind' => 'changes',
                    'changes' => $changes,
                ],
                'created_at' => now(),
            ]);
        });
    }

    /**
     * @return array{
     *     direction_id: int,
     *     category_id: int|null,
     *     title: string,
     *     description: string|null,
     *     location: string|null,
     *     start_at: string|null,
     *     end_at: string|null,
     *     has_time: bool,
     *     priority: string,
     *     status: string
     * }
     */
    private function captureState(Activity $activity): array
    {
        return [
            'direction_id' => (int) $activity->direction_id,
            'category_id' => $activity->category_id === null ? null : (int) $activity->category_id,
            'title' => $activity->title,
            'description' => $activity->description,
            'location' => $activity->location,
            'start_at' => $activity->start_at?->format('Y-m-d H:i:s'),
            'end_at' => $activity->end_at?->format('Y-m-d H:i:s'),
            'has_time' => (bool) $activity->has_time,
            'priority' => $activity->priority,
            'status' => $activity->status,
        ];
    }
}
