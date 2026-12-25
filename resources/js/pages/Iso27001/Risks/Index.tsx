import { FormEvent } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type IndexProps = {
    organization: { id: number; name: string };
    risks: Array<{
        id: number;
        asset_name: string;
        asset_owner: string;
        threat: string;
        initial_risk: string | null;
        residual_risk: string | null;
        status: string;
        risk_owner: string | null;
        revision: number;
    }>;
    filters: { status: string; risk_owner_id: number | string };
    options: { statuses: string[]; members: Array<{ id: number; name: string }> };
    can: { create: boolean; configure: boolean };
};

export default function Index({ organization, risks, filters, options, can }: IndexProps) {
    const { t, statusLabel } = useI18n();

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.get('/iso-27001/risks', Object.fromEntries(form.entries()), { preserveState: true });
    }

    return (
        <AppLayout>
            <Head title={t('iso27001.risks.head')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                        <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('iso27001.risks.title')}</h1>
                        <p className="mt-2 text-sm text-slate-600">{t('iso27001.risks.intro')}</p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Link href="/iso-27001/risks/criteria" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            {t('ui.common.criteria')}
                        </Link>
                        {can.create ? (
                            <Link href="/iso-27001/risks/create" className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                                {t('iso27001.risks.new_button')}
                            </Link>
                        ) : null}
                    </div>
                </div>

                <form onSubmit={submit} className="mt-6 grid gap-3 md:grid-cols-3">
                    <select name="status" defaultValue={filters.status} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">{t('ui.common.all_statuses')}</option>
                        {options.statuses.map((status) => (
                            <option key={status} value={status}>
                                {statusLabel(status)}
                            </option>
                        ))}
                    </select>
                    <select name="risk_owner_id" defaultValue={filters.risk_owner_id} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">{t('iso27001.risks.all_owners')}</option>
                        {options.members.map((member) => (
                            <option key={member.id} value={member.id}>
                                {member.name}
                            </option>
                        ))}
                    </select>
                    <button type="submit" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 md:w-fit">
                        {t('ui.common.filter')}
                    </button>
                </form>

                {risks.length === 0 ? (
                    <div className="mt-6">
                        <EmptyState title={t('iso27001.risks.empty')} description={t('iso27001.risks.create_help')} />
                    </div>
                ) : (
                    <div className="mt-6 overflow-x-auto">
                        <table className="min-w-full text-left text-sm">
                            <thead className="border-b border-slate-200 text-slate-500">
                                <tr>
                                    <th className="px-3 py-2 font-medium">{t('iso27001.fields.asset_reference')}</th>
                                    <th className="px-3 py-2 font-medium">{t('iso27001.risks.threat')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.initial')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.residual')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.status')}</th>
                                    <th className="px-3 py-2 font-medium">{t('iso27001.risks.owner')}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {risks.map((risk) => (
                                    <tr key={risk.id} className="border-b border-slate-100">
                                        <td className="px-3 py-3">
                                            <Link href={`/iso-27001/risks/${risk.id}`} className="font-medium text-teal-800">
                                                {risk.asset_name}
                                            </Link>
                                            <div className="text-slate-500">{risk.asset_owner}</div>
                                        </td>
                                        <td className="px-3 py-3">{risk.threat}</td>
                                        <td className="px-3 py-3">{risk.initial_risk ?? '—'}</td>
                                        <td className="px-3 py-3">{risk.residual_risk ?? '—'}</td>
                                        <td className="px-3 py-3">{statusLabel(risk.status)}</td>
                                        <td className="px-3 py-3">{risk.risk_owner}</td>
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
