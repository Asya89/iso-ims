import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';
import Form, { type RiskFormData } from '@/pages/Iso27001/Risks/Form';

type EditProps = {
    organization: { id: number; name: string };
    risk: RiskFormData & { id: number };
    options: {
        members: Array<{ id: number; name: string }>;
        cia_impacts: string[];
        likelihood_scale: Array<{ value: string; label: string }>;
        consequence_scale: Array<{ value: string; label: string }>;
        cia_scale: Array<{ value: string; label: string }>;
        acceptance_criteria: string | null;
    };
};

export default function Edit({ organization, risk, options }: EditProps) {
    const { t } = useI18n();
    const [data, setData] = useState<RiskFormData>({
        asset_name: risk.asset_name,
        asset_owner: risk.asset_owner,
        threat: risk.threat,
        vulnerability: risk.vulnerability,
        confidentiality_impact: risk.confidentiality_impact ?? '',
        integrity_impact: risk.integrity_impact ?? '',
        availability_impact: risk.availability_impact ?? '',
        likelihood: risk.likelihood ?? '',
        consequence: risk.consequence ?? '',
        existing_controls: risk.existing_controls ?? '',
        risk_owner_id: risk.risk_owner_id,
        treatment_plan: risk.treatment_plan ?? '',
        initial_risk: risk.initial_risk ?? '',
        residual_risk: risk.residual_risk ?? '',
        annex_a_references: risk.annex_a_references ?? '',
        soa_reference: risk.soa_reference ?? '',
    });
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    function submit(event: FormEvent) {
        event.preventDefault();
        setProcessing(true);
        router.put(`/iso-27001/risks/${risk.id}`, data, {
            onError: (nextErrors) => setErrors(nextErrors as Record<string, string>),
            onFinish: () => setProcessing(false),
        });
    }

    return (
        <AppLayout>
            <Head title={t('iso27001.risks.edit')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('iso27001.risks.edit_risk')}</h1>

                <form onSubmit={submit} className="mt-6 space-y-4">
                    <Form data={data} errors={errors} options={options} onChange={(field, value) => setData({ ...data, [field]: value })} />
                    <div className="flex flex-wrap gap-3">
                        <button type="submit" disabled={processing} className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            {t('ui.common.save')}
                        </button>
                        <Link href={`/iso-27001/risks/${risk.id}`} className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            {t('ui.common.cancel')}
                        </Link>
                    </div>
                </form>
            </section>
        </AppLayout>
    );
}
