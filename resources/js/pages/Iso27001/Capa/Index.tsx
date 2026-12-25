import { FormEvent } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type IndexProps = {
    organization: { id: number; name: string };
    capas: Array<{
        id: number;
        source: string;
        description: string;
        status: string;
        deadline: string | null;
        overdue: boolean;
        responsible_user: string | null;
    }>;
    filters: { status: string; source: string; overdue: boolean };
    options: { statuses: string[]; sources: string[] };
    can: { create: boolean };
};

export default function Index({ organization, capas, filters, options, can }: IndexProps) {
    const { t, statusLabel } = useI18n();

    function sourceLabel(source: string): string {
        const key = `iso27001.capa.sources.${source}`;
        const label = t(key);

        return label === key ? statusLabel(source) : label;
    }

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.get('/iso-27001/capa', Object.fromEntries(form.entries()), { preserveState: true });
    }

    return (
        <AppLayout>
            <Head title={t('iso27001.capa.title')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                        <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('iso27001.capa.title')}</h1>
                        <p className="mt-2 text-sm text-slate-600">{t('iso27001.capa.intro')}</p>
                    </div>
                    {can.create ? (
                        <Link href="/iso-27001/capa/create" className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            {t('iso27001.capa.register_button')}
                        </Link>
                    ) : null}
                </div>

                <form onSubmit={submit} className="mt-6 grid gap-3 md:grid-cols-4">
                    <select name="status" defaultValue={filters.status} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">{t('ui.common.all_statuses')}</option>
                        {options.statuses.map((status) => (
                            <option key={status} value={status}>
                                {statusLabel(status)}
                            </option>
                        ))}
                    </select>
                    <select name="source" defaultValue={filters.source} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">{t('ui.common.all_sources')}</option>
                        {options.sources.map((source) => (
                            <option key={source} value={source}>
                                {sourceLabel(source)}
                            </option>
                        ))}
                    </select>
                    <label className="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="overdue" value="1" defaultChecked={filters.overdue} />
                        {t('ui.common.overdue_only')}
                    </label>
                    <button type="submit" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 md:w-fit">
                        {t('ui.common.filter')}
                    </button>
                </form>

                {capas.length === 0 ? (
                    <div className="mt-6">
                        <EmptyState title={t('iso27001.capa.empty')} description={t('iso27001.capa.create_help')} />
                    </div>
                ) : (
                    <div className="mt-6 overflow-x-auto">
                        <table className="min-w-full text-left text-sm">
                            <thead className="border-b border-slate-200 text-slate-500">
                                <tr>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.description')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.source')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.status')}</th>
                                    <th className="px-3 py-2 font-medium">{t('iso27001.capa.deadline')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.responsible')}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {capas.map((capa) => (
                                    <tr key={capa.id} className="border-b border-slate-100">
                                        <td className="px-3 py-3">
                                            <Link href={`/iso-27001/capa/${capa.id}`} className="font-medium text-teal-800">
                                                {capa.description}
                                            </Link>
                                        </td>
                                        <td className="px-3 py-3">{sourceLabel(capa.source)}</td>
                                        <td className="px-3 py-3">{statusLabel(capa.status)}</td>
                                        <td className="px-3 py-3">
                                            {capa.deadline ?? '—'}
                                            {capa.overdue ? ` · ${t('ui.common.overdue_inline')}` : ''}
                                        </td>
                                        <td className="px-3 py-3">{capa.responsible_user}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>
        </AppLayout>
    );
}
