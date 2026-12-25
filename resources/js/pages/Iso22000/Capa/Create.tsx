import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';
import Form, { type CapaFormData } from '@/pages/Iso22000/Capa/Form';

type CreateProps = {
    organization: { id: number; name: string };
    options: {
        members: Array<{ id: number; name: string }>;
        sources: string[];
        findings: Array<{ id: number; label: string }>;
        hazards: Array<{ id: number; label: string }>;
    };
    prefill: {
        source: string;
        iso22000_audit_finding_id: number;
        description: string;
        evidence: string | null;
    } | null;
};

export default function Create({ organization, options, prefill }: CreateProps) {
    const { t } = useI18n();
    const [data, setData] = useState<CapaFormData>({
        source: prefill?.source ?? options.sources[0] ?? 'other',
        iso22000_audit_finding_id: prefill?.iso22000_audit_finding_id ?? '',
        iso22000_hazard_id: '',
        description: prefill?.description ?? '',
        evidence: prefill?.evidence ?? '',
        immediate_correction: '',
        containment: '',
        root_cause: '',
        corrective_action_plan: '',
        responsible_user_id: options.members[0]?.id ?? 0,
        deadline: '',
        implementation_evidence: '',
    });
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    function submit(status: 'draft' | 'open') {
        setProcessing(true);
        router.post(
            '/iso-22000/capa',
            { ...data, status },
            {
                onError: (nextErrors) => setErrors(nextErrors as Record<string, string>),
                onFinish: () => setProcessing(false),
            },
        );
    }

    return (
        <AppLayout>
            <Head title={t('iso22000.capa.register')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('iso22000.capa.new')}</h1>

                <form
                    onSubmit={(event: FormEvent) => {
                        event.preventDefault();
                        submit('draft');
                    }}
                    className="mt-6 space-y-4"
                >
                    <Form data={data} errors={errors} options={options} onChange={(field, value) => setData({ ...data, [field]: value })} />
                    <div className="flex flex-wrap gap-3">
                        <button type="submit" disabled={processing} className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            {t('ui.common.save_draft')}
                        </button>
                        <button type="button" disabled={processing} onClick={() => submit('open')} className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            {t('iso22000.capa.register_verb')}
                        </button>
                        <Link href="/iso-22000/capa" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            {t('ui.common.cancel')}
                        </Link>
                    </div>
                </form>
            </section>
        </AppLayout>
    );
}
