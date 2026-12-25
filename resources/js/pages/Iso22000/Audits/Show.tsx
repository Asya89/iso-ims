import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';

type ChecklistItem = {
    id: number;
    area: string;
    process_name: string | null;
    question: string;
    result: string;
    evidence: string | null;
    notes: string | null;
};

type Finding = {
    id: number;
    iso22000_audit_checklist_item_id: number | null;
    classification: string;
    description: string;
    evidence: string | null;
    responsible_user_id: number | null;
    responsible_user: string | null;
    follow_up: string | null;
    status: string;
    iso22000_capa_id: number | null;
    checklist_question: string | null;
    checklist_area: string | null;
};

type ShowProps = {
    organization: { id: number; name: string };
    audit: {
        id: number;
        title: string;
        scope: string;
        criteria: string;
        planned_start: string | null;
        planned_end: string | null;
        status: string;
        report_summary: string | null;
        follow_up: string | null;
        program: { id: number; year: number; title: string; status: string } | null;
        auditor: string | null;
        responsible_user: string | null;
        creator: string | null;
        checklist_items: ChecklistItem[];
        findings: Finding[];
    };
    options: {
        members: Array<{ id: number; name: string }>;
        results: string[];
        classifications: string[];
        finding_statuses: string[];
    };
    can: { update: boolean; conduct: boolean; report: boolean; close: boolean };
};

