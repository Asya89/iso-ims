import { Head, Link, router } from '@inertiajs/react';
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
                                {risk.status} · revision {risk.revision} · initial {risk.initial_risk ?? '—'} · residual {risk.residual_risk ?? '—'}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {can.update ? (
                                <Link href={`/iso-27001/risks/${risk.id}/edit`} className="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                    Edit
                                </Link>
                            ) : null}
                            {can.submit ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-27001/risks/${risk.id}/submit`)}>
                                    Submit
                                </button>
                            ) : null}
                            {can.review ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-27001/risks/${risk.id}/review`)}>
                                    Mark reviewed
                                </button>
                            ) : null}
                            {can.archive ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-27001/risks/${risk.id}/archive`)}>
                                    Archive
                                </button>
                            ) : null}
                        </div>
                    </div>

                    <dl className="mt-6 grid gap-4 text-sm md:grid-cols-2">
                        <Item label="Asset owner" value={risk.asset_owner} />
                        <Item label="Risk owner" value={risk.risk_owner} />
                        <Item label="Threat" value={risk.threat} />
                        <Item label="Vulnerability" value={risk.vulnerability} />
                        <Item label="Confidentiality" value={risk.confidentiality_impact} />
                        <Item label="Integrity" value={risk.integrity_impact} />
                        <Item label="Availability" value={risk.availability_impact} />
                        <Item label="Likelihood" value={risk.likelihood} />
                        <Item label="Consequence" value={risk.consequence} />
                        <Item label="Existing controls" value={risk.existing_controls} />
                        <Item label="Treatment plan" value={risk.treatment_plan} />
                        <Item label="Annex A references" value={risk.annex_a_references} />
                        <Item label="SoA reference" value={risk.soa_reference} />
                        <Item label="Created by" value={risk.creator} />
                        <Item label="Reviewed by" value={risk.reviewer ? `${risk.reviewer} · ${risk.reviewed_at}` : null} />
                    </dl>
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">Review history</h2>
                    <ul className="mt-3 space-y-2 text-sm">
                        {risk.reviews.map((review) => (
                            <li key={review.revision_number} className="border border-slate-200 px-3 py-2">
                                Revision {review.revision_number} · {review.status} · {review.change_summary} · residual{' '}
                                {review.residual_risk ?? '—'} · {review.changed_by} · {review.created_at}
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
