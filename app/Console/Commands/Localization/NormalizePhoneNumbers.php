<?php

namespace App\Console\Commands\Localization;

use App\Console\Commands\Tenancy\TenantScope;
use App\Models\AdmissionApplication;
use App\Models\Employee;
use App\Models\Guardian;
use App\Models\Hostel;
use App\Models\OrganizationMember;
use App\Models\School;
use App\Models\TransportRoute;
use App\Models\User;
use App\Multitenancy\TenantManager;
use App\Services\Localization\PhoneNumbers;
use App\Services\Tenancy\CurrentSchool;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

/**
 * Phone numbers saved before they were stored in E.164 form. Each is read as a number of
 * its school's country (setting localization.country); what cannot be read stays as it is.
 * Numbers are never printed: they are personal data.
 */
#[Signature('phones:normalize {--tenant=* : Slugs (default: every tenant)} {--dry-run : Count what would change}')]
#[Description('Store existing phone numbers in international (E.164) form')]
class NormalizePhoneNumbers extends Command
{
    /** Model => its phone attributes. */
    private const array MODELS = [
        User::class => ['phone'],
        Employee::class => ['phone'],
        Guardian::class => ['phone'],
        School::class => ['phone'],
        Hostel::class => ['phone'],
        OrganizationMember::class => ['phone'],
        TransportRoute::class => ['driver_phone'],
        AdmissionApplication::class => ['guardian_phone'],
    ];

    public function handle(TenantManager $manager): int
    {
        foreach (TenantScope::tenants(TenantScope::slugs($this->option('tenant'))) as $tenant) {
            $changed = $manager->run($tenant, function (): int {
                $changed = 0;

                foreach (School::withTrashed()->get() as $school) {
                    // Each school's own country decides how its local numbers are read.
                    app(CurrentSchool::class)->set($school);

                    foreach (self::MODELS as $model => $attributes) {
                        $changed += $this->normalize($model, $attributes, $school);
                    }
                }

                app(CurrentSchool::class)->set(null);

                return $changed;
            }, force: true);

            $this->components->info("{$tenant->slug}: {$changed} number(s) ".($this->option('dry-run') ? 'would change' : 'changed'));
        }

        return self::SUCCESS;
    }

    /**
     * @param  class-string<Model>  $model
     * @param  list<string>  $attributes
     */
    private function normalize(string $model, array $attributes, School $school): int
    {
        $changed = 0;
        $query = $model::query()->withoutGlobalScopes();
        $query = $model === School::class ? $query->whereKey($school->id) : $query->where('school_id', $school->id);

        $query->lazyById(200)->each(function (Model $record) use ($attributes, &$changed): void {
            foreach ($attributes as $attribute) {
                $value = $record->getAttribute($attribute);

                if (is_string($value) && $value !== '') {
                    $record->setAttribute($attribute, app(PhoneNumbers::class)->normalize($value));
                }
            }

            if ($record->isDirty($attributes)) {
                $changed++;

                if (! $this->option('dry-run')) {
                    $record->save();
                }
            }
        });

        return $changed;
    }
}
