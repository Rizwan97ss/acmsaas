<?php

use App\Models\AuditLog;
use App\Models\Guardian;
use App\Models\School;
use App\Models\Student;
use App\Models\User;

/** @return array{0: School, 1: School, 2: Guardian} A guardian of $home with a child in both schools. */
function sharedGuardian(): array
{
    [$home, $other] = School::factory()->count(2)->create();
    $guardian = Guardian::factory()->create(['school_id' => $home->id]);

    foreach ([$home, $other] as $school) {
        $guardian->students()->withoutGlobalScopes()->attach(Student::factory()->create(['school_id' => $school->id])->id, ['relationship' => 'mother', 'is_primary' => true, 'is_emergency_contact' => false]);
    }

    return [$home, $other, $guardian];
}

test('a guardian is visible in every school where they have a child, and nowhere else', function () {
    [, $other, $guardian] = sharedGuardian();
    $unrelated = School::factory()->create();
    $permissions = ['guardians.view', 'guardians.edit', 'guardians.delete'];

    $this->actingAs(userWithPermissions($permissions, $other))->get(route('people.guardians.edit', $guardian))->assertOk();
    $this->actingAs(userWithPermissions($permissions, $other))->delete(route('people.guardians.destroy', $guardian))->assertForbidden();
    $this->actingAs(userWithPermissions($permissions, $unrelated))->get(route('people.guardians.edit', $guardian))->assertNotFound();
});

test('merging moves student links and the portal account, and deletes the duplicate', function () {
    [$one, $two] = School::factory()->count(2)->create();
    $account = User::factory()->forSchool($two)->create();
    $keep = Guardian::factory()->create(['school_id' => $one->id]);
    $duplicate = Guardian::factory()->create(['school_id' => $two->id, 'user_id' => $account->id]);
    $shared = Student::factory()->create(['school_id' => $one->id]);
    $moved = Student::factory()->create(['school_id' => $two->id]);
    $shared->guardians()->attach($keep->id, ['relationship' => 'mother', 'is_primary' => false, 'is_emergency_contact' => true]);
    $shared->guardians()->attach($duplicate->id, ['relationship' => 'mother', 'is_primary' => true, 'is_emergency_contact' => false]);
    $moved->guardians()->attach($duplicate->id, ['relationship' => 'mother', 'is_primary' => true, 'is_emergency_contact' => false]);

    $this->artisan('guardians:merge', ['keep' => $keep->id, 'duplicate' => $duplicate->id, '--tenant' => 'testing', '--force' => true])->assertSuccessful();

    $this->assertDatabaseCount('guardian_student', 2);
    $this->assertDatabaseHas('guardian_student', ['guardian_id' => $keep->id, 'student_id' => $shared->id, 'is_primary' => true, 'is_emergency_contact' => true]);
    $this->assertDatabaseHas('guardian_student', ['guardian_id' => $keep->id, 'student_id' => $moved->id, 'is_primary' => true]);
    $this->assertSoftDeleted('guardians', ['id' => $duplicate->id]);
    expect(Guardian::query()->withoutGlobalScopes()->find($keep->id)->user_id)->toBe($account->id)
        ->and($account->fresh()->is_active)->toBeTrue()
        ->and(AuditLog::query()->withoutGlobalScopes()->where('event', 'guardian.merged')->count())->toBe(1);
});

test('when both have a portal account the duplicate\'s is deactivated', function () {
    $school = School::factory()->create();
    [$kept, $dropped] = User::factory()->forSchool($school)->count(2)->create();
    $keep = Guardian::factory()->create(['school_id' => $school->id, 'user_id' => $kept->id]);
    $duplicate = Guardian::factory()->create(['school_id' => $school->id, 'user_id' => $dropped->id]);

    $this->artisan('guardians:merge', ['keep' => $keep->id, 'duplicate' => $duplicate->id, '--tenant' => 'testing', '--force' => true])->assertSuccessful();

    expect($kept->fresh()->is_active)->toBeTrue()->and($dropped->fresh()->is_active)->toBeFalse();
});

test('merging needs a tenant and two different guardians', function () {
    $guardian = Guardian::factory()->create();

    $this->artisan('guardians:merge', ['keep' => $guardian->id, 'duplicate' => $guardian->id, '--tenant' => 'testing', '--force' => true])->assertFailed();
    $this->artisan('guardians:merge', ['keep' => 1, 'duplicate' => 2, '--force' => true])->assertFailed();
    $this->assertDatabaseHas('guardians', ['id' => $guardian->id, 'deleted_at' => null]);
});
