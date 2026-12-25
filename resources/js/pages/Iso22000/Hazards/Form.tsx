import type { ReactNode } from 'react';

type ScaleOption = { value: string; label: string };

export type HazardFormData = {
    process_step: string;
    product: string;
    hazard_type: string;
    hazard_name: string;
    source: string;
    cause: string;
    severity: string;
    likelihood: string;
    risk_evaluation: string;
    evaluation_justification: string;
    existing_control_measures: string;
    additional_control_measures: string;
    control_decision: string;
    decision_justification: string;
    responsible_user_id: number;
};

type HazardFormProps = {
    data: HazardFormData;
    errors: Record<string, string>;
    options: {
        members: Array<{ id: number; name: string }>;
        hazard_types: string[];
        decisions: string[];
        severity_scale: ScaleOption[];
        likelihood_scale: ScaleOption[];
        evaluation_guidance: string | null;
    };
    onChange: (field: keyof HazardFormData, value: string | number) => void;
};

export default function Form({ data, errors, options, onChange }: HazardFormProps) {
    return (
        <div className="space-y-4">
            {options.evaluation_guidance ? <p className="text-sm text-slate-600">{options.evaluation_guidance}</p> : null}
            <p className="text-sm text-slate-600">
                CCP or OPRP classification is a recorded decision. The system does not classify hazards automatically.
            </p>

            <div className="grid gap-4 md:grid-cols-2">
                <Field label="Process step *" error={errors.process_step}>
                    <input value={data.process_step} onChange={(event) => onChange('process_step', event.target.value)} className={inputClass} />
                </Field>
                <Field label="Product *" error={errors.product}>
                    <input value={data.product} onChange={(event) => onChange('product', event.target.value)} className={inputClass} />
                </Field>
                <Field label="Hazard type *" error={errors.hazard_type}>
                    <select value={data.hazard_type} onChange={(event) => onChange('hazard_type', event.target.value)} className={inputClass}>
                        {options.hazard_types.map((type) => (
                            <option key={type} value={type}>
                                {type}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label="Hazard *" error={errors.hazard_name}>
                    <input value={data.hazard_name} onChange={(event) => onChange('hazard_name', event.target.value)} className={inputClass} />
                </Field>
                <Field label="Responsible person *" error={errors.responsible_user_id}>
                    <select
                        value={data.responsible_user_id}
                        onChange={(event) => onChange('responsible_user_id', Number(event.target.value))}
                        className={inputClass}
                    >
                        {options.members.map((member) => (
                            <option key={member.id} value={member.id}>
                                {member.name}
                            </option>
                        ))}
                    </select>
                </Field>
            </div>

            <Field label="Hazard source" error={errors.source}>
                <textarea value={data.source} onChange={(event) => onChange('source', event.target.value)} className={inputClass} rows={3} />
            </Field>
            <Field label="Cause" error={errors.cause}>
                <textarea value={data.cause} onChange={(event) => onChange('cause', event.target.value)} className={inputClass} rows={3} />
            </Field>

            <div className="grid gap-4 md:grid-cols-2">
                <Field label="Severity" error={errors.severity}>
                    <select value={data.severity} onChange={(event) => onChange('severity', event.target.value)} className={inputClass}>
                        <option value="">Select severity</option>
                        {options.severity_scale.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label="Likelihood" error={errors.likelihood}>
                    <select value={data.likelihood} onChange={(event) => onChange('likelihood', event.target.value)} className={inputClass}>
                        <option value="">Select likelihood</option>
                        {options.likelihood_scale.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </Field>
            </div>

            <Field label="Risk evaluation" error={errors.risk_evaluation}>
                <textarea value={data.risk_evaluation} onChange={(event) => onChange('risk_evaluation', event.target.value)} className={inputClass} rows={3} />
            </Field>
            <Field label="Evaluation justification" error={errors.evaluation_justification}>
                <textarea
                    value={data.evaluation_justification}
                    onChange={(event) => onChange('evaluation_justification', event.target.value)}
                    className={inputClass}
                    rows={3}
                />
            </Field>
            <Field label="Existing control measures" error={errors.existing_control_measures}>
                <textarea
                    value={data.existing_control_measures}
                    onChange={(event) => onChange('existing_control_measures', event.target.value)}
                    className={inputClass}
                    rows={3}
                />
            </Field>
            <Field label="Additional control measures" error={errors.additional_control_measures}>
                <textarea
                    value={data.additional_control_measures}
                    onChange={(event) => onChange('additional_control_measures', event.target.value)}
                    className={inputClass}
                    rows={3}
                />
            </Field>

            <div className="grid gap-4 md:grid-cols-2">
                <Field label="CCP / OPRP decision" error={errors.control_decision}>
                    <select value={data.control_decision} onChange={(event) => onChange('control_decision', event.target.value)} className={inputClass}>
                        {options.decisions.map((decision) => (
                            <option key={decision} value={decision}>
                                {decision.replaceAll('_', ' ')}
                            </option>
                        ))}
                    </select>
                </Field>
            </div>
            <Field label="Decision justification" error={errors.decision_justification}>
                <textarea
                    value={data.decision_justification}
                    onChange={(event) => onChange('decision_justification', event.target.value)}
                    className={inputClass}
                    rows={3}
                />
            </Field>
        </div>
    );
}

function Field({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
    return (
        <label className="block text-sm">
            <span className="text-slate-700">{label}</span>
            <div className="mt-1">{children}</div>
            {error ? <span className="mt-1 block text-red-700">{error}</span> : null}
        </label>
    );
}

const inputClass = 'w-full rounded-md border border-slate-300 px-3 py-2';