export default function Show({ organization, audit, options, can }: ShowProps) {
    const [finding, setFinding] = useState({
        iso22000_audit_checklist_item_id: '',
        classification: 'nonconformity',
        description: '',
        evidence: '',
        responsible_user_id: '',
        follow_up: '',
        status: 'open',
    });
    const [report, setReport] = useState({
        report_summary: audit.report_summary ?? '',
        follow_up: audit.follow_up ?? '',
    });

    function saveChecklist(event: FormEvent<HTMLFormElement>, itemId: number) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.put(`/iso-22000/audits/${audit.id}/checklist/${itemId}`, Object.fromEntries(form.entries()));
    }

    function saveFinding(event: FormEvent) {
        event.preventDefault();
        router.post(`/iso-22000/audits/${audit.id}/findings`, finding);
    }

    function updateFinding(event: FormEvent<HTMLFormElement>, findingId: number) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.put(`/iso-22000/audits/${audit.id}/findings/${findingId}`, Object.fromEntries(form.entries()));
    }

    function saveReport(event: FormEvent) {
        event.preventDefault();
        router.post(`/iso-22000/audits/${audit.id}/report`, report);
    }

    return (
        <AppLayout>
            <Head title={audit.title} />

            <section className="space-y-6">
                <div className="border border-slate-200 bg-white px-6 py-6">
                    <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                    <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h1 className="text-3xl font-semibold text-slate-900">{audit.title}</h1>
                            <p className="mt-2 text-sm text-slate-600">
                                {audit.status.replaceAll('_', ' ')}
                                {audit.program ? ` · ${audit.program.year} ${audit.program.title}` : ''}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {can.update ? (
                                <Link href={`/iso-22000/audits/${audit.id}/edit`} className="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                    Edit plan
                                </Link>
                            ) : null}
                            {can.close ? (
                                <button
                                    type="button"
                                    className="rounded-md border border-slate-300 px-3 py-1.5 text-sm"
                                    onClick={() => router.post(`/iso-22000/audits/${audit.id}/close`)}
                                >
                                    Close audit
                                </button>
                            ) : null}
                        </div>
                    </div>

                    <dl className="mt-6 grid gap-4 text-sm md:grid-cols-2">
                        <Item label="Scope" value={audit.scope} />
                        <Item label="Criteria" value={audit.criteria} />
                        <Item label="Planned start" value={audit.planned_start} />
                        <Item label="Planned end" value={audit.planned_end} />
                        <Item label="Auditor" value={audit.auditor} />
                        <Item label="Responsible person" value={audit.responsible_user} />
                        <Item label="Created by" value={audit.creator} />
                    </dl>
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">Process-based checklist</h2>
                    <p className="mt-1 text-sm text-slate-600">HACCP, PRP, CCP and OPRP questions are recorded with evidence. Results start as pending.</p>
                    <div className="mt-4 space-y-4">
                        {audit.checklist_items.map((item) => (
                            <form key={item.id} onSubmit={(event) => saveChecklist(event, item.id)} className="border border-slate-200 px-4 py-4">
                                <p className="text-xs font-semibold tracking-wide text-teal-800 uppercase">
                                    {item.area} {item.process_name ? `· ${item.process_name}` : ''}
                                </p>
                                <p className="mt-2 text-sm text-slate-800">{item.question}</p>
                                <div className="mt-3 grid gap-3 md:grid-cols-3">
                                    <select name="result" defaultValue={item.result} disabled={!can.conduct} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                                        {options.results.map((result) => (
                                            <option key={result} value={result}>
                                                {result.replaceAll('_', ' ')}
                                            </option>
                                        ))}
                                    </select>
                                    <input
                                        name="evidence"
                                        defaultValue={item.evidence ?? ''}
                                        disabled={!can.conduct}
                                        placeholder="Evidence"
                                        className="rounded-md border border-slate-300 px-3 py-2 text-sm"
                                    />
                                    <input
                                        name="notes"
                                        defaultValue={item.notes ?? ''}
                                        disabled={!can.conduct}
                                        placeholder="Notes"
                                        className="rounded-md border border-slate-300 px-3 py-2 text-sm"
                                    />
                                </div>
                                {can.conduct ? (
                                    <button type="submit" className="mt-3 rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                        Save checklist item
                                    </button>
                                ) : null}
                            </form>
                        ))}
                    </div>
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">Findings</h2>
                    {can.conduct ? (
                        <form onSubmit={saveFinding} className="mt-4 space-y-3 border border-slate-200 px-4 py-4">
                            <select
                                value={finding.iso22000_audit_checklist_item_id}
                                onChange={(event) => setFinding({ ...finding, iso22000_audit_checklist_item_id: event.target.value })}
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">No checklist item</option>
                                {audit.checklist_items.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.area}: {item.question}
                                    </option>
                                ))}
                            </select>
                            <select
                                value={finding.classification}
                                onChange={(event) => setFinding({ ...finding, classification: event.target.value })}
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                            >
                                {options.classifications.map((classification) => (
                                    <option key={classification} value={classification}>
                                        {classification}
                                    </option>
                                ))}
                            </select>
                            <textarea
                                value={finding.description}
                                onChange={(event) => setFinding({ ...finding, description: event.target.value })}
                                placeholder="Finding description"
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                                rows={3}
                            />
                            <input
                                value={finding.evidence}
                                onChange={(event) => setFinding({ ...finding, evidence: event.target.value })}
                                placeholder="Evidence"
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                            />
                            <select
                                value={finding.responsible_user_id}
                                onChange={(event) => setFinding({ ...finding, responsible_user_id: event.target.value })}
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">Responsible person</option>
                                {options.members.map((member) => (
                                    <option key={member.id} value={member.id}>
                                        {member.name}
                                    </option>
                                ))}
                            </select>
                            <textarea
                                value={finding.follow_up}
                                onChange={(event) => setFinding({ ...finding, follow_up: event.target.value })}
                                placeholder="Follow-up"
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                                rows={2}
                            />
                            <button type="submit" className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                                Record finding
                            </button>
                        </form>
                    ) : null}

                    <div className="mt-4 space-y-4">
                        {audit.findings.length === 0 ? <p className="text-sm text-slate-500">No findings recorded.</p> : null}
                        {audit.findings.map((item) => (
                            <form key={item.id} onSubmit={(event) => updateFinding(event, item.id)} className="border border-slate-200 px-4 py-4">
                                <p className="text-sm font-medium text-slate-900">
                                    {item.classification} · {item.status.replaceAll('_', ' ')}
                                </p>
                                {item.checklist_question ? (
                                    <p className="mt-1 text-xs text-slate-500">
                                        {item.checklist_area}: {item.checklist_question}
                                    </p>
                                ) : null}
                                <textarea name="description" defaultValue={item.description} disabled={!can.conduct} className="mt-3 w-full rounded-md border border-slate-300 px-3 py-2 text-sm" rows={2} />
                                <input type="hidden" name="classification" value={item.classification} />
                                <input name="evidence" defaultValue={item.evidence ?? ''} disabled={!can.conduct} className="mt-2 w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                                <select name="responsible_user_id" defaultValue={item.responsible_user_id ?? ''} disabled={!can.conduct} className="mt-2 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Responsible person</option>
                                    {options.members.map((member) => (
                                        <option key={member.id} value={member.id}>
                                            {member.name}
                                        </option>
                                    ))}
                                </select>
                                <textarea name="follow_up" defaultValue={item.follow_up ?? ''} disabled={!can.conduct} className="mt-2 w-full rounded-md border border-slate-300 px-3 py-2 text-sm" rows={2} />
                                <select name="status" defaultValue={item.status} disabled={!can.conduct} className="mt-2 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                    {options.finding_statuses.map((status) => (
                                        <option key={status} value={status}>
                                            {status.replaceAll('_', ' ')}
                                        </option>
                                    ))}
                                </select>
                                {item.classification === 'nonconformity' ? (
                                    <p className="mt-2 text-xs text-slate-500">
                                        {item.iso22000_capa_id ? (
                                            <Link href={`/iso-22000/capa/${item.iso22000_capa_id}`} className="text-teal-800">
                                                Linked ISO 22000 CAPA #{item.iso22000_capa_id}
                                            </Link>
                                        ) : (
                                            <Link href={`/iso-22000/capa/create?finding_id=${item.id}`} className="text-teal-800">
                                                Register ISO 22000 CAPA for this finding
                                            </Link>
                                        )}
                                    </p>
                                ) : null}
                                {can.conduct ? (
                                    <button type="submit" className="mt-3 rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                        Update finding
                                    </button>
                                ) : null}
                            </form>
                        ))}
                    </div>
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">Audit report and follow-up</h2>
                    {can.report ? (
                        <form onSubmit={saveReport} className="mt-4 space-y-3">
                            <textarea
                                value={report.report_summary}
                                onChange={(event) => setReport({ ...report, report_summary: event.target.value })}
                                placeholder="Report summary"
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                                rows={4}
                            />
                            <textarea
                                value={report.follow_up}
                                onChange={(event) => setReport({ ...report, follow_up: event.target.value })}
                                placeholder="Follow-up"
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                                rows={3}
                            />
                            <button type="submit" className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                                Save report
                            </button>
                        </form>
                    ) : (
                        <dl className="mt-4 grid gap-4 text-sm">
                            <Item label="Report summary" value={audit.report_summary} />
                            <Item label="Follow-up" value={audit.follow_up} />
                        </dl>
                    )}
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
