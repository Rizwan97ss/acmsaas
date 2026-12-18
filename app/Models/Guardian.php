<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\BelongsToSchool;
use App\Concerns\HasBlindIndexes;
use App\Concerns\HasFullName;
use App\Concerns\StoresPhoneNumbers;
use App\Services\Localization\LocaleResolver;
use App\Services\Localization\Locales;
use App\Services\Localization\PhoneNumbers;
use Carbon\CarbonImmutable;
use Database\Factories\GuardianFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

/**
 * A parent or guardian. One guardian may be linked to several students (siblings), also in
 * different schools: school_id is the school that created the record, and every school with
 * a linked student sees it too.
 *
 * @property int $id
 * @property int $school_id
 * @property int|null $user_id
 * @property string $first_name
 * @property string $last_name
 * @property-read string $full_name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $phone_index
 * @property string|null $occupation
 * @property string|null $locale language for messages; an own account's setting wins
 * @property string|null $address
 * @property string|null $photo_path
 * @property string|null $card_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['school_id', 'user_id', 'first_name', 'last_name', 'email', 'phone', 'occupation', 'locale', 'address'])]
#[Hidden(['phone_index', 'photo_path', 'card_token'])]
class Guardian extends Model implements HasLocalePreference
{
    /** @use HasFactory<GuardianFactory> */
    use Auditable, BelongsToSchool, HasBlindIndexes, HasFactory, HasFullName, Notifiable, SoftDeletes, StoresPhoneNumbers;

    /**
     * @var list<string>
     */
    protected array $auditExclude = ['phone_index'];

    /**
     * @param  Builder<covariant Model>  $builder
     */
    protected static function applySchoolScope(Builder $builder, int $schoolId): void
    {
        $builder->where(fn (Builder $query) => $query
            ->where('guardians.school_id', $schoolId)
            ->orWhereExists(self::linkedIn($schoolId, correlated: true)));
    }

    public function isVisibleIn(int $schoolId): bool
    {
        return $this->school_id === $schoolId
            || self::linkedIn($schoolId)->where('guardian_student.guardian_id', $this->id)->exists();
    }

    /**
     * Links to current students of the school, matched to an outer `guardians` query when
     * used as a subquery.
     */
    public static function linkedIn(int $schoolId, bool $correlated = false): QueryBuilder
    {
        return DB::table('guardian_student')
            ->join('students', 'students.id', '=', 'guardian_student.student_id')
            ->where('students.school_id', $schoolId)
            ->whereNull('students.deleted_at')
            ->when($correlated, fn (QueryBuilder $query) => $query->whereColumn('guardian_student.guardian_id', 'guardians.id'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
            'address' => 'encrypted',
        ];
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
        return app(PhoneNumbers::class)->indexDigits($value);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<Student, $this>
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class)->withPivot(['relationship', 'is_primary', 'is_emergency_contact']);
    }

    /**
     * The language of messages to this guardian: their account's, the one on their record, or
     * the school's.
     */
    public function preferredLocale(): string
    {
        return match (true) {
            $this->user !== null => $this->user->preferredLocale(),
            $this->locale !== null && app(Locales::class)->isAvailable($this->locale) => $this->locale,
            default => app(LocaleResolver::class)->schoolLocale($this->school_id),
        };
    }
}
