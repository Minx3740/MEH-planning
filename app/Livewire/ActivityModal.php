<?php

namespace App\Livewire;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class ActivityModal extends Component
{
    private const UNAVAILABLE_MESSAGE = 'Cette activité n’est pas disponible.';

    #[Locked]
    public bool $isOpen = false;

    #[Locked]
    public ?int $activityId = null;

    #[Locked]
    public ?string $errorMessage = null;

    #[On('activity-modal:open')]
    public function open(mixed $activityId): void
    {
        $this->reset(['activityId', 'errorMessage']);
        $this->isOpen = true;

        if (! is_int($activityId) && ! is_string($activityId)) {
            $this->errorMessage = self::UNAVAILABLE_MESSAGE;

            return;
        }

        $validatedActivityId = filter_var(
            $activityId,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]],
        );

        if ($validatedActivityId === false || ! $this->canViewAsDirector()) {
            $this->errorMessage = self::UNAVAILABLE_MESSAGE;

            return;
        }

        $this->activityId = $validatedActivityId;
    }

    public function close(): void
    {
        $this->reset(['isOpen', 'activityId', 'errorMessage']);
    }

    public function render(): View
    {
        $activity = null;

        if ($this->isOpen && $this->activityId !== null) {
            $activity = $this->findAuthorizedActivity();

            if ($activity === null) {
                $this->activityId = null;
                $this->errorMessage = self::UNAVAILABLE_MESSAGE;
            }
        }

        return view('livewire.activity-modal', [
            'activity' => $activity,
        ]);
    }

    private function canViewAsDirector(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->isDirector()
            && $user->direction_id !== null
            && Gate::forUser($user)->allows('viewAny', Activity::class);
    }

    private function findAuthorizedActivity(): ?Activity
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $this->canViewAsDirector()) {
            return null;
        }

        $activity = Activity::query()
            ->whereKey($this->activityId)
            ->where('direction_id', $user->direction_id)
            ->where('status', 'PUBLISHED')
            ->whereNull('archived_at')
            ->with([
                'category:id,name',
                'people:id,activity_id,person_type,full_name,participation_role',
            ])
            ->first();

        if ($activity === null || Gate::forUser($user)->denies('view', $activity)) {
            return null;
        }

        return $activity;
    }
}
