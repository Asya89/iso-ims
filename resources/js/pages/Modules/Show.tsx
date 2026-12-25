import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';

type ShowProps = {
    organization: {
        id: number;
        name: string;
    };
    standard: {
        id: number;
        code: string;
        name: string;
        title: string;
        description: string | null;
    };
};

export default function Show({ organization, standard }: ShowProps) {
    return (
        <AppLayout>
            <Head title={standard.name} />

            <section className="rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
                <p className="text-sm font-medium tracking-wide text-teal-800 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold">{standard.name}</h1>
                <p className="mt-2 text-slate-600">{standard.title}</p>
                {standard.description ? <p className="mt-4 text-sm text-slate-600">{standard.description}</p> : null}
                <p className="mt-6 text-sm text-slate-500">
                    This module is active for the current organization. Register templates for this standard are available when the module is active.
                </p>
                <div className="mt-6 flex flex-wrap gap-4">
                    {standard.code === 'ISO_22000' ? (
                        <>
                            <Link href="/iso-22000/registers/templates" className="text-sm text-teal-800">
                                ISO 22000 register templates
                            </Link>
                            <Link href="/iso-22000/hazards" className="text-sm text-teal-800">
                                ISO 22000 hazard analysis
                            </Link>
                            <Link href="/iso-22000/audits" className="text-sm text-teal-800">
                                ISO 22000 internal audits
                            </Link>
                            <Link href="/iso-22000/capa" className="text-sm text-teal-800">
                                ISO 22000 CAPA
                            </Link>
                        </>
                    ) : null}
                    {standard.code === 'ISO_IEC_27001' ? (
                        <>
                            <Link href="/iso-27001/registers/templates" className="text-sm text-teal-800">
                                ISO/IEC 27001 register templates
                            </Link>
                            <Link href="/iso-27001/risks" className="text-sm text-teal-800">
                                ISO/IEC 27001 risk management
                            </Link>
                            <Link href="/iso-27001/audits" className="text-sm text-teal-800">
                                ISO/IEC 27001 internal audits
                            </Link>
                            <Link href="/iso-27001/capa" className="text-sm text-teal-800">
                                ISO/IEC 27001 CAPA
                            </Link>
                        </>
                    ) : null}
                    <Link href="/modules" className="text-sm text-teal-800">
                        Back to modules
                    </Link>
                </div>
            </section>
        </AppLayout>
    );
}
