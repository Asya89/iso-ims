import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';
import Form, { type CapaFormData } from '@/pages/Iso22000/Capa/Form';

type EditProps = {
    organization: { id: number; name: string };
    capa: CapaFormData & { id: number; status: string };
    options: {
        members: Array<{ id: number; name: string }>;
        sources: string[];
        findings: Array<{ id: number; label: string }>;
        hazards: Array<{ id: number; label: string }>;
    };
};

export default function Edit({ organization, capa, options }: EditProps) {
    const { t } = useI18n();
    const [data, setData] = useState<CapaFormData>({
        source: capa.source,
        iso22000_audit_finding_id: capa.iso22000_audit_finding_id ?? '',
        iso22000_hazard_id: capa.iso22000_hazard_id ?? '',
        description: capa.description,
        evidence: capa.evidence ?? '',
        immediate_correction: capa.immediate_correction ?? '',
        containment: capa.containment ?? '',
        root_cause: capa.root_cause ?? '',
        corrective_action_plan: capa.corrective_action_plan ?? '',
        responsible_user_id: capa.responsible_user_id,
        deadline: capa.deadline ?? '',
        implementation_evidence: capa.implementation_evidence ?? '',
    });
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    function submit(event: FormEvent) {
        event.preventDefault();
        setProcessing(true);
        router.put(`/iso-22000/capa/${capa.id}`, data, {
            onError: (nextErrors) => setErrors(nextErrors as Record<string, string>),
            onFinish: () => setProcessing(false),
        });
    }

    return (
        <AppLayout>
            <Head title={t('iso22000.capa.edit')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('iso22000.capa.edit')}</h1>

                <form onSubmit={submit} className="mt-6 space-y-4">
                    <Form data={data} errors={errors} options={options} onChange={(field, value) => setData({ ...data, [field]: value })} />
                    <div className="flex flex-wrap gap-3">
                        <button type="submit" disabled={processing} className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            {t('ui.common.save_changes')}
                        </button>
                        <Link href={`/iso-22000/capa/${capa.id}`} className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            {t('ui.common.cancel')}
                        </Link>
                    </div>
                </form>
            </section>
        </AppLayout>
    );
}
