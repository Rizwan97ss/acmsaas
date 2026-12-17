<?php

namespace App\Models;

use App\Services\Rbac\PermissionResolver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A school a user works in. The primary row mirrors users.school_id and is kept in sync by
 * App\Models\User; its roles are the user's own (role_user). Every other row is an
 * additional school, where role_id alone decides what the user may do.
 *
 * Not scoped to the current school on purpose: it is what decides which schools a user has.
 *
 * @property int $id
 * @property int $user_id
 * @property int $school_id
 * @property int|null $role_id
 * @property bool $is_primary
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['user_id', 'school_id', 'role_id', 'is_primary'])]
class SchoolUser extends Model
{
    protected $table = 'school_user';

    protected static function booted(): void
    {
        $flush = function (SchoolUser $membership): void {
            if (! $membership->is_primary) {
                app(PermissionResolver::class)->flush();
            }
        };

        static::saved($flush);
        static::deleted($flush);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
