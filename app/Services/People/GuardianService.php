<?php

namespace App\Services\People;

use App\Enums\GuardianRelationship;
use App\Models\Guardian;
use App\Models\Student;
use App\Services\Audit\AuditLogger;
use App\Services\Users\SessionTerminator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Links guardians to students. Every student with guardians has exactly one primary guardian.
 */
class GuardianService
{
    public function __construct(
        private AuditLogger $audit,
        private SessionTerminator $sessions,
    ) {}

    /**
     * An existing guardian of the current school (siblings share one) matched by exact phone
     * (through its blind index) or email.
     */
    public function findMatching(?string $phone, ?string $email): ?Guardian
    {
        $phoneIndex = $phone !== null && $phone !== '' ? (new Guardian)->blindIndexFor('phone', $phone) : null;
        $email = $email !== null && $email !== '' ? Str::lower(trim($email)) : null;

        if ($phoneIndex === null && $email === null) {
            return null;
        }

        return Guardian::query()
            ->where(function ($query) use ($phoneIndex, $email): void {
                if ($phoneIndex !== null) {
                    $query->where('phone_index', $phoneIndex);
                }

                if ($email !== null) {
                    $query->orWhere('email', $email);
                }
            })
            ->first();
    }

    public function link(Student $student, Guardian $guardian, GuardianRelationship $relationship, bool $isPrimary, bool $isEmergencyContact = true): void
    {
        if (! $guardian->isVisibleIn($student->school_id)) {
            throw ValidationException::withMessages(['guardian_id' => __('The guardian must belong to the student\'s school.')]);
        }

        DB::transaction(function () use ($student, $guardian, $relationship, $isPrimary, $isEmergencyContact): void {
            $makePrimary = $isPrimary || ! $student->guardians()->wherePivot('is_primary', true)->whereKeyNot($guardian->id)->exists();

            if ($makePrimary) {
                $student->guardians()->newPivotStatement()
                    ->where('student_id', $student->id)
                    ->update(['is_primary' => false]);
            }

            $student->guardians()->syncWithoutDetaching([
                $guardian->id => [
                    'relationship' => $relationship->value,
                    'is_primary' => $makePrimary,
                    'is_emergency_contact' => $isEmergencyContact,
                ],
            ]);
        });

        $this->audit->log('student.guardian_linked', $student, [], [
            'guardian_id' => $guardian->id,
            'relationship' => $relationship->value,
            'is_primary' => $isPrimary,
        ]);
    }

    /**
     * Fold a duplicate into the guardian to keep: its student links and portal account move
     * over, then it is soft-deleted. If both have an account, the kept guardian's stays and the
     * duplicate's is deactivated. Contact details of the kept guardian are not changed.
     */
    public function merge(Guardian $keep, Guardian $duplicate): void
    {
        DB::transaction(function () use ($keep, $duplicate): void {
            $links = DB::table('guardian_student')->where('guardian_id', $duplicate->id)->lockForUpdate()->get();

            foreach ($links as $link) {
                $existing = DB::table('guardian_student')->where('guardian_id', $keep->id)->where('student_id', $link->student_id);
                $current = (clone $existing)->first();
                DB::table('guardian_student')->where('guardian_id', $duplicate->id)->where('student_id', $link->student_id)->delete();

                if ($current === null) {
                    DB::table('guardian_student')->insert([...(array) $link, 'guardian_id' => $keep->id]);
                } else {
                    $existing->update([
                        'is_primary' => $current->is_primary || $link->is_primary,
                        'is_emergency_contact' => $current->is_emergency_contact || $link->is_emergency_contact,
                    ]);
                }
            }

            $account = $duplicate->user;

            if ($account !== null) {
                $duplicate->forceFill(['user_id' => null])->save();

                if ($keep->user_id === null) {
                    $keep->forceFill(['user_id' => $account->id])->save();
                } else {
                    $account->update(['is_active' => false]);
                    $this->sessions->signOutEverywhere($account);
                }
            }

            $duplicate->delete();

            $this->audit->log('guardian.merged', $keep, ['duplicate_id' => $duplicate->id], [
                'student_ids' => $links->pluck('student_id')->all(),
                'account' => match (true) {
                    $account === null => 'none',
                    $keep->user_id === $account->id => 'moved',
                    default => 'deactivated',
                },
            ]);
        });
    }

    /**
     * Remove the link; if the primary guardian is removed another guardian becomes primary.
     */
    public function unlink(Student $student, Guardian $guardian): void
    {
        DB::transaction(function () use ($student, $guardian): void {
            $student->guardians()->detach($guardian->id);

            if (! $student->guardians()->wherePivot('is_primary', true)->exists()) {
                $next = $student->guardians()->first();

                if ($next !== null) {
                    $student->guardians()->updateExistingPivot($next->id, ['is_primary' => true]);
                }
            }
        });

        $this->audit->log('student.guardian_unlinked', $student, ['guardian_id' => $guardian->id]);
    }
}
