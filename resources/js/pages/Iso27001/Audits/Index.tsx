import { FormEvent } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type IndexProps = {
    organization: { id: number; name: string };
    programs: Array<{
        id: number;
        year: number;
        title: string;
        status: string;
        audits_count: number;
    }>;
    audits: Array<{
        id: number;
        title: string;
        status: string;
        planned_start: string | null;
        auditor: string | null;
        responsible_user: string | null;
        program: string | null;
        soa_reference: string | null;
    }>;
    filters: { status: string };
    options: { statuses: string[] };
    can: { create: boolean };
};

export default function Index({ organization, programs, audits, filters, options, can }: IndexProps) {
    const { t, statusLabel } = useI18n();

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.get('/iso-27001/audits', Object.fromEntries(form.entries()), { preserveState: true });
    }

    return (
        <AppLayout>
            <Head title={t('iso27001.audits.head')} />

            <section className="space-y-6">
                <div className="border border-slate-200 bg-white px-6 py-6">
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                            <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('iso27001.audits.title')}</h1>
                            <p className="mt-2 text-sm text-slate-600">{t('iso27001.audits.program_intro')}</p>
                        </div>
                        {can.create ? (
                            <div className="flex flex-wrap gap-2">
                                <Link href="/iso-27001/audits/programs/create" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                                    {t('iso27001.audits.new_program_button')}
                                </Link>
                                <Link href="/iso-27001/audits/create" className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                                    {t('iso27001.audits.new_audit_button')}
                                </Link>
                            </div>
                        ) : null}
                    </div>
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold text-slate-900">{t('iso27001.audits.program_heading')}</h2>
                    {programs.length === 0 ? (
                        <div className="mt-4">
                            <EmptyState title={t('iso27001.audits.no_program_title')} description={t('iso27001.audits.program_help')} />
                        </div>
                    ) : (
                        <ul className="mt-4 space-y-2 text-sm">
                            {programs.map((program) => (
                                <li key={program.id} className="border border-slate-200 px-3 py-2">
                                    {program.year} · {program.title} · {statusLabel(program.status)} · {t('iso27001.audits.audits_count', { count: program.audits_count })}
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold text-slate-900">{t('iso27001.audits.audits_heading')}</h2>
                    <form onSubmit={submit} className="mt-4 flex flex-wrap gap-3">
                        <select name="status" defaultValue={filters.status} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                            <option value="">{t('ui.common.all_statuses')}</option>
                            {options.statuses.map((status) => (
                                <option key={status} value={status}>
                                    {statusLabel(status)}
                                </option>
                            ))}
                        </select>
                        <button type="submit" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            {t('ui.common.filter')}
                        </button>
                    </form>

                    {audits.length === 0 ? (
                        <div className="mt-6">
                            <EmptyState title={t('iso27001.audits.empty')} description={t('iso27001.audits.create_help')} />
                        </div>
                    ) : (
                        <div className="mt-6 overflow-x-auto">
                            <table className="min-w-full text-left text-sm">
                                <thead className="border-b border-slate-200 text-slate-500">
                                    <tr>
                                        <th className="px-3 py-2 font-medium">{t('iso27001.audits.audit')}</th>
                                        <th className="px-3 py-2 font-medium">{t('ui.common.program')}</th>
                                        <th className="px-3 py-2 font-medium">{t('iso27001.audits.soa')}</th>
                                        <th className="px-3 py-2 font-medium">{t('ui.common.status')}</th>
                                        <th className="px-3 py-2 font-medium">{t('ui.common.auditor')}</th>
                                        <th className="px-3 py-2 font-medium">{t('ui.common.responsible')}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {audits.map((audit) => (
                                        <tr key={audit.id} className="border-b border-slate-100">
                                            <td className="px-3 py-3">
                                                <Link href={`/iso-27001/audits/${audit.id}`} className="font-medium text-teal-800">
                                                    {audit.title}
                                                </Link>
                                            </td>
                                            <td className="px-3 py-3">{audit.program ?? '—'}</td>
                                            <td className="px-3 py-3">{audit.soa_reference ?? '—'}</td>
                                            <td className="px-3 py-3">{statusLabel(audit.status)}</td>
                                            <td className="px-3 py-3">{audit.auditor}</td>
                                            <td className="px-3 py-3">{audit.responsible_user}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>
            </section>
        </AppLayout>
    );
}
