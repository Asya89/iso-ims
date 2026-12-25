import type { ReactNode } from 'react';
import { useI18n } from '@/i18n';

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
    const { t, statusLabel } = useI18n();

    return (
        <div className="space-y-4">
            {options.evaluation_guidance ? <p className="text-sm text-slate-600">{options.evaluation_guidance}</p> : null}
            <p className="text-sm text-slate-600">{t('iso22000.hazards.decision_notice')}</p>

            <div className="grid gap-4 md:grid-cols-2">
                <Field label={`${t('iso22000.hazards.process_step')} *`} error={errors.process_step}>
                    <input value={data.process_step} onChange={(event) => onChange('process_step', event.target.value)} className={inputClass} />
                </Field>
                <Field label={`${t('iso22000.hazards.product')} *`} error={errors.product}>
                    <input value={data.product} onChange={(event) => onChange('product', event.target.value)} className={inputClass} />
                </Field>
                <Field label={`${t('iso22000.hazards.hazard_type')} *`} error={errors.hazard_type}>
                    <select value={data.hazard_type} onChange={(event) => onChange('hazard_type', event.target.value)} className={inputClass}>
                        {options.hazard_types.map((type) => (
                            <option key={type} value={type}>
                                {statusLabel(type)}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label={`${t('iso22000.hazards.hazard')} *`} error={errors.hazard_name}>
                    <input value={data.hazard_name} onChange={(event) => onChange('hazard_name', event.target.value)} className={inputClass} />
                </Field>
                <Field label={`${t('ui.common.responsible_person')} *`} error={errors.responsible_user_id}>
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

            <Field label={t('iso22000.hazards.source')} error={errors.source}>
                <textarea value={data.source} onChange={(event) => onChange('source', event.target.value)} className={inputClass} rows={3} />
            </Field>
            <Field label={t('iso22000.hazards.cause')} error={errors.cause}>
                <textarea value={data.cause} onChange={(event) => onChange('cause', event.target.value)} className={inputClass} rows={3} />
            </Field>

            <div className="grid gap-4 md:grid-cols-2">
                <Field label={t('iso22000.hazards.severity')} error={errors.severity}>
                    <select value={data.severity} onChange={(event) => onChange('severity', event.target.value)} className={inputClass}>
                        <option value="">{t('iso22000.hazards.select_severity')}</option>
                        {options.severity_scale.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label={t('iso22000.hazards.likelihood')} error={errors.likelihood}>
                    <select value={data.likelihood} onChange={(event) => onChange('likelihood', event.target.value)} className={inputClass}>
                        <option value="">{t('iso22000.hazards.select_likelihood')}</option>
                        {options.likelihood_scale.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </Field>
            </div>

            <Field label={t('iso22000.hazards.evaluation')} error={errors.risk_evaluation}>
                <textarea value={data.risk_evaluation} onChange={(event) => onChange('risk_evaluation', event.target.value)} className={inputClass} rows={3} />
            </Field>
            <Field label={t('iso22000.hazards.evaluation_justification')} error={errors.evaluation_justification}>
                <textarea
                    value={data.evaluation_justification}
                    onChange={(event) => onChange('evaluation_justification', event.target.value)}
                    className={inputClass}
                    rows={3}
                />
            </Field>
            <Field label={t('iso22000.hazards.existing_controls')} error={errors.existing_control_measures}>
                <textarea
                    value={data.existing_control_measures}
                    onChange={(event) => onChange('existing_control_measures', event.target.value)}
                    className={inputClass}
                    rows={3}
                />
            </Field>
            <Field label={t('iso22000.hazards.additional_controls')} error={errors.additional_control_measures}>
                <textarea
                    value={data.additional_control_measures}
                    onChange={(event) => onChange('additional_control_measures', event.target.value)}
                    className={inputClass}
                    rows={3}
                />
            </Field>

            <div className="grid gap-4 md:grid-cols-2">
                <Field label={t('iso22000.hazards.decision')} error={errors.control_decision}>
                    <select value={data.control_decision} onChange={(event) => onChange('control_decision', event.target.value)} className={inputClass}>
                        {options.decisions.map((decision) => (
                            <option key={decision} value={decision}>
                                {statusLabel(decision)}
                            </option>
                        ))}
                    </select>
                </Field>
            </div>
            <Field label={t('iso22000.hazards.decision_justification')} error={errors.decision_justification}>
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
