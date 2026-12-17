<?php

namespace App\Policies;

use App\Models\Guardian;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class GuardianPolicy extends SchoolOwnedPolicy
{
    protected function module(): string
    {
        return 'guardians';
    }

    /**
     * A shared guardian can be seen and corrected by every school with a linked student…
     */
    protected function sameSchool(User $user, Model $record): bool
    {
        $schoolId = $user->actingSchoolId();

        return $user->isPlatformUser() || ($schoolId !== null && $record instanceof Guardian && $record->isVisibleIn($schoolId));
    }

    /**
     * …but only the school that created the record can delete it.
     */
    public function delete(User $user, Model $record): bool
    {
        return parent::delete($user, $record) && $user->mayActIn($record->getAttribute('school_id'));
    }

    /**
     * Inviting a guardian to the portal creates a user account.
     */
    public function invite(User $user, Guardian $guardian): bool
    {
        return $this->update($user, $guardian) && $user->hasPermission('users.create');
    }
}
