import { Link } from '@inertiajs/react';
import { Building2, ExternalLink, Plus } from 'lucide-react';
import Pagination from '@/components/data/pagination';
import SearchInput from '@/components/data/search-input';
import PlatformLayout from '@/components/platform/platform-layout';
import StatCard from '@/components/stat-card';
import { TonePill } from '@/components/status-badge';
import type { StatusTone } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { useTableFilters } from '@/hooks/use-table-filters';
import { useTranslation } from '@/hooks/use-translation';
import { create, index, show } from '@/routes/central/tenants';
import type { PaginationMeta } from '@/types/learning';

export type TenantRow = {
    id: string;
    name: string;
    slug: string;
    status: 'provisioning' | 'active' | 'suspended';
    status_label: string;
    url: string;
    created_at: string | null;
};

export const statusTone: Record<TenantRow['status'], StatusTone> = {
    provisioning: 'info',
    active: 'success',
    suspended: 'danger',
};

export default function TenantsIndex({
    tenants,
    filters,
    counts,
}: {
    tenants: { data: TenantRow[]; meta: PaginationMeta };
    filters: { search: string };
    counts: { total: number; active: number; suspended: number };
}) {
    const { t } = useTranslation();

    const { values, update } = useTableFilters(index.url(), {
        search: filters.search ?? '',
    });

    return (
        <PlatformLayout
            title={t('Institutes')}
            actions={
                <Button asChild>
                    <Link href={create()}>
                        <Plus aria-hidden /> {t('New institute')}
                    </Link>
                </Button>
            }
        >
            <div className="grid gap-4 sm:grid-cols-3">
                <StatCard
                    label={t('Institutes')}
                    value={counts.total}
                    icon={Building2}
                    tone="violet"
                />
                <StatCard
                    label={t('Active')}
                    value={counts.active}
                    tone="emerald"
                />
                <StatCard
                    label={t('Suspended')}
                    value={counts.suspended}
                    tone="orange"
                />
            </div>

            <SearchInput
                value={values.search}
                onChange={(search) => update({ search }, { debounce: true })}
                placeholder={t('Name or subdomain')}
            />

            {tenants.data.length === 0 ? (
                <div className="rounded-2xl border border-dashed p-10 text-center">
                    <Building2
                        className="mx-auto size-8 text-muted-foreground"
                        aria-hidden
                    />
                    <p className="mt-3 font-medium">{t('No institutes yet')}</p>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {t(
                            'Each institute gets its own database, address and owner account.',
                        )}
                    </p>
                </div>
            ) : (
                <div className="overflow-x-auto rounded-2xl border bg-card shadow-sm">
                    <table className="w-full text-sm">
                        <caption className="sr-only">{t('Institutes')}</caption>
                        <thead className="bg-muted text-start text-xs text-muted-foreground uppercase">
                            <tr>
                                <th scope="col" className="px-4 py-3">
                                    {t('Institute')}
                                </th>
                                <th scope="col" className="px-4 py-3">
                                    {t('Address')}
                                </th>
                                <th scope="col" className="px-4 py-3">
                                    {t('Status')}
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {tenants.data.map((tenant) => (
                                <tr
                                    key={tenant.id}
                                    className="hover:bg-muted/40"
                                >
                                    <td className="px-4 py-3">
                                        <Link
                                            href={show(tenant.id)}
                                            className="font-medium hover:text-primary hover:underline"
                                        >
                                            {tenant.name}
                                        </Link>
                                        <span className="block font-mono text-xs text-muted-foreground">
                                            {tenant.slug}
                                        </span>
                                    </td>
                                    <td className="px-4 py-3">
                                        <a
                                            href={tenant.url}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="inline-flex items-center gap-1 text-muted-foreground hover:text-primary"
                                        >
                                            {tenant.url.replace(
                                                /^https?:\/\//,
                                                '',
                                            )}
                                            <ExternalLink
                                                className="size-3.5"
                                                aria-hidden
                                            />
                                        </a>
                                    </td>
                                    <td className="px-4 py-3">
                                        <TonePill
                                            tone={statusTone[tenant.status]}
                                        >
                                            {tenant.status_label}
                                        </TonePill>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
            <Pagination meta={tenants.meta} />
        </PlatformLayout>
    );
}
