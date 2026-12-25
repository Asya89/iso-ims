import type { ReactNode } from 'react';
import { useI18n } from '@/i18n';

type ScaleOption = { value: string; label: string };

export type RiskFormData = {
    asset_name: string;
    asset_owner: string;
    threat: string;
    vulnerability: string;
    confidentiality_impact: string;
    integrity_impact: string;
    availability_impact: string;
    likelihood: string;
    consequence: string;
    existing_controls: string;
    risk_owner_id: number;
    treatment_plan: string;
    initial_risk: string;
    residual_risk: string;
    annex_a_references: string;
    soa_reference: string;
};

type RiskFormProps = {
    data: RiskFormData;
    errors: Record<string, string>;
    options: {
        members: Array<{ id: number; name: string }>;
        cia_impacts: string[];
        likelihood_scale: ScaleOption[];
        consequence_scale: ScaleOption[];
        cia_scale: ScaleOption[];
        acceptance_criteria: string | null;
    };
    onChange: (field: keyof RiskFormData, value: string | number) => void;
};

export default function Form({ data, errors, options, onChange }: RiskFormProps) {
    const { t, statusLabel } = useI18n();
    const ciaOptions = options.cia_scale.length > 0 ? options.cia_scale : options.cia_impacts.map((value) => ({ value, label: statusLabel(value) }));

    return (
        <div className="space-y-4">
            {options.acceptance_criteria ? <p className="text-sm text-slate-600">{options.acceptance_criteria}</p> : null}

            <div className="grid gap-4 md:grid-cols-2">
                <Field label={`${t('iso27001.risks.asset')} *`} error={errors.asset_name}>
                    <input value={data.asset_name} onChange={(event) => onChange('asset_name', event.target.value)} className={inputClass} />
                </Field>
                <Field label={`${t('iso27001.risks.asset_owner')} *`} error={errors.asset_owner}>
                    <input value={data.asset_owner} onChange={(event) => onChange('asset_owner', event.target.value)} className={inputClass} />
                </Field>
                <Field label={`${t('iso27001.risks.owner')} *`} error={errors.risk_owner_id}>
                    <select
                        value={data.risk_owner_id}
                        onChange={(event) => onChange('risk_owner_id', Number(event.target.value))}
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

            <Field label={`${t('iso27001.risks.threat')} *`} error={errors.threat}>
                <textarea value={data.threat} onChange={(event) => onChange('threat', event.target.value)} className={inputClass} rows={3} />
            </Field>
            <Field label={`${t('iso27001.risks.vulnerability')} *`} error={errors.vulnerability}>
                <textarea value={data.vulnerability} onChange={(event) => onChange('vulnerability', event.target.value)} className={inputClass} rows={3} />
            </Field>

            <div className="grid gap-4 md:grid-cols-3">
                <Field label={t('iso27001.risks.confidentiality')} error={errors.confidentiality_impact}>
                    <select
                        value={data.confidentiality_impact}
                        onChange={(event) => onChange('confidentiality_impact', event.target.value)}
                        className={inputClass}
                    >
                        <option value="">{t('ui.common.select')}</option>
                        {ciaOptions.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label={t('iso27001.risks.integrity')} error={errors.integrity_impact}>
                    <select value={data.integrity_impact} onChange={(event) => onChange('integrity_impact', event.target.value)} className={inputClass}>
                        <option value="">{t('ui.common.select')}</option>
                        {ciaOptions.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label={t('iso27001.risks.availability')} error={errors.availability_impact}>
                    <select
                        value={data.availability_impact}
                        onChange={(event) => onChange('availability_impact', event.target.value)}
                        className={inputClass}
                    >
                        <option value="">{t('ui.common.select')}</option>
                        {ciaOptions.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </Field>
            </div>

            <div className="grid gap-4 md:grid-cols-2">
                <Field label={t('iso27001.risks.likelihood')} error={errors.likelihood}>
                    <select value={data.likelihood} onChange={(event) => onChange('likelihood', event.target.value)} className={inputClass}>
                        <option value="">{t('iso27001.risks.select_likelihood')}</option>
                        {options.likelihood_scale.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label={t('iso27001.risks.consequence')} error={errors.consequence}>
                    <select value={data.consequence} onChange={(event) => onChange('consequence', event.target.value)} className={inputClass}>
                        <option value="">{t('iso27001.risks.select_consequence')}</option>
                        {options.consequence_scale.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label={t('iso27001.risks.initial')} error={errors.initial_risk}>
                    <input value={data.initial_risk} onChange={(event) => onChange('initial_risk', event.target.value)} className={inputClass} />
                </Field>
                <Field label={t('iso27001.risks.residual')} error={errors.residual_risk}>
                    <input value={data.residual_risk} onChange={(event) => onChange('residual_risk', event.target.value)} className={inputClass} />
                </Field>
            </div>

            <Field label={t('iso27001.risks.existing_controls')} error={errors.existing_controls}>
                <textarea value={data.existing_controls} onChange={(event) => onChange('existing_controls', event.target.value)} className={inputClass} rows={3} />
            </Field>
            <Field label={t('iso27001.risks.treatment')} error={errors.treatment_plan}>
                <textarea value={data.treatment_plan} onChange={(event) => onChange('treatment_plan', event.target.value)} className={inputClass} rows={3} />
            </Field>
            <Field label={t('iso27001.risks.annex_form')} error={errors.annex_a_references}>
                <textarea
                    value={data.annex_a_references}
                    onChange={(event) => onChange('annex_a_references', event.target.value)}
                    className={inputClass}
                    rows={2}
                />
            </Field>
            <Field label={t('iso27001.risks.soa')} error={errors.soa_reference}>
                <textarea value={data.soa_reference} onChange={(event) => onChange('soa_reference', event.target.value)} className={inputClass} rows={2} />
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
