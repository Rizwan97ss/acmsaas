<?php

use App\Concerns\BelongsToSchool;
use App\Models\Role;
use App\Models\SchoolUser;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/** Models with a school_id that are not limited to the current school, and why. */
const UNSCOPED_MODELS = [
    User::class => 'Signing in happens before a school is known; queries filter by school explicitly.',
    Role::class => 'System roles have no school and are shared; Role::availableTo() limits the rest.',
    SchoolUser::class => 'It decides which schools a user has, so it is read before a school is chosen.',
];

/** @return list<class-string<Model>> */
function tenantModels(): array
{
    $classes = array_map(fn (string $file): string => 'App\\Models\\'.basename($file, '.php'), glob(app_path('Models/*.php')) ?: []);

    return array_values(array_filter($classes, fn (string $class): bool => is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract()));
}

test('every model whose table has a school_id is limited to the current school', function () {
    $missing = array_filter(tenantModels(), fn (string $class): bool => Schema::hasColumn((new $class)->getTable(), 'school_id')
        && ! in_array(BelongsToSchool::class, class_uses_recursive($class), true)
        && ! isset(UNSCOPED_MODELS[$class]));

    expect(count(tenantModels()))->toBeGreaterThan(50)
        ->and(array_values($missing))->toBe([]);
});

test('the exceptions are still exceptions', function () {
    foreach (array_keys(UNSCOPED_MODELS) as $class) {
        expect(in_array(BelongsToSchool::class, class_uses_recursive($class), true))->toBeFalse("{$class} uses BelongsToSchool now");
    }
});
