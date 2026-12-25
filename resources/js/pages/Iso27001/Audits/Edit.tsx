import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/layouts/AppLayout';
import Form, { type AuditFormData } from '@/pages/Iso27001/Audits/Form';

type EditProps = {
    organization: { id: number; name: string };
    audit: AuditFormData & { id: number };
    options: {
        members: Array<{ id: number; name: string }>;
        programs: Array<{ id: number; year: number; title: string }>;
        statuses: string[];
    };
};

export default function Edit({ organization, audit, options }: EditProps) {
    const [data, setData] = useState<AuditFormData>({
        iso27001_audit_program_id: audit.iso27001_audit_program_id ?? '',
        title: audit.title,
        scope: audit.scope,
        criteria: audit.criteria,
        annex_a_references: audit.annex_a_references ?? '',
        soa_reference: audit.soa_reference ?? '',
        planned_start: audit.planned_start ?? '',
        planned_end: audit.planned_end ?? '',
        auditor_user_id: audit.auditor_user_id,
        responsible_user_id: audit.responsible_user_id,
        status: audit.status,
    });
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    function submit(event: FormEvent) {
        event.preventDefault();
        setProcessing(true);
        router.put(`/iso-27001/audits/${audit.id}`, data, {
            onError: (nextErrors) => setErrors(nextErrors as Record<string, string>),
            onFinish: () => setProcessing(false),
        });
    }

    return (
        <AppLayout>
            <Head title="Edit ISO/IEC 27001 audit" />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">Edit ISO/IEC 27001 audit plan</h1>

                <form onSubmit={submit} className="mt-6 space-y-4">
                    <Form
                        data={data}
                        errors={errors}
                        options={options}
                        includeStatus={false}
                        onChange={(field, value) => setData({ ...data, [field]: value })}
                    />
                    <div className="flex flex-wrap gap-3">
                        <button type="submit" disabled={processing} className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            Save changes
                        </button>
                        <Link href={`/iso-27001/audits/${audit.id}`} className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            Cancel
                        </Link>
                    </div>
                </form>
            </section>
        </AppLayout>
    );
}
