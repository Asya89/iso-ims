import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type ChecklistItem = {
    id: number;
    clause_reference: string | null;
    annex_a_reference: string | null;
    soa_reference: string | null;
    question: string;
    result: string;
    evidence: string | null;
    notes: string | null;
};

type Finding = {
    id: number;
    iso27001_audit_checklist_item_id: number | null;
    classification: string;
    description: string;
    evidence: string | null;
    annex_a_reference: string | null;
    soa_reference: string | null;
    responsible_user_id: number | null;
    responsible_user: string | null;
    follow_up: string | null;
    status: string;
    iso27001_capa_id: number | null;
    checklist_question: string | null;
    clause_reference: string | null;
};

type ShowProps = {
    organization: { id: number; name: string };
    audit: {
        id: number;
        title: string;
        scope: string;
        criteria: string;
        annex_a_references: string | null;
        soa_reference: string | null;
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
    const { t, statusLabel } = useI18n();
    const [finding, setFinding] = useState({
        iso27001_audit_checklist_item_id: '',
        classification: 'nonconformity',
        description: '',
        evidence: '',
        annex_a_reference: '',
        soa_reference: '',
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
        router.put(`/iso-27001/audits/${audit.id}/checklist/${itemId}`, Object.fromEntries(form.entries()));
    }

    function saveFinding(event: FormEvent) {
        event.preventDefault();
        router.post(`/iso-27001/audits/${audit.id}/findings`, finding);
    }

    function updateFinding(event: FormEvent<HTMLFormElement>, findingId: number) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.put(`/iso-27001/audits/${audit.id}/findings/${findingId}`, Object.fromEntries(form.entries()));
    }

    function saveReport(event: FormEvent) {
        event.preventDefault();
        router.post(`/iso-27001/audits/${audit.id}/report`, report);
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
                                {statusLabel(audit.status)}
                                {audit.program ? ` · ${audit.program.year} ${audit.program.title}` : ''}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {can.update ? (
                                <Link href={`/iso-27001/audits/${audit.id}/edit`} className="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                    {t('iso27001.audits.edit_plan')}
                                </Link>
                            ) : null}
                            {can.close ? (
                                <button
                                    type="button"
                                    className="rounded-md border border-slate-300 px-3 py-1.5 text-sm"
                                    onClick={() => router.post(`/iso-27001/audits/${audit.id}/close`)}
                                >
                                    {t('iso27001.audits.close')}
                                </button>
                            ) : null}
                        </div>
                    </div>

                    <dl className="mt-6 grid gap-4 text-sm md:grid-cols-2">
                        <Item label={t('ui.common.scope')} value={audit.scope} />
                        <Item label={t('iso27001.audits.audit_criteria')} value={audit.criteria} />
                        <Item label={t('iso27001.risks.annex')} value={audit.annex_a_references} />
                        <Item label={t('iso27001.reports.statement-of-applicability')} value={audit.soa_reference} />
                        <Item label={t('iso27001.audits.planned_start')} value={audit.planned_start} />
                        <Item label={t('iso27001.audits.planned_end')} value={audit.planned_end} />
                        <Item label={t('ui.common.auditor')} value={audit.auditor} />
                        <Item label={t('ui.common.responsible_person')} value={audit.responsible_user} />
                        <Item label={t('ui.common.created_by')} value={audit.creator} />
                    </dl>
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">{t('iso27001.audits.checklist')}</h2>
                    <p className="mt-1 text-sm text-slate-600">{t('iso27001.audits.intro')}</p>
                    <div className="mt-4 space-y-4">
                        {audit.checklist_items.map((item) => (
                            <form key={item.id} onSubmit={(event) => saveChecklist(event, item.id)} className="border border-slate-200 px-4 py-4">
                                <p className="text-xs font-semibold tracking-wide text-teal-800 uppercase">
                                    {item.clause_reference ? t('ui.common.clause', { clause: item.clause_reference }) : t('ui.common.checklist')}
                                    {item.annex_a_reference ? ` · ${t('ui.common.annex_a')} ${item.annex_a_reference}` : ''}
                                    {item.soa_reference ? ` · ${item.soa_reference}` : ''}
                                </p>
                                <p className="mt-2 text-sm text-slate-800">{item.question}</p>
                                <div className="mt-3 grid gap-3 md:grid-cols-3">
                                    <select name="result" defaultValue={item.result} disabled={!can.conduct} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                                        {options.results.map((result) => (
                                            <option key={result} value={result}>
                                                {statusLabel(result)}
                                            </option>
                                        ))}
                                    </select>
                                    <input
                                        name="evidence"
                                        defaultValue={item.evidence ?? ''}
                                        disabled={!can.conduct}
                                        placeholder={t('ui.common.evidence')}
                                        className="rounded-md border border-slate-300 px-3 py-2 text-sm"
                                    />
                                    <input
                                        name="notes"
                                        defaultValue={item.notes ?? ''}
                                        disabled={!can.conduct}
                                        placeholder={t('ui.common.notes')}
                                        className="rounded-md border border-slate-300 px-3 py-2 text-sm"
                                    />
                                </div>
                                {can.conduct ? (
                                    <button type="submit" className="mt-3 rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                        {t('iso27001.audits.save_item')}
                                    </button>
                                ) : null}
                            </form>
                        ))}
                    </div>
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">{t('ui.common.findings')}</h2>
                    {can.conduct ? (
                        <form onSubmit={saveFinding} className="mt-4 space-y-3 border border-slate-200 px-4 py-4">
                            <select
                                value={finding.iso27001_audit_checklist_item_id}
                                onChange={(event) => setFinding({ ...finding, iso27001_audit_checklist_item_id: event.target.value })}
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">{t('iso27001.audits.no_checklist')}</option>
                                {audit.checklist_items.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.clause_reference}: {item.question}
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
                                        {statusLabel(classification)}
                                    </option>
                                ))}
                            </select>
                            <textarea
                                value={finding.description}
                                onChange={(event) => setFinding({ ...finding, description: event.target.value })}
                                placeholder={t('iso27001.audits.finding_description')}
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                                rows={3}
                            />
                            <input
                                value={finding.evidence}
                                onChange={(event) => setFinding({ ...finding, evidence: event.target.value })}
                                placeholder={t('ui.common.evidence')}
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                            />
                            <input
                                value={finding.annex_a_reference}
                                onChange={(event) => setFinding({ ...finding, annex_a_reference: event.target.value })}
                                placeholder={t('iso27001.risks.annex_one')}
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                            />
                            <input
                                value={finding.soa_reference}
                                onChange={(event) => setFinding({ ...finding, soa_reference: event.target.value })}
                                placeholder={t('iso27001.risks.soa_short')}
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                            />
                            <select
                                value={finding.responsible_user_id}
                                onChange={(event) => setFinding({ ...finding, responsible_user_id: event.target.value })}
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                            >
                                <option value="">{t('ui.common.responsible_person')}</option>
                                {options.members.map((member) => (
                                    <option key={member.id} value={member.id}>
                                        {member.name}
                                    </option>
                                ))}
                            </select>
                            <textarea
                                value={finding.follow_up}
                                onChange={(event) => setFinding({ ...finding, follow_up: event.target.value })}
                                placeholder={t('ui.common.follow_up')}
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                                rows={2}
                            />
                            <button type="submit" className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                                {t('iso27001.audits.record_finding')}
                            </button>
                        </form>
                    ) : null}

                    <div className="mt-4 space-y-4">
                        {audit.findings.length === 0 ? <p className="text-sm text-slate-500">{t('iso27001.audits.no_findings')}</p> : null}
                        {audit.findings.map((item) => (
                            <form key={item.id} onSubmit={(event) => updateFinding(event, item.id)} className="border border-slate-200 px-4 py-4">
                                <p className="text-sm font-medium text-slate-900">
                                    {statusLabel(item.classification)} · {statusLabel(item.status)}
                                </p>
                                {item.checklist_question ? (
                                    <p className="mt-1 text-xs text-slate-500">
                                        {item.clause_reference}: {item.checklist_question}
                                    </p>
                                ) : null}
                                <textarea name="description" defaultValue={item.description} disabled={!can.conduct} className="mt-3 w-full rounded-md border border-slate-300 px-3 py-2 text-sm" rows={2} />
                                <input type="hidden" name="classification" value={item.classification} />
                                <input name="evidence" defaultValue={item.evidence ?? ''} disabled={!can.conduct} className="mt-2 w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                                <input name="annex_a_reference" defaultValue={item.annex_a_reference ?? ''} disabled={!can.conduct} className="mt-2 w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                                <input name="soa_reference" defaultValue={item.soa_reference ?? ''} disabled={!can.conduct} className="mt-2 w-full rounded-md border border-slate-300 px-3 py-2 text-sm" />
                                <select name="responsible_user_id" defaultValue={item.responsible_user_id ?? ''} disabled={!can.conduct} className="mt-2 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">{t('ui.common.responsible_person')}</option>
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
                                            {statusLabel(status)}
                                        </option>
                                    ))}
                                </select>
                                {item.classification === 'nonconformity' ? (
                                    <p className="mt-2 text-xs text-slate-500">
                                        {item.iso27001_capa_id ? (
                                            <Link href={`/iso-27001/capa/${item.iso27001_capa_id}`} className="text-teal-800">
                                                {t('iso27001.audits.linked_capa', { id: item.iso27001_capa_id })}
                                            </Link>
                                        ) : (
                                            <Link href={`/iso-27001/capa/create?finding_id=${item.id}`} className="text-teal-800">
                                                {t('iso27001.audits.register_capa')}
                                            </Link>
                                        )}
                                    </p>
                                ) : null}
                                {can.conduct ? (
                                    <button type="submit" className="mt-3 rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                        {t('iso27001.audits.update_finding')}
                                    </button>
                                ) : null}
                            </form>
                        ))}
                    </div>
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">{t('iso27001.audits.report')}</h2>
                    {can.report ? (
                        <form onSubmit={saveReport} className="mt-4 space-y-3">
                            <textarea
                                value={report.report_summary}
                                onChange={(event) => setReport({ ...report, report_summary: event.target.value })}
                                placeholder={t('iso27001.audits.report_summary')}
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                                rows={4}
                            />
                            <textarea
                                value={report.follow_up}
                                onChange={(event) => setReport({ ...report, follow_up: event.target.value })}
                                placeholder={t('ui.common.follow_up')}
                                className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                                rows={3}
                            />
                            <button type="submit" className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                                {t('iso27001.audits.save_report')}
                            </button>
                        </form>
                    ) : (
                        <dl className="mt-4 grid gap-4 text-sm">
                            <Item label={t('iso27001.audits.report_summary')} value={audit.report_summary} />
                            <Item label={t('ui.common.follow_up')} value={audit.follow_up} />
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
