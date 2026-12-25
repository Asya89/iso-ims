import { Head, Link, router } from '@inertiajs/react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type ShowProps = {
    organization: { id: number; name: string };
    hazard: {
        id: number;
        process_step: string;
        product: string;
        hazard_type: string;
        hazard_name: string;
        source: string | null;
        cause: string | null;
        severity: string | null;
        likelihood: string | null;
        risk_evaluation: string | null;
        evaluation_justification: string | null;
        existing_control_measures: string | null;
        additional_control_measures: string | null;
        control_decision: string;
        decision_justification: string | null;
        status: string;
        revision: number;
        responsible_user: string | null;
        creator: string | null;
        reviewer: string | null;
        reviewed_at: string | null;
        reviews: Array<{
            revision_number: number;
            status: string;
            change_summary: string | null;
            changed_by: string | null;
            created_at: string | null;
            control_decision: string | null;
        }>;
    };
    can: { update: boolean; submit: boolean; review: boolean; archive: boolean };
};

export default function Show({ organization, hazard, can }: ShowProps) {
    const { t, statusLabel } = useI18n();

    function scaleLabel(kind: 'severity' | 'likelihood', value: string | null): string | null {
        if (!value) {
            return null;
        }

        const key = `iso22000.scales.${kind}.${value}`;
        const translated = t(key);

        return translated === key ? value : translated;
    }

    return (
        <AppLayout>
            <Head title={hazard.hazard_name} />

            <section className="space-y-6">
                <div className="border border-slate-200 bg-white px-6 py-6">
                    <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                    <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h1 className="text-3xl font-semibold text-slate-900">{hazard.hazard_name}</h1>
                            <p className="mt-2 text-sm text-slate-600">
                                {statusLabel(hazard.hazard_type)} · {statusLabel(hazard.status)} · {t('ui.common.revision_number', { number: hazard.revision })} ·{' '}
                                {t('ui.common.decision')} {statusLabel(hazard.control_decision)}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {can.update ? (
                                <Link href={`/iso-22000/hazards/${hazard.id}/edit`} className="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                    {t('ui.common.edit')}
                                </Link>
                            ) : null}
                            {can.submit ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-22000/hazards/${hazard.id}/submit`)}>
                                    {t('ui.common.submit')}
                                </button>
                            ) : null}
                            {can.review ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-22000/hazards/${hazard.id}/review`)}>
                                    {t('iso22000.hazards.mark_reviewed')}
                                </button>
                            ) : null}
                            {can.archive ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-22000/hazards/${hazard.id}/archive`)}>
                                    {t('ui.common.archive')}
                                </button>
                            ) : null}
                        </div>
                    </div>

                    <dl className="mt-6 grid gap-4 text-sm md:grid-cols-2">
                        <Item label={t('iso22000.hazards.process_step')} value={hazard.process_step} />
                        <Item label={t('iso22000.hazards.product')} value={hazard.product} />
                        <Item label={t('iso22000.hazards.source')} value={hazard.source} />
                        <Item label={t('iso22000.hazards.cause')} value={hazard.cause} />
                        <Item label={t('iso22000.hazards.severity')} value={scaleLabel('severity', hazard.severity)} />
                        <Item label={t('iso22000.hazards.likelihood')} value={scaleLabel('likelihood', hazard.likelihood)} />
                        <Item label={t('iso22000.hazards.evaluation')} value={hazard.risk_evaluation} />
                        <Item label={t('iso22000.hazards.evaluation_justification')} value={hazard.evaluation_justification} />
                        <Item label={t('iso22000.hazards.existing_controls')} value={hazard.existing_control_measures} />
                        <Item label={t('iso22000.hazards.additional_controls')} value={hazard.additional_control_measures} />
                        <Item label={t('iso22000.hazards.decision_justification')} value={hazard.decision_justification} />
                        <Item label={t('ui.common.responsible_person')} value={hazard.responsible_user} />
                        <Item label={t('ui.common.created_by')} value={hazard.creator} />
                        <Item label={t('ui.common.reviewed_by')} value={hazard.reviewer ? `${hazard.reviewer} · ${hazard.reviewed_at}` : null} />
                    </dl>
                    <p className="mt-4 text-sm text-slate-500">{t('iso22000.hazards.decision_recorded')}</p>
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">{t('ui.common.review_history')}</h2>
                    <ul className="mt-3 space-y-2 text-sm">
                        {hazard.reviews.map((review) => (
                            <li key={review.revision_number} className="border border-slate-200 px-3 py-2">
                                {t('ui.common.revision_number', { number: review.revision_number })} · {statusLabel(review.status)} · {review.change_summary} · {t('ui.common.decision')}{' '}
                                {statusLabel(review.control_decision ?? 'undecided')} · {review.changed_by} · {review.created_at}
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
