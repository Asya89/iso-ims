import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';
import Form, { type HazardFormData } from '@/pages/Iso22000/Hazards/Form';

type EditProps = {
    organization: { id: number; name: string };
    hazard: HazardFormData & { id: number };
    options: {
        members: Array<{ id: number; name: string }>;
        hazard_types: string[];
        decisions: string[];
        severity_scale: Array<{ value: string; label: string }>;
        likelihood_scale: Array<{ value: string; label: string }>;
        evaluation_guidance: string | null;
    };
};

export default function Edit({ organization, hazard, options }: EditProps) {
    const { t } = useI18n();
    const [data, setData] = useState<HazardFormData>({
        process_step: hazard.process_step,
        product: hazard.product,
        hazard_type: hazard.hazard_type,
        hazard_name: hazard.hazard_name,
        source: hazard.source ?? '',
        cause: hazard.cause ?? '',
        severity: hazard.severity ?? '',
        likelihood: hazard.likelihood ?? '',
        risk_evaluation: hazard.risk_evaluation ?? '',
        evaluation_justification: hazard.evaluation_justification ?? '',
        existing_control_measures: hazard.existing_control_measures ?? '',
        additional_control_measures: hazard.additional_control_measures ?? '',
        control_decision: hazard.control_decision,
        decision_justification: hazard.decision_justification ?? '',
        responsible_user_id: hazard.responsible_user_id,
    });
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    function submit(event: FormEvent) {
        event.preventDefault();
        setProcessing(true);
        router.put(`/iso-22000/hazards/${hazard.id}`, data, {
            onError: (nextErrors) => setErrors(nextErrors as Record<string, string>),
            onFinish: () => setProcessing(false),
        });
    }

    return (
        <AppLayout>
            <Head title={t('iso22000.hazards.edit')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('iso22000.hazards.edit_analysis')}</h1>

                <form onSubmit={submit} className="mt-6 space-y-4">
                    <Form data={data} errors={errors} options={options} onChange={(field, value) => setData({ ...data, [field]: value })} />
                    <div className="flex flex-wrap gap-3">
                        <button type="submit" disabled={processing} className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            {t('ui.common.save')}
                        </button>
                        <Link href={`/iso-22000/hazards/${hazard.id}`} className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            {t('ui.common.cancel')}
                        </Link>
                    </div>
                </form>
            </section>
        </AppLayout>
    );
}
