import { FormEvent } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type ShowProps = {
    organization: { id: number; name: string };
    report: {
        type: string;
        title: string;
        title_hy: string;
        organization: string;
        period: string;
        generated_at: string;
        filters: { date_from: string; date_to: string; status: string; responsible_user_id: string; category: string };
        statistics: { total: number; by_status: Record<string, number>; by_category: Record<string, number> };
        columns: Array<{ key: string; label: string; label_hy: string }>;
        rows: Array<Record<string, string | number | null>>;
    };
    options: {
        members: Array<{ id: number; name: string }>;
        statuses: string[];
        categories: Array<{ value: string; label: string; label_hy: string }>;
    };
    can: { download: boolean };
};

export default function Show({ organization, report, options, can }: ShowProps) {
    const { t, localized, statusLabel } = useI18n();

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.get(`/iso-27001/reports/${report.type}`, Object.fromEntries(form.entries()), { preserveState: true });
    }

    const query = new URLSearchParams(
        Object.entries(report.filters).filter(([, value]) => value !== ''),
    ).toString();

    const titleKey = `iso27001.reports.${report.type}`;
    const title = t(titleKey) === titleKey ? localized(report.title, report.title_hy) : t(titleKey);

    return (
        <AppLayout>
            <Head title={title} />

            <section className="space-y-6">
                <div className="border border-slate-200 bg-white px-6 py-6">
                    <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                    <h1 className="mt-2 text-3xl font-semibold text-slate-900">{title}</h1>
                    <p className="mt-3 text-sm text-slate-600">
                        {t('ui.reports.organization')}: {report.organization} · {t('ui.reports.period')}: {report.period} · {t('ui.reports.generated_at')}: {report.generated_at}
                    </p>
                    <p className="mt-2 text-sm text-slate-700">{t('iso27001.reports.total', { count: report.statistics.total })}</p>
                    {can.download ? (
                        <div className="mt-4 flex gap-3">
                            <a href={`/iso-27001/reports/${report.type}/export/pdf${query ? `?${query}` : ''}`} className="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                {t('ui.common.pdf')}
                            </a>
                            <a href={`/iso-27001/reports/${report.type}/export/xlsx${query ? `?${query}` : ''}`} className="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                {t('ui.common.excel')}
                            </a>
                        </div>
                    ) : null}
                </div>

                <form onSubmit={submit} className="grid gap-3 border border-slate-200 bg-white px-6 py-6 md:grid-cols-5">
                    <input type="date" name="date_from" defaultValue={report.filters.date_from} className="rounded-md border border-slate-300 px-3 py-2 text-sm" />
                    <input type="date" name="date_to" defaultValue={report.filters.date_to} className="rounded-md border border-slate-300 px-3 py-2 text-sm" />
                    <select name="status" defaultValue={report.filters.status} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">{t('ui.common.all_statuses')}</option>
                        {options.statuses.map((status) => (
                            <option key={status} value={status}>
                                {statusLabel(status)}
                            </option>
                        ))}
                    </select>
                    <select name="responsible_user_id" defaultValue={report.filters.responsible_user_id} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">{t('ui.common.all_responsible')}</option>
                        {options.members.map((member) => (
                            <option key={member.id} value={member.id}>
                                {member.name}
                            </option>
                        ))}
                    </select>
                    <select name="category" defaultValue={report.filters.category} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">{t('ui.common.all_categories')}</option>
                        {options.categories.map((category) => (
                            <option key={category.value} value={category.value}>
                                {localized(category.label, category.label_hy)}
                            </option>
                        ))}
                    </select>
                    <button type="submit" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 md:col-span-5 md:w-fit">
                        {t('ui.common.filter')}
                    </button>
                </form>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    {report.rows.length === 0 ? (
                        <EmptyState title={t('ui.reports.no_records')} description={t('ui.common.empty_records')} />
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="min-w-full text-left text-sm">
                                <thead className="border-b border-slate-200 text-slate-500">
                                    <tr>
                                        {report.columns.map((column) => (
                                            <th key={column.key} className="px-3 py-2 font-medium">
                                                {localized(column.label, column.label_hy)}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {report.rows.map((row, index) => (
                                        <tr key={`${row.reference}-${index}`} className="border-b border-slate-100">
                                            {report.columns.map((column) => (
                                                <td key={column.key} className="px-3 py-3">
                                                    {column.key === 'status' ? statusLabel(String(row[column.key] ?? '')) || '—' : (row[column.key] ?? '—')}
                                                </td>
                                            ))}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>

                <Link href="/iso-27001/reports" className="inline-block text-sm text-teal-800">
                    {t('ui.reports.back')}
                </Link>
            </section>
        </AppLayout>
    );
}
