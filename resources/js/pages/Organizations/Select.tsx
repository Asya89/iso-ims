import { FormEvent } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type OrganizationOption = {
    id: number;
    name: string;
    slug: string;
    role: string;
};

type SelectProps = {
    organizations: OrganizationOption[];
};

export default function Select({ organizations }: SelectProps) {
    const { t } = useI18n();
    const form = useForm({ name: '' });

    function createOrganization(event: FormEvent) {
        event.preventDefault();
        form.post('/organizations');
    }

    function roleLabel(role: string): string {
        const key = `ui.roles.${role}`;
        const value = t(key);

        return value === key ? role : value;
    }

    return (
        <AppLayout>
            <Head title={t('ui.nav.organizations')} />

            <div className="grid gap-6 lg:grid-cols-2">
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h1 className="text-2xl font-semibold">{t('ui.org.select')}</h1>
                    <p className="mt-2 text-sm text-slate-600">
                        {t('ui.org.membership_only')}
                    </p>

                    <ul className="mt-6 space-y-3">
                        {organizations.length === 0 ? (
                            <li className="text-sm text-slate-500">{t('ui.org.none')}</li>
                        ) : (
                            organizations.map((organization) => (
                                <li key={organization.id} className="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3">
                                    <div>
                                        <p className="font-medium">{organization.name}</p>
                                        <p className="text-sm text-slate-500">{roleLabel(organization.role)}</p>
                                    </div>
                                    <button
                                        type="button"
                                        className="rounded-md bg-teal-800 px-3 py-1.5 text-sm text-white"
                                        onClick={() => router.post(`/organizations/${organization.id}/select`)}
                                    >
                                        {t('ui.common.open')}
                                    </button>
                                </li>
                            ))
                        )}
                    </ul>
                </section>

                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 className="text-xl font-semibold">{t('ui.org.create')}</h2>
                    <form onSubmit={createOrganization} className="mt-4 space-y-4">
                        <label className="block text-sm">
                            <span className="text-slate-700">{t('ui.common.name')}</span>
                            <input
                                value={form.data.name}
                                onChange={(event) => form.setData('name', event.target.value)}
                                className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                                required
                            />
                            {form.errors.name ? <span className="mt-1 block text-red-700">{form.errors.name}</span> : null}
                        </label>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white disabled:opacity-60"
                        >
                            {t('ui.org.create_and_open')}
                        </button>
                    </form>
                </section>
            </div>
        </AppLayout>
    );
}
