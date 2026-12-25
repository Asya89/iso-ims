import { FormEvent } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type IndexProps = {
    organization: { id: number; name: string };
    hazards: Array<{
        id: number;
        process_step: string;
        product: string;
        hazard_type: string;
        hazard_name: string;
        control_decision: string;
        status: string;
        responsible_user: string | null;
        revision: number;
    }>;
    filters: { hazard_type: string; status: string; control_decision: string };
    options: { hazard_types: string[]; statuses: string[]; decisions: string[] };
    can: { create: boolean; configure: boolean };
};

export default function Index({ organization, hazards, filters, options, can }: IndexProps) {
    const { t, statusLabel } = useI18n();

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.get('/iso-22000/hazards', Object.fromEntries(form.entries()), { preserveState: true });
    }

    return (
        <AppLayout>
            <Head title={t('ui.nav.iso22000_hazards')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                        <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('iso22000.hazards.title')}</h1>
                        <p className="mt-2 text-sm text-slate-600">{t('iso22000.hazards.intro')}</p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Link href="/iso-22000/hazards/criteria" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            {t('ui.common.criteria')}
                        </Link>
                        {can.create ? (
                            <Link href="/iso-22000/hazards/create" className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                                {t('ui.common.new_hazard')}
                            </Link>
                        ) : null}
                    </div>
                </div>

                <form onSubmit={submit} className="mt-6 grid gap-3 md:grid-cols-4">
                    <select name="hazard_type" defaultValue={filters.hazard_type} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">{t('iso22000.hazards.all_types')}</option>
                        {options.hazard_types.map((type) => (
                            <option key={type} value={type}>
                                {statusLabel(type)}
                            </option>
                        ))}
                    </select>
                    <select name="status" defaultValue={filters.status} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">{t('ui.common.all_statuses')}</option>
                        {options.statuses.map((status) => (
                            <option key={status} value={status}>
                                {statusLabel(status)}
                            </option>
                        ))}
                    </select>
                    <select name="control_decision" defaultValue={filters.control_decision} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">{t('ui.common.all_decisions')}</option>
                        {options.decisions.map((decision) => (
                            <option key={decision} value={decision}>
                                {statusLabel(decision)}
                            </option>
                        ))}
                    </select>
                    <button type="submit" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 md:w-fit">
                        {t('ui.common.filter')}
                    </button>
                </form>

                {hazards.length === 0 ? (
                    <div className="mt-6">
                        <EmptyState title={t('iso22000.hazards.empty')} description={t('iso22000.hazards.create_help')} />
                    </div>
                ) : (
                    <div className="mt-6 overflow-x-auto">
                        <table className="min-w-full text-left text-sm">
                            <thead className="border-b border-slate-200 text-slate-500">
                                <tr>
                                    <th className="px-3 py-2 font-medium">{t('iso22000.hazards.hazard')}</th>
                                    <th className="px-3 py-2 font-medium">{t('iso22000.hazards.process_product')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.type')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.decision')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.status')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.responsible')}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {hazards.map((hazard) => (
                                    <tr key={hazard.id} className="border-b border-slate-100">
                                        <td className="px-3 py-3">
                                            <Link href={`/iso-22000/hazards/${hazard.id}`} className="font-medium text-teal-800">
                                                {hazard.hazard_name}
                                            </Link>
                                        </td>
                                        <td className="px-3 py-3">
                                            {hazard.process_step} · {hazard.product}
                                        </td>
                                        <td className="px-3 py-3">{statusLabel(hazard.hazard_type)}</td>
                                        <td className="px-3 py-3">{statusLabel(hazard.control_decision)}</td>
                                        <td className="px-3 py-3">{statusLabel(hazard.status)}</td>
                                        <td className="px-3 py-3">{hazard.responsible_user}</td>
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
