import { router, useForm } from '@inertiajs/react';
import {
    Ban,
    Database,
    ExternalLink,
    Globe,
    Play,
    Trash2,
    Users,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import FormField from '@/components/form-field';
import PlatformLayout from '@/components/platform/platform-layout';
import StatCard from '@/components/stat-card';
import { TonePill } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useFormat } from '@/hooks/use-format';
import { activate, destroy, suspend, update } from '@/routes/central/tenants';
import {
    destroy as destroyDomain,
    store as storeDomain,
} from '@/routes/central/tenants/domains';
import type { TenantRow } from './index';
import { statusTone } from './index';

type Props = {
    tenant: TenantRow & {
        contact_name: string | null;
        contact_email: string | null;
        notes: string | null;
        branches_mode: 'single' | 'multi';
        database: string;
        dedicated_db_user: boolean;
        suspended_at: string | null;
        domains: { id: number; domain: string; is_primary: boolean }[];
    };
    stats: { users: number; students: number; branches: number } | null;
    centralDomain: string;
    audit: {
        id: number;
        event: string;
        admin: string | null;
        at: string | null;
    }[];
};

const eventText: Record<string, string> = {
    'tenant.created': 'Created',
    'tenant.updated': 'Details changed',
    'tenant.suspended': 'Suspended',
    'tenant.activated': 'Reactivated',
    'tenant.domain_added': 'Domain added',
    'tenant.domain_removed': 'Domain removed',
};

