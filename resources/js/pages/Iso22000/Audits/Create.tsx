import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Form, { type AuditFormData } from '@/pages/Iso22000/Audits/Form';

type CreateProps = {
    organization: { id: number; name: string };
    options: {
        members: Array<{ id: number; name: string }>;
        programs: Array<{ id: number; year: number; title: string }>;
        statuses: string[];
    };
};

export default function Create({ organization, options }: CreateProps) {
    const [data, setData] = useState<AuditFormData>({
        iso22000_audit_program_id: options.programs[0]?.id ?? '',
        title: '',
        scope: '',
        criteria: '',
        planned_start: '',
        planned_end: '',
        auditor_user_id: options.members[0]?.id ?? 0,
        responsible_user_id: options.members[0]?.id ?? 0,
        status: 'draft',
    });
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    function submit(event: FormEvent) {
        event.preventDefault();
        setProcessing(true);
        router.post('/iso-22000/audits', data, {
            onError: (nextErrors) => setErrors(nextErrors as Record<string, string>),
            onFinish: () => setProcessing(false),
        });
    }

    return (
        <AppLayout>
            <Head title="New ISO 22000 audit" />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">New ISO 22000 audit plan</h1>
                <p className="mt-2 text-sm text-slate-600">
                    Saving the plan copies unanswered process, HACCP, PRP, CCP and OPRP checklist questions. Results stay pending.
                </p>

                <form onSubmit={submit} className="mt-6 space-y-4">
                    <Form data={data} errors={errors} options={options} onChange={(field, value) => setData({ ...data, [field]: value })} />
                    <div className="flex flex-wrap gap-3">
                        <button type="submit" disabled={processing} className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            Save audit plan
                        </button>
                        <Link href="/iso-22000/audits" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            Cancel
                        </Link>
                    </div>
                </form>
            </section>
        </AppLayout>
    );
}
