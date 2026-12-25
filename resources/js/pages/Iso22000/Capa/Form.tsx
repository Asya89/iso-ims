export type CapaFormData = {
    source: string;
    iso22000_audit_finding_id: number | '';
    iso22000_hazard_id: number | '';
    description: string;
    evidence: string;
    immediate_correction: string;
    containment: string;
    root_cause: string;
    corrective_action_plan: string;
    responsible_user_id: number;
    deadline: string;
    implementation_evidence: string;
};

type FormProps = {
    data: CapaFormData;
    errors: Record<string, string>;
    options: {
        members: Array<{ id: number; name: string }>;
        sources: string[];
        findings: Array<{ id: number; label: string }>;
        hazards: Array<{ id: number; label: string }>;
    };
    onChange: (field: keyof CapaFormData, value: string | number) => void;
};

export default function Form({ data, errors, options, onChange }: FormProps) {
    return (
        <div className="space-y-4">
            <label className="block text-sm">
                <span className="text-slate-600">Source</span>
                <select value={data.source} onChange={(event) => onChange('source', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2">
                    {options.sources.map((source) => (
                        <option key={source} value={source}>
                            {source.replaceAll('_', ' ')}
                        </option>
                    ))}
                </select>
            </label>
            <label className="block text-sm">
                <span className="text-slate-600">ISO 22000 audit finding</span>
                <select
                    value={data.iso22000_audit_finding_id}
                    onChange={(event) => onChange('iso22000_audit_finding_id', event.target.value === '' ? '' : Number(event.target.value))}
                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                >
                    <option value="">No audit finding</option>
                    {options.findings.map((finding) => (
                        <option key={finding.id} value={finding.id}>
                            {finding.label}
                        </option>
                    ))}
                </select>
                {errors.iso22000_audit_finding_id ? <p className="mt-1 text-sm text-red-700">{errors.iso22000_audit_finding_id}</p> : null}
            </label>
            <label className="block text-sm">
                <span className="text-slate-600">Hazard record</span>
                <select
                    value={data.iso22000_hazard_id}
                    onChange={(event) => onChange('iso22000_hazard_id', event.target.value === '' ? '' : Number(event.target.value))}
                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                >
                    <option value="">No hazard record</option>
                    {options.hazards.map((hazard) => (
                        <option key={hazard.id} value={hazard.id}>
                            {hazard.label}
                        </option>
                    ))}
                </select>
            </label>
            <label className="block text-sm">
                <span className="text-slate-600">Description</span>
                <textarea value={data.description} onChange={(event) => onChange('description', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" rows={3} />
                {errors.description ? <p className="mt-1 text-sm text-red-700">{errors.description}</p> : null}
            </label>
            <label className="block text-sm">
                <span className="text-slate-600">Evidence</span>
                <textarea value={data.evidence} onChange={(event) => onChange('evidence', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" rows={2} />
            </label>
            <label className="block text-sm">
                <span className="text-slate-600">Immediate correction</span>
                <textarea value={data.immediate_correction} onChange={(event) => onChange('immediate_correction', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" rows={2} />
            </label>
            <label className="block text-sm">
                <span className="text-slate-600">Containment</span>
                <textarea value={data.containment} onChange={(event) => onChange('containment', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" rows={2} />
            </label>
            <label className="block text-sm">
                <span className="text-slate-600">Root cause analysis</span>
                <textarea value={data.root_cause} onChange={(event) => onChange('root_cause', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" rows={2} />
            </label>
            <label className="block text-sm">
                <span className="text-slate-600">Corrective action plan</span>
                <textarea value={data.corrective_action_plan} onChange={(event) => onChange('corrective_action_plan', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" rows={2} />
            </label>
            <div className="grid gap-4 md:grid-cols-2">
                <label className="block text-sm">
                    <span className="text-slate-600">Responsible person</span>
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
                </label>
                <label className="block text-sm">
                    <span className="text-slate-600">Deadline</span>
                    <input type="date" value={data.deadline} onChange={(event) => onChange('deadline', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" />
                    {errors.deadline ? <p className="mt-1 text-sm text-red-700">{errors.deadline}</p> : null}
                </label>
            </div>
            <label className="block text-sm">
                <span className="text-slate-600">Implementation evidence</span>
                <textarea value={data.implementation_evidence} onChange={(event) => onChange('implementation_evidence', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" rows={2} />
            </label>
        </div>
    );
}
