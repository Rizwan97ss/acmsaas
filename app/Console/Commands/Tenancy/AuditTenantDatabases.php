<?php

namespace App\Console\Commands\Tenancy;

use App\Multitenancy\TenantManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Read-only check of every tenant database. Works before and after the 0.5 migrations, so it
 * uses plain queries rather than models.
 */
#[Signature('tenants:db-audit {--tenant=* : Slugs (default: every tenant)}')]
#[Description('Report data problems in tenant databases (read-only); run before tenants:migrate')]
class AuditTenantDatabases extends Command
{
    /** References that may legitimately point at another school, or at no school. */
    private const array SHARED_PARENTS = ['schools', 'users', 'roles', 'guardians'];

    public function handle(TenantManager $manager): int
    {
        $problems = 0;

        foreach (TenantScope::tenants(TenantScope::slugs($this->option('tenant'))) as $tenant) {
            try {
                $found = $manager->run($tenant, fn (): array => [
                    ...$this->orphanUsers(),
                    ...$this->schoolMismatches(),
                    ...$this->duplicateGuardians(),
                    ...$this->queueRows(),
                ], force: true);
            } catch (Throwable $exception) {
                $found = ["could not be checked: {$exception->getMessage()}"];
            }

            $problems += count($found);

            if ($found === []) {
                $this->components->info("{$tenant->slug}: clean");

                continue;
            }

            $this->components->warn("{$tenant->slug}: ".count($found).' problem(s)');
            $this->components->bulletList($found);
        }

        return $problems === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return list<string>
     */
    private function orphanUsers(): array
    {
        $superAdmins = DB::table('role_user')->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->whereNull('roles.school_id')->where('roles.is_system', true)->where('roles.slug', config('rbac.super_admin_role'))
            ->select('role_user.user_id');

        $ids = DB::table('users')->whereNull('school_id')->whereNotIn('id', $superAdmins)
            ->when(Schema::hasColumn('users', 'scope'), fn ($query) => $query->where('scope', '!=', 'platform'))
            ->orderBy('id')->pluck('id');

        return $ids->isEmpty() ? [] : ['Users without a school who are not super admins (the migration deactivates them): '.$this->ids($ids->all())];
    }

    /**
     * Follow every foreign key between two tables that both have a school_id.
     *
     * @return list<string>
     */
    private function schoolMismatches(): array
    {
        $problems = [];
        $owned = array_values(array_filter(Schema::getTableListing(schemaQualified: false), fn (string $table): bool => Schema::hasColumn($table, 'school_id')));

        foreach ($owned as $child) {
            foreach (Schema::getForeignKeys($child) as $key) {
                $parent = $key['foreign_table'];

                if (count($key['columns']) !== 1 || in_array($parent, self::SHARED_PARENTS, true) || ! in_array($parent, $owned, true)) {
                    continue;
                }

                $ids = DB::table("{$child} as child")
                    ->join("{$parent} as parent", "parent.{$key['foreign_columns'][0]}", '=', "child.{$key['columns'][0]}")
                    ->whereColumn('parent.school_id', '!=', 'child.school_id')
                    ->orderBy('child.id')->pluck('child.id');

                if ($ids->isNotEmpty()) {
                    $problems[] = "{$child}.{$key['columns'][0]} points at {$parent} of another school, {$child} ids: ".$this->ids($ids->all());
                }
            }
        }

        return $problems;
    }

    /**
     * @return list<string>
     */
    private function duplicateGuardians(): array
    {
        $problems = [];

        foreach (['email', 'phone_index'] as $column) {
            $values = DB::table('guardians')->whereNull('deleted_at')->whereNotNull($column)
                ->groupBy($column)->havingRaw('count(distinct school_id) > 1')->pluck($column);

            foreach ($values as $value) {
                $ids = DB::table('guardians')->whereNull('deleted_at')->where($column, $value)->orderBy('id')->pluck('id');
                $problems[] = 'Guardians in different schools with the same '.($column === 'email' ? 'email' : 'phone').' (see guardians:merge), ids: '.$this->ids($ids->all());
            }
        }

        return array_values(array_unique($problems));
    }

    /**
     * @return list<string>
     */
    private function queueRows(): array
    {
        $problems = [];

        foreach (['jobs', 'job_batches', 'failed_jobs'] as $table) {
            $rows = Schema::hasTable($table) ? DB::table($table)->count() : 0;

            if ($rows > 0) {
                $problems[] = "{$table} holds {$rows} row(s); the queue belongs in the central database";
            }
        }

        return $problems;
    }

    /**
     * @param  array<int, mixed>  $ids
     */
    private function ids(array $ids): string
    {
        $shown = implode(', ', array_slice($ids, 0, 20));

        return count($ids) > 20 ? $shown.' and '.(count($ids) - 20).' more' : $shown;
    }
}
