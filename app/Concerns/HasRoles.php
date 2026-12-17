<?php

namespace App\Concerns;

use App\Enums\UserScope;
use App\Models\Role;
use App\Models\SchoolUser;
use App\Services\Rbac\PermissionResolver;
use App\Services\Tenancy\CurrentSchool;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @mixin Model
 */
trait HasRoles
{
    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withPivot('created_at');
    }

    public function hasPermission(string $permission): bool
    {
        return app(PermissionResolver::class)->has($this, $permission);
    }

    /**
     * @param  list<string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        return app(PermissionResolver::class)->isSuperAdmin($this);
    }

    /**
     * Platform users may operate across every school. This is an explicit scope: an account
     * that merely has no school is not one.
     */
    public function isPlatformUser(): bool
    {
        return $this->scope === UserScope::Platform;
    }

    /**
     * The schools this user works in, home school included.
     *
     * @return HasMany<SchoolUser, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(SchoolUser::class);
    }

    public function worksAt(int $schoolId): bool
    {
        return $this->school_id === $schoolId || $this->memberships->contains('school_id', $schoolId);
    }

    /**
     * The school whose roles apply now: the active school when it is one of the user's
     * additional schools, otherwise their home school.
     */
    public function actingSchoolId(): ?int
    {
        $active = app(CurrentSchool::class)->id();

        return $active !== null && ! $this->isPlatformUser() && $this->worksAt($active) ? $active : $this->school_id;
    }

    /**
     * Whether the user may act on something belonging to the school (permission aside).
     */
    public function mayActIn(?int $schoolId): bool
    {
        return $this->isPlatformUser() || ($schoolId !== null && $this->actingSchoolId() === $schoolId);
    }

    /**
     * The roles that apply now: the user's own, or the one held in the additional school.
     *
     * @return Collection<int, Role>
     */
    public function rolesInEffect(): Collection
    {
        $acting = $this->actingSchoolId();

        if ($this->isPlatformUser() || $acting === $this->school_id) {
            return $this->roles()->get();
        }

        return Role::query()->availableTo($acting)
            ->whereKey($this->memberships->firstWhere('school_id', $acting)?->role_id)
            ->get();
    }

    /**
     * @return list<string>
     */
    public function permissionNames(): array
    {
        return app(PermissionResolver::class)->permissionsFor($this);
    }
}
