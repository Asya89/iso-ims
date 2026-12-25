import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';

type TemplateRow = {
    id: number;
    code: string;
    name: string;
    name_hy: string;
    description: string | null;
    standard: string | null;
    current_version: number;
    enabled: boolean;
    retention_days: number | null;
    is_mandatory: boolean;
};

type TemplatesProps = {
    organization: { id: number; name: string };
    templates: TemplateRow[];
    can: { create: boolean; configure: boolean };
};

export default function Templates({ organization, templates, can }: TemplatesProps) {
    return (
        <AppLayout>
            <Head title="ISO/IEC 27001 register templates" />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">ISO/IEC 27001 register templates</h1>
                <p className="mt-2 text-sm text-slate-600">
                    Templates are configurable starting points. They are not claimed as mandatory for every organization.
                </p>

                <div className="mt-6 space-y-3">
                    {templates.map((template) => (
                        <article key={template.id} className="border border-slate-200 px-4 py-4">
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p className="text-xs tracking-wide text-teal-800 uppercase">
                                        ISO/IEC 27001 · {template.code} · v{template.current_version}
                                    </p>
                                    <h2 className="mt-1 text-lg font-semibold text-slate-900">{template.name_hy}</h2>
                                    <p className="text-sm text-slate-600">{template.name}</p>
                                    <p className="mt-2 text-sm text-slate-500">{template.description}</p>
                                </div>
                                <div className="text-sm text-slate-600">
                                    <p>{template.enabled ? 'Enabled' : 'Disabled'}</p>
                                    <p>Retention: {template.retention_days ? `${template.retention_days} days` : 'Not set'}</p>
                                </div>
                            </div>
                            <div className="mt-4 flex flex-wrap gap-3">
                                <Link href={`/iso-27001/registers/templates/${template.id}`} className="text-sm text-teal-800">
                                    {can.configure ? 'Configure' : 'View template'}
                                </Link>
                                {can.create && template.enabled ? (
                                    <Link href={`/iso-27001/registers/create?template_id=${template.id}`} className="text-sm text-teal-800">
                                        New record
                                    </Link>
                                ) : null}
                            </div>
                        </article>
                    ))}
                </div>
            </section>
        </AppLayout>
    );
}
