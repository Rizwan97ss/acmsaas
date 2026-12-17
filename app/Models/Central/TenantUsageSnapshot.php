<?php

namespace App\Models\Central;

use Carbon\CarbonImmutable;
use Database\Factories\Central\TenantUsageSnapshotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * How much a tenant used on one day, collected by a scheduled job in a later phase.
 *
 * @property int $id
 * @property string $tenant_id
 * @property CarbonImmutable $captured_on
 * @property int $schools
 * @property int $students
 * @property int $staff
 * @property int $users
 * @property int $storage_bytes
 * @property int $database_bytes
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['tenant_id', 'captured_on', 'schools', 'students', 'staff', 'users', 'storage_bytes', 'database_bytes'])]
class TenantUsageSnapshot extends Model
{
    /** @use HasFactory<TenantUsageSnapshotFactory> */
    use HasFactory;

    protected $connection = 'central';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'captured_on' => 'date',
            'schools' => 'integer',
            'students' => 'integer',
            'staff' => 'integer',
            'users' => 'integer',
            'storage_bytes' => 'integer',
            'database_bytes' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
