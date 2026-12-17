<?php

use App\Enums\UserScope;
use App\Models\Role;
use App\Models\School;
use App\Models\SchoolUser;
use App\Models\Student;
use App\Models\User;
use App\Services\Rbac\PermissionResolver;
use App\Services\Tenancy\CurrentSchool;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('an account that lost its school is not a platform user', function () {
    $user = userWithPermissions(['students.view'], School::factory()->create());
    DB::table('users')->where('id', $user->id)->update(['school_id' => null]);
    $user = $user->fresh();

    expect($user->isPlatformUser())->toBeFalse();
    $this->actingAs($user)->get(route('people.students.index'))->assertRedirect(route('login'));
});

test('an active school account must have a school, a deactivated one may lack it', function () {
    $user = User::factory()->forSchool(School::factory()->create())->create();

    expect(fn () => $user->forceFill(['school_id' => null])->save())->toThrow(LogicException::class);
    $user->refresh()->forceFill(['school_id' => null, 'is_active' => false])->save();
    expect($user->fresh()->scope)->toBe(UserScope::School);
});

test('only the scope gives access to every school', function () {
    $platform = superAdmin();

    expect($platform->scope)->toBe(UserScope::Platform)
        ->and($platform->isPlatformUser())->toBeTrue()
        ->and(User::factory()->forSchool(School::factory()->create())->create()->isPlatformUser())->toBeFalse();
});

test('a school with records is archived, never deleted', function () {
    $student = Student::factory()->create();
    $school = School::query()->findOrFail($student->school_id);

    expect(fn () => $school->forceDelete())->toThrow(LogicException::class);
    expect(fn () => DB::table('schools')->where('id', $school->id)->delete())->toThrow(QueryException::class);

    $school->delete();
    expect(School::withTrashed()->find($school->id))->not->toBeNull()
        ->and(Student::query()->withoutGlobalScopes()->whereKey($student->id)->exists())->toBeTrue();
});

test('the home school is mirrored in the membership table', function () {
    [$first, $second] = School::factory()->count(2)->create();
    $user = User::factory()->forSchool($first)->create();
    $user->update(['school_id' => $second->id]);

    expect(SchoolUser::query()->where('user_id', $user->id)->where('is_primary', true)->pluck('school_id')->all())->toBe([$second->id]);
});

test('in an additional school only the role held there applies', function () {
    [$home, $extra, $stranger] = School::factory()->count(3)->create();
    $user = userWithPermissions(['students.view', 'students.delete'], $home);
    $role = Role::factory()->forSchool($extra)->withPermissions(['invoices.view'])->create();
    SchoolUser::query()->create(['user_id' => $user->id, 'school_id' => $extra->id, 'role_id' => $role->id, 'is_primary' => false]);
    $at = function (School $school) use ($user): User {
        app(CurrentSchool::class)->set($school);
        app(PermissionResolver::class)->flush();

        return $user->fresh();
    };

    expect($at($home)->hasPermission('students.delete'))->toBeTrue()
        ->and($at($home)->hasPermission('invoices.view'))->toBeFalse()
        ->and($at($extra)->hasPermission('invoices.view'))->toBeTrue()
        ->and($at($extra)->hasPermission('students.view'))->toBeFalse()
        ->and($at($extra)->mayActIn($home->id))->toBeFalse()
        ->and($at($home)->mayActIn($stranger->id))->toBeFalse();
});

test('a super admin role held in an additional school gives nothing', function () {
    [$home, $extra] = School::factory()->count(2)->create();
    superAdmin();
    $super = Role::query()->whereNull('school_id')->where('slug', config('rbac.super_admin_role'))->sole();
    $user = User::factory()->forSchool($home)->create();
    SchoolUser::query()->create(['user_id' => $user->id, 'school_id' => $extra->id, 'role_id' => $super->id, 'is_primary' => false]);
    app(CurrentSchool::class)->set($extra);

    expect($user->fresh()->isSuperAdmin())->toBeFalse()
        ->and($user->fresh()->hasPermission('students.view'))->toBeFalse();
});