export default function TenantShow({ tenant, stats, audit }: Props) {
    const { dateTime } = useFormat();
    const [deleting, setDeleting] = useState(false);
    const details = useForm({
        name: tenant.name,
        branches_mode: tenant.branches_mode,
        contact_name: tenant.contact_name ?? '',
        contact_email: tenant.contact_email ?? '',
        notes: tenant.notes ?? '',
    });
    const domain = useForm({ domain: '' });
    const removal = useForm({ confirm: '', password: '' });

    const saveDetails = (event: FormEvent): void => {
        event.preventDefault();
        details.put(update.url(tenant.id), { preserveScroll: true });
    };

    return (
        <PlatformLayout
            title={tenant.name}
            actions={
                <>
                    <Button asChild variant="outline">
                        <a href={tenant.url} target="_blank" rel="noreferrer">
                            <ExternalLink aria-hidden /> Open
                        </a>
                    </Button>
                    {tenant.status === 'active' && (
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.post(
                                    suspend.url(tenant.id),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            <Ban aria-hidden /> Suspend
                        </Button>
                    )}
                    {tenant.status === 'suspended' && (
                        <Button
                            onClick={() =>
                                router.post(
                                    activate.url(tenant.id),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            <Play aria-hidden /> Reactivate
                        </Button>
                    )}
                    <Button
                        variant="destructive"
                        onClick={() => setDeleting(true)}
                    >
                        <Trash2 aria-hidden /> Delete
                    </Button>
                </>
            }
        >
            <div className="flex flex-wrap items-center gap-2 text-sm">
                <TonePill tone={statusTone[tenant.status]}>
                    {tenant.status_label}
                </TonePill>
                <TonePill tone="neutral">
                    <Database className="size-3" aria-hidden /> Own database
                    {tenant.dedicated_db_user && ' · own database user'}
                </TonePill>
                {tenant.suspended_at && (
                    <span className="text-muted-foreground">
                        Suspended {dateTime(tenant.suspended_at)}
                    </span>
                )}
            </div>

            {stats && (
                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard
                        label="User accounts"
                        value={stats.users}
                        icon={Users}
                        tone="violet"
                    />
                    <StatCard
                        label="Students"
                        value={stats.students}
                        tone="sky"
                    />
                    <StatCard
                        label="Branches"
                        value={stats.branches}
                        tone="emerald"
                    />
                </div>
            )}

            <div className="grid gap-6 lg:grid-cols-2">
                <form
                    onSubmit={saveDetails}
                    className="grid gap-4 rounded-2xl border bg-card p-5 shadow-sm"
                >
                    <h2 className="font-semibold">Details</h2>
                    <FormField
                        id="name"
                        label="Name"
                        required
                        error={details.errors.name}
                    >
                        <Input
                            id="name"
                            value={details.data.name}
                            onChange={(event) =>
                                details.setData('name', event.target.value)
                            }
                        />
                    </FormField>
                    <FormField
                        id="branches_mode"
                        label="Campuses"
                        error={details.errors.branches_mode}
                    >
                        <NativeSelect
                            id="branches_mode"
                            value={details.data.branches_mode}
                            onChange={(event) =>
                                details.setData(
                                    'branches_mode',
                                    event.target.value as 'single' | 'multi',
                                )
                            }
                        >
                            <option value="single">One campus</option>
                            <option value="multi">Several branches</option>
                        </NativeSelect>
                    </FormField>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField
                            id="contact_name"
                            label="Contact person"
                            error={details.errors.contact_name}
                        >
                            <Input
                                id="contact_name"
                                value={details.data.contact_name}
                                onChange={(event) =>
                                    details.setData(
                                        'contact_name',
                                        event.target.value,
                                    )
                                }
                            />
                        </FormField>
                        <FormField
                            id="contact_email"
                            label="Contact email"
                            error={details.errors.contact_email}
                        >
                            <Input
                                id="contact_email"
                                type="email"
                                value={details.data.contact_email}
                                onChange={(event) =>
                                    details.setData(
                                        'contact_email',
                                        event.target.value,
                                    )
                                }
                            />
                        </FormField>
                    </div>
                    <FormField
                        id="notes"
                        label="Internal notes"
                        error={details.errors.notes}
                    >
                        <Textarea
                            id="notes"
                            rows={2}
                            value={details.data.notes}
                            onChange={(event) =>
                                details.setData('notes', event.target.value)
                            }
                        />
                    </FormField>
                    <div>
                        <Button type="submit" disabled={details.processing}>
                            {details.processing && <Spinner />} Save
                        </Button>
                    </div>
                </form>

                <section className="space-y-4 rounded-2xl border bg-card p-5 shadow-sm">
                    <h2 className="font-semibold">Addresses</h2>
                    <ul className="space-y-2">
                        {tenant.domains.map((item) => (
                            <li
                                key={item.id}
                                className="flex items-center justify-between gap-2 rounded-xl border px-3 py-2 text-sm"
                            >
                                <span className="flex min-w-0 items-center gap-2">
                                    <Globe
                                        className="size-4 shrink-0 text-muted-foreground"
                                        aria-hidden
                                    />
                                    <span className="truncate font-mono">
                                        {item.domain}
                                    </span>
                                    {item.is_primary && (
                                        <TonePill tone="info">Main</TonePill>
                                    )}
                                </span>
                                {!item.is_primary && (
                                    <Button
                                        size="icon"
                                        variant="ghost"
                                        className="size-8 text-destructive"
                                        aria-label={`Remove ${item.domain}`}
                                        onClick={() =>
                                            router.delete(
                                                destroyDomain.url({
                                                    tenant: tenant.id,
                                                    domain: item.id,
                                                }),
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        <Trash2 aria-hidden />
                                    </Button>
                                )}
                            </li>
                        ))}
                    </ul>
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            domain.post(storeDomain.url(tenant.id), {
                                preserveScroll: true,
                                onSuccess: () => domain.reset(),
                            });
                        }}
                        className="flex flex-col gap-2 sm:flex-row sm:items-start"
                    >
                        <FormField
                            id="domain"
                            label="Add a custom domain"
                            error={domain.errors.domain}
                            description="Point its DNS at this server first."
                            className="flex-1"
                        >
                            <Input
                                id="domain"
                                value={domain.data.domain}
                                onChange={(event) =>
                                    domain.setData('domain', event.target.value)
                                }
                                placeholder="erp.greenfield.edu"
                            />
                        </FormField>
                        <Button
                            type="submit"
                            variant="outline"
                            className="sm:mt-6"
                            disabled={domain.processing}
                        >
                            Add
                        </Button>
                    </form>

                    <div>
                        <h3 className="text-sm font-semibold">
                            Recent activity
                        </h3>
                        <ul className="mt-2 space-y-1 text-sm">
                            {audit.length === 0 && (
                                <li className="text-muted-foreground">
                                    Nothing yet.
                                </li>
                            )}
                            {audit.map((entry) => (
                                <li
                                    key={entry.id}
                                    className="flex justify-between gap-3"
                                >
                                    <span>
                                        {eventText[entry.event] ?? entry.event}
                                        {entry.admin && (
                                            <span className="text-muted-foreground">
                                                {' '}
                                                · {entry.admin}
                                            </span>
                                        )}
                                    </span>
                                    <span className="text-muted-foreground">
                                        {dateTime(entry.at)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </div>
                </section>
            </div>

            <Dialog open={deleting} onOpenChange={setDeleting}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Delete {tenant.name}?</DialogTitle>
                        <DialogDescription>
                            This drops the institute’s database, its database
                            user and all its files. Every student, mark and
                            invoice is gone for good. This cannot be undone.
                        </DialogDescription>
                    </DialogHeader>
                    <FormField
                        id="confirm"
                        label={`Type ${tenant.slug} to confirm`}
                        error={removal.errors.confirm}
                    >
                        <Input
                            id="confirm"
                            value={removal.data.confirm}
                            onChange={(event) =>
                                removal.setData('confirm', event.target.value)
                            }
                            autoComplete="off"
                        />
                    </FormField>
                    <FormField
                        id="delete-password"
                        label="Your password"
                        error={removal.errors.password}
                    >
                        <Input
                            id="delete-password"
                            type="password"
                            value={removal.data.password}
                            onChange={(event) =>
                                removal.setData('password', event.target.value)
                            }
                            autoComplete="current-password"
                        />
                    </FormField>
                    <DialogFooter>
                        <Button
                            variant="ghost"
                            onClick={() => setDeleting(false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            variant="destructive"
                            disabled={
                                removal.data.confirm !== tenant.slug ||
                                removal.data.password === '' ||
                                removal.processing
                            }
                            onClick={() =>
                                removal.delete(destroy.url(tenant.id), {
                                    onFinish: () => removal.reset('password'),
                                })
                            }
                        >
                            {removal.processing && <Spinner />} Delete for good
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </PlatformLayout>
    );
}
