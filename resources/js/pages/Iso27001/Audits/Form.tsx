import { useI18n } from '@/i18n';

export type AuditFormData = {
    iso27001_audit_program_id: number | '';
    title: string;
    scope: string;
    criteria: string;
    annex_a_references: string;
    soa_reference: string;
    planned_start: string;
    planned_end: string;
    auditor_user_id: number;
    responsible_user_id: number;
    status: string;
};

type FormProps = {
    data: AuditFormData;
    errors: Record<string, string>;
    options: {
        members: Array<{ id: number; name: string }>;
        programs: Array<{ id: number; year: number; title: string }>;
        statuses: string[];
    };
    includeStatus?: boolean;
    onChange: (field: keyof AuditFormData, value: string | number) => void;
};

export default function Form({ data, errors, options, includeStatus = true, onChange }: FormProps) {
    const { t, statusLabel } = useI18n();

    return (
        <div className="space-y-4">
            <label className="block text-sm">
                <span className="text-slate-600">{t('iso27001.audits.program')}</span>
                <select
                    value={data.iso27001_audit_program_id}
                    onChange={(event) => onChange('iso27001_audit_program_id', event.target.value === '' ? '' : Number(event.target.value))}
                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                >
                    <option value="">{t('iso27001.audits.no_program_selected')}</option>
                    {options.programs.map((program) => (
                        <option key={program.id} value={program.id}>
                            {program.year} · {program.title}
                        </option>
                    ))}
                </select>
            </label>
            <label className="block text-sm">
                <span className="text-slate-600">{t('ui.common.title')}</span>
                <input value={data.title} onChange={(event) => onChange('title', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" />
                {errors.title ? <p className="mt-1 text-sm text-red-700">{errors.title}</p> : null}
            </label>
            <label className="block text-sm">
                <span className="text-slate-600">{t('ui.common.scope')}</span>
                <textarea value={data.scope} onChange={(event) => onChange('scope', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" rows={3} />
                {errors.scope ? <p className="mt-1 text-sm text-red-700">{errors.scope}</p> : null}
            </label>
            <label className="block text-sm">
                <span className="text-slate-600">{t('iso27001.audits.audit_criteria')}</span>
                <textarea value={data.criteria} onChange={(event) => onChange('criteria', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" rows={3} />
                {errors.criteria ? <p className="mt-1 text-sm text-red-700">{errors.criteria}</p> : null}
            </label>
            <label className="block text-sm">
                <span className="text-slate-600">{t('iso27001.risks.annex')}</span>
                <textarea value={data.annex_a_references} onChange={(event) => onChange('annex_a_references', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" rows={2} />
            </label>
            <label className="block text-sm">
                <span className="text-slate-600">{t('iso27001.risks.soa')}</span>
                <input value={data.soa_reference} onChange={(event) => onChange('soa_reference', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" />
            </label>
            <div className="grid gap-4 md:grid-cols-2">
                <label className="block text-sm">
                    <span className="text-slate-600">{t('iso27001.audits.planned_start')}</span>
                    <input type="date" value={data.planned_start} onChange={(event) => onChange('planned_start', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" />
                </label>
                <label className="block text-sm">
                    <span className="text-slate-600">{t('iso27001.audits.planned_end')}</span>
                    <input type="date" value={data.planned_end} onChange={(event) => onChange('planned_end', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" />
                    {errors.planned_end ? <p className="mt-1 text-sm text-red-700">{errors.planned_end}</p> : null}
                </label>
            </div>
            <div className="grid gap-4 md:grid-cols-2">
                <label className="block text-sm">
                    <span className="text-slate-600">{t('ui.common.auditor')}</span>
                    <select
                        value={data.auditor_user_id}
                        onChange={(event) => onChange('auditor_user_id', Number(event.target.value))}
                        className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                    >
                        {options.members.map((member) => (
                            <option key={member.id} value={member.id}>
                                {member.name}
                            </option>
                        ))}
                    </select>
                    {errors.auditor_user_id ? <p className="mt-1 text-sm text-red-700">{errors.auditor_user_id}</p> : null}
                </label>
                <label className="block text-sm">
                    <span className="text-slate-600">{t('ui.common.responsible_person')}</span>
                    <select
                        value={data.responsible_user_id}
                        onChange={(event) => onChange('responsible_user_id', Number(event.target.value))}
                        className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                    >
                        {options.members.map((member) => (
                            <option key={member.id} value={member.id}>
                                {member.name}
                            </option>
                        ))}
                    </select>
                    {errors.responsible_user_id ? <p className="mt-1 text-sm text-red-700">{errors.responsible_user_id}</p> : null}
                </label>
            </div>
            {includeStatus ? (
                <label className="block text-sm">
                    <span className="text-slate-600">{t('ui.common.status')}</span>
                    <select value={data.status} onChange={(event) => onChange('status', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2">
                        {options.statuses.map((status) => (
                            <option key={status} value={status}>
                                {statusLabel(status)}
                            </option>
                        ))}
                    </select>
                </label>
            ) : null}
        </div>
    );
}
