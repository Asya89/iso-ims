import { Head, Link, router } from '@inertiajs/react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type ShowProps = {
    organization: { id: number; name: string };
    risk: {
        id: number;
        asset_name: string;
        asset_owner: string;
        threat: string;
        vulnerability: string;
        confidentiality_impact: string | null;
        integrity_impact: string | null;
        availability_impact: string | null;
        likelihood: string | null;
        consequence: string | null;
        existing_controls: string | null;
        treatment_plan: string | null;
        initial_risk: string | null;
        residual_risk: string | null;
        annex_a_references: string | null;
        soa_reference: string | null;
        status: string;
        revision: number;
        risk_owner: string | null;
        creator: string | null;
        reviewer: string | null;
        reviewed_at: string | null;
        reviews: Array<{
            revision_number: number;
            status: string;
            change_summary: string | null;
            changed_by: string | null;
            created_at: string | null;
            residual_risk: string | null;
        }>;
    };
    can: { update: boolean; submit: boolean; review: boolean; archive: boolean };
};

export default function Show({ organization, risk, can }: ShowProps) {
    const { t, statusLabel } = useI18n();

    function scaleLabel(kind: 'likelihood' | 'consequence', value: string | null): string | null {
        if (!value) {
            return null;
        }

        const key = `iso27001.scales.${kind}.${value}`;
        const translated = t(key);

        return translated === key ? value : translated;
    }

    return (
        <AppLayout>
            <Head title={risk.asset_name} />

            <section className="space-y-6">
                <div className="border border-slate-200 bg-white px-6 py-6">
                    <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                    <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h1 className="text-3xl font-semibold text-slate-900">{risk.asset_name}</h1>
                            <p className="mt-2 text-sm text-slate-600">
                                {t('iso27001.risks.revision_meta', {
                                    status: statusLabel(risk.status),
                                    revision: risk.revision,
                                    initial: risk.initial_risk ?? '—',
                                    residual: risk.residual_risk ?? '—',
                                })}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {can.update ? (
                                <Link href={`/iso-27001/risks/${risk.id}/edit`} className="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                    {t('ui.common.edit')}
                                </Link>
                            ) : null}
                            {can.submit ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-27001/risks/${risk.id}/submit`)}>
                                    {t('ui.common.submit')}
                                </button>
                            ) : null}
                            {can.review ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-27001/risks/${risk.id}/review`)}>
                                    {t('iso27001.risks.mark_reviewed')}
                                </button>
                            ) : null}
                            {can.archive ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-27001/risks/${risk.id}/archive`)}>
                                    {t('ui.common.archive')}
                                </button>
                            ) : null}
                        </div>
                    </div>

                    <dl className="mt-6 grid gap-4 text-sm md:grid-cols-2">
                        <Item label={t('iso27001.risks.asset_owner')} value={risk.asset_owner} />
                        <Item label={t('iso27001.risks.owner')} value={risk.risk_owner} />
                        <Item label={t('iso27001.risks.threat')} value={risk.threat} />
                        <Item label={t('iso27001.risks.vulnerability')} value={risk.vulnerability} />
                        <Item label={t('iso27001.risks.confidentiality')} value={risk.confidentiality_impact ? statusLabel(risk.confidentiality_impact) : null} />
                        <Item label={t('iso27001.risks.integrity')} value={risk.integrity_impact ? statusLabel(risk.integrity_impact) : null} />
                        <Item label={t('iso27001.risks.availability')} value={risk.availability_impact ? statusLabel(risk.availability_impact) : null} />
                        <Item label={t('iso27001.risks.likelihood')} value={scaleLabel('likelihood', risk.likelihood)} />
                        <Item label={t('iso27001.risks.consequence')} value={scaleLabel('consequence', risk.consequence)} />
                        <Item label={t('iso27001.risks.existing_controls')} value={risk.existing_controls} />
                        <Item label={t('iso27001.risks.treatment')} value={risk.treatment_plan} />
                        <Item label={t('iso27001.risks.annex')} value={risk.annex_a_references} />
                        <Item label={t('iso27001.risks.soa_short')} value={risk.soa_reference} />
                        <Item label={t('ui.common.created_by')} value={risk.creator} />
                        <Item label={t('ui.common.reviewed_by')} value={risk.reviewer ? `${risk.reviewer} · ${risk.reviewed_at}` : null} />
                    </dl>
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">{t('ui.common.review_history')}</h2>
                    <ul className="mt-3 space-y-2 text-sm">
                        {risk.reviews.map((review) => (
                            <li key={review.revision_number} className="border border-slate-200 px-3 py-2">
                                {t('ui.common.revision_number', { number: review.revision_number })} · {statusLabel(review.status)} · {review.change_summary} ·{' '}
                                {t('ui.common.residual')} {review.residual_risk ?? '—'} · {review.changed_by} · {review.created_at}
                            </li>
                        ))}
                    </ul>
                </div>
            </section>
        </AppLayout>
    );
}

function Item({ label, value }: { label: string; value: string | null }) {
    return (
        <div>
            <dt className="text-slate-500">{label}</dt>
            <dd className="font-medium">{value || '—'}</dd>
        </div>
    );
}
