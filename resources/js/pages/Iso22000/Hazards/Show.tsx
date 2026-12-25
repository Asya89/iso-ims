import { Head, Link, router } from '@inertiajs/react';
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
                                {hazard.hazard_type} · {hazard.status} · revision {hazard.revision} · decision{' '}
                                {hazard.control_decision.replaceAll('_', ' ')}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {can.update ? (
                                <Link href={`/iso-22000/hazards/${hazard.id}/edit`} className="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                    Edit
                                </Link>
                            ) : null}
                            {can.submit ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-22000/hazards/${hazard.id}/submit`)}>
                                    Submit
                                </button>
                            ) : null}
                            {can.review ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-22000/hazards/${hazard.id}/review`)}>
                                    Mark reviewed
                                </button>
                            ) : null}
                            {can.archive ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-22000/hazards/${hazard.id}/archive`)}>
                                    Archive
                                </button>
                            ) : null}
                        </div>
                    </div>

                    <dl className="mt-6 grid gap-4 text-sm md:grid-cols-2">
                        <Item label="Process step" value={hazard.process_step} />
                        <Item label="Product" value={hazard.product} />
                        <Item label="Source" value={hazard.source} />
                        <Item label="Cause" value={hazard.cause} />
                        <Item label="Severity" value={hazard.severity} />
                        <Item label="Likelihood" value={hazard.likelihood} />
                        <Item label="Risk evaluation" value={hazard.risk_evaluation} />
                        <Item label="Evaluation justification" value={hazard.evaluation_justification} />
                        <Item label="Existing control measures" value={hazard.existing_control_measures} />
                        <Item label="Additional control measures" value={hazard.additional_control_measures} />
                        <Item label="Decision justification" value={hazard.decision_justification} />
                        <Item label="Responsible person" value={hazard.responsible_user} />
                        <Item label="Created by" value={hazard.creator} />
                        <Item label="Reviewed by" value={hazard.reviewer ? `${hazard.reviewer} · ${hazard.reviewed_at}` : null} />
                    </dl>
                    <p className="mt-4 text-sm text-slate-500">CCP or OPRP classification is recorded only when a justified decision is entered.</p>
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">Review history</h2>
                    <ul className="mt-3 space-y-2 text-sm">
                        {hazard.reviews.map((review) => (
                            <li key={review.revision_number} className="border border-slate-200 px-3 py-2">
                                Revision {review.revision_number} · {review.status} · {review.change_summary} · decision{' '}
                                {review.control_decision ?? 'undecided'} · {review.changed_by} · {review.created_at}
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
