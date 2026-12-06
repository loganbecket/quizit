<?php

namespace App\Policies;

use App\Models\StudySet;
use App\Models\User;

class StudySetPolicy
{
    /**
     * Determine whether the user can view the set.
     */
    public function view(User $user, StudySet $studySet): bool
    {
        return $user->id === $studySet->user_id;
    }

    /**
     * Determine whether the user can update the set.
     */
    public function update(User $user, StudySet $studySet): bool
    {
        return $user->id === $studySet->user_id;
    }

    /**
     * Determine whether the user can delete the set.
     */
    public function delete(User $user, StudySet $studySet): bool
    {
        return $user->id === $studySet->user_id;
    }
}
