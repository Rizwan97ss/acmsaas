<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\HasBlindIndexes;
use App\Concerns\HasRoles;
use App\Concerns\StoresPhoneNumbers;
use App\Enums\UserScope;
use App\Services\Localization\LocaleResolver;
use App\Services\Localization\PhoneNumbers;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use LogicException;

/**
 * @property int $id
 * @property int|null $school_id
 * @property UserScope $scope
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $phone_index
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property bool $is_active
 * @property CarbonImmutable|null $last_login_at
 * @property string|null $last_login_ip
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'phone', 'school_id', 'is_active'])]
#[Hidden(['password', 'phone_index', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasApiTokens, HasBlindIndexes, HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, StoresPhoneNumbers, TwoFactorAuthenticatable;

    /**
     * Attributes that change on every login and would only add noise to the audit trail.
     *
     * @var list<string>
     */
    protected array $auditExclude = ['last_login_at', 'last_login_ip', 'phone_index'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'scope' => 'school',
    ];

    protected static function booted(): void
    {
        // Same rule as the CHECK constraint on MySQL: an active school user has a school.
        static::saving(function (User $user): void {
            // Saving something else (a sign-out renews the remember token) must not fail.
            if (! $user->isDirty(['scope', 'school_id', 'is_active'])) {
                return;
            }

            if ($user->scope === UserScope::School && $user->school_id === null && $user->is_active) {
                throw new LogicException('An active school user needs a school. Platform access must be given explicitly.');
            }
        });

        static::saved(function (User $user): void {
            if ($user->wasRecentlyCreated || $user->wasChanged('school_id')) {
                $user->syncHomeSchool();
            }
        });
    }

    /**
     * Keep the primary school_user row equal to the home school.
     */
    private function syncHomeSchool(): void
    {
        $this->memberships()->where('is_primary', true)
            ->when($this->school_id !== null, fn ($query) => $query->where('school_id', '!=', $this->school_id))
            ->delete();

        if ($this->school_id !== null) {
            $this->memberships()->updateOrCreate(['school_id' => $this->school_id], ['is_primary' => true, 'role_id' => null]);
        }

        $this->unsetRelation('memberships');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'phone' => 'encrypted',
            'is_active' => 'boolean',
            'scope' => UserScope::class,
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * The student record this portal account belongs to.
     *
     * @return HasOne<Student, $this>
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /**
     * The guardian record this portal account belongs to.
     *
     * @return HasOne<Guardian, $this>
     */
    public function guardian(): HasOne
    {
        return $this->hasOne(Guardian::class);
    }

    /**
     * The staff record linked to this account.
     *
     * @return HasOne<Employee, $this>
     */
    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    /**
     * @return array<string, string>
     */
    protected function blindIndexes(): array
    {
        return ['phone' => 'phone_index'];
    }

    protected function normalizeForBlindIndex(string $attribute, string $value): string
    {
        return $attribute === 'phone'
            ? app(PhoneNumbers::class)->indexDigits($value)
            : mb_strtolower(trim($value));
    }

    /**
     * The language of emails and notifications to this user.
     */
    public function preferredLocale(): string
    {
        return app(LocaleResolver::class)->forRecipient($this);
    }
}
