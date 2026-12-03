<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\User;

class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSg() || $user->isDirector();
    }

    public function view(User $user, Activity $activity): bool
    {
        return $user->canAccessDirection($activity->direction_id);
    }

    public function create(User $user): bool
    {
        return $user->isSg() || $user->isDirector();
    }

    public function update(User $user, Activity $activity): bool
    {
        return $user->isSg()
            ? $user->canAccessDirection($activity->direction_id)
            : $user->isDirector() && $user->canAccessDirection($activity->direction_id);
    }

    public function delete(User $user, Activity $activity): bool
    {
        return $this->update($user, $activity);
    }

    public function restore(User $user, Activity $activity): bool
    {
        return $this->update($user, $activity);
    }

    public function forceDelete(User $user, Activity $activity): bool
    {
        return $this->update($user, $activity);
    }

    public function manage(User $user, Activity $activity): bool
    {
        if ($user->isSg()) {
            return $user->canAccessDirection($activity->direction_id);
        }

        if ($user->isDirector()) {
            return $user->canAccessDirection($activity->direction_id);
        }

        return false;
    }
}
