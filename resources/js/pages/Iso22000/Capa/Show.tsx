import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type ShowProps = {
    organization: { id: number; name: string };
    capa: {
        id: number;
        source: string;
        description: string;
        evidence: string | null;
        immediate_correction: string | null;
        containment: string | null;
        root_cause: string | null;
        corrective_action_plan: string | null;
        deadline: string | null;
        implementation_evidence: string | null;
        effectiveness_verification: string | null;
        effectiveness_verified_by: string | null;
        effectiveness_verified_at: string | null;
        closure_notes: string | null;
        closed_by: string | null;
        closed_at: string | null;
        status: string;
        overdue: boolean;
        revision: number;
        responsible_user: string | null;
        creator: string | null;
        finding: { id: number; description: string; audit_id: number } | null;
        hazard: { id: number; hazard_name: string } | null;
        reviews: Array<{
            revision_number: number;
            status: string;
            change_summary: string | null;
            changed_by: string | null;
            created_at: string | null;
        }>;
    };
    can: { update: boolean; submit: boolean; verify: boolean; close: boolean };
};

export default function Show({ organization, capa, can }: ShowProps) {
    const { t, statusLabel } = useI18n();
    const [verification, setVerification] = useState('');
    const [closureNotes, setClosureNotes] = useState('');

    function sourceLabel(source: string): string {
        const key = `iso22000.capa.sources.${source}`;
        const value = t(key);

        return value === key ? statusLabel(source) : value;
    }

    function verify(event: FormEvent) {
        event.preventDefault();
        router.post(`/iso-22000/capa/${capa.id}/verify`, { effectiveness_verification: verification });
    }

    function close(event: FormEvent) {
        event.preventDefault();
        router.post(`/iso-22000/capa/${capa.id}/close`, { closure_notes: closureNotes });
    }

    return (
        <AppLayout>
            <Head title={t('iso22000.capa.title')} />

            <section className="space-y-6">
                <div className="border border-slate-200 bg-white px-6 py-6">
                    <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                    <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h1 className="text-3xl font-semibold text-slate-900">{t('iso22000.capa.title')}</h1>
                            <p className="mt-2 text-sm text-slate-600">
                                {sourceLabel(capa.source)} · {statusLabel(capa.status)} · {t('ui.common.revision_number', { number: capa.revision })}
                                {capa.overdue ? ` · ${t('ui.common.overdue_inline')}` : ''}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {can.update ? (
                                <Link href={`/iso-22000/capa/${capa.id}/edit`} className="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                    {t('ui.common.edit')}
                                </Link>
                            ) : null}
                            {can.submit ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-22000/capa/${capa.id}/submit`)}>
                                    {t('iso22000.capa.submit_verification')}
                                </button>
                            ) : null}
                        </div>
                    </div>

                    <dl className="mt-6 grid gap-4 text-sm md:grid-cols-2">
                        <Item label={t('ui.common.description')} value={capa.description} />
                        <Item label={t('ui.common.evidence')} value={capa.evidence} />
                        <Item label={t('iso22000.capa.immediate')} value={capa.immediate_correction} />
                        <Item label={t('iso22000.capa.containment')} value={capa.containment} />
                        <Item label={t('iso22000.capa.root_cause')} value={capa.root_cause} />
                        <Item label={t('iso22000.capa.plan')} value={capa.corrective_action_plan} />
                        <Item label={t('ui.common.responsible_person')} value={capa.responsible_user} />
                        <Item label={t('iso22000.capa.deadline')} value={capa.deadline} />
                        <Item label={t('iso22000.capa.implementation')} value={capa.implementation_evidence} />
                        <Item label={t('iso22000.capa.effectiveness')} value={capa.effectiveness_verification} />
                        <Item label={t('ui.common.verified_by')} value={capa.effectiveness_verified_by ? `${capa.effectiveness_verified_by} · ${capa.effectiveness_verified_at}` : null} />
                        <Item label={t('iso22000.capa.closure')} value={capa.closed_by ? `${capa.closed_by} · ${capa.closed_at}` : null} />
                        <Item label={t('iso22000.capa.closure_notes')} value={capa.closure_notes} />
                        <Item label={t('ui.common.created_by')} value={capa.creator} />
                    </dl>

                    <div className="mt-4 space-y-2 text-sm">
                        {capa.finding ? (
                            <p>
                                {t('iso22000.capa.linked_finding')}:{' '}
                                <Link href={`/iso-22000/audits/${capa.finding.audit_id}`} className="text-teal-800">
                                    #{capa.finding.id} {capa.finding.description}
                                </Link>
                            </p>
                        ) : null}
                        {capa.hazard ? (
                            <p>
                                {t('iso22000.capa.linked_hazard')}:{' '}
                                <Link href={`/iso-22000/hazards/${capa.hazard.id}`} className="text-teal-800">
                                    {capa.hazard.hazard_name}
                                </Link>
                            </p>
                        ) : null}
                    </div>
                </div>

                {can.verify ? (
                    <form onSubmit={verify} className="border border-slate-200 bg-white px-6 py-6">
                        <h2 className="text-lg font-semibold">{t('iso22000.capa.effectiveness')}</h2>
                        <textarea
                            value={verification}
                            onChange={(event) => setVerification(event.target.value)}
                            className="mt-3 w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                            rows={3}
                        />
                        <button type="submit" className="mt-3 rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            {t('iso22000.capa.record_verification')}
                        </button>
                    </form>
                ) : null}

                {can.close ? (
                    <form onSubmit={close} className="border border-slate-200 bg-white px-6 py-6">
                        <h2 className="text-lg font-semibold">{t('iso22000.capa.closure')}</h2>
                        <textarea
                            value={closureNotes}
                            onChange={(event) => setClosureNotes(event.target.value)}
                            className="mt-3 w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                            rows={3}
                        />
                        <button type="submit" className="mt-3 rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            {t('iso22000.capa.approve_closure')}
                        </button>
                    </form>
                ) : null}

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">{t('ui.common.change_history')}</h2>
                    <ul className="mt-3 space-y-2 text-sm">
                        {capa.reviews.map((review) => (
                            <li key={review.revision_number} className="border border-slate-200 px-3 py-2">
                                {t('ui.common.revision_number', { number: review.revision_number })} · {statusLabel(review.status)} · {review.change_summary} · {review.changed_by} · {review.created_at}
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
