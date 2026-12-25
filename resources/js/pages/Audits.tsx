import { Head, Link } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import AppLayout from '@/layouts/AppLayout';

type PageProps = {
    organization: {
        id: number;
        name: string;
    };
    modules: Array<{
        code: string;
        name: string;
    }>;
};

export default function Audits({ organization, modules }: PageProps) {
    const iso22000 = modules.some((module) => module.code === 'ISO_22000');
    const iso27001 = modules.some((module) => module.code === 'ISO_IEC_27001');

    return (
        <AppLayout>
            <Head title="Audits" />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">Audits</h1>
                <p className="mt-2 text-sm text-slate-600">
                    Internal audits are managed independently for each active ISO module.
                </p>

                {iso22000 || iso27001 ? (
                    <div className="mt-6 grid gap-4 md:grid-cols-2">
                        {iso22000 ? (
                            <article className="border border-slate-200 px-5 py-5">
                                <h2 className="text-lg font-semibold text-slate-900">ISO 22000 internal audits</h2>
                                <p className="mt-2 text-sm text-slate-600">
                                    Annual program, process checklists, HACCP, PRP, CCP and OPRP questions, findings and follow-up.
                                </p>
                                <Link href="/iso-22000/audits" className="mt-4 inline-block text-sm font-medium text-teal-800">
                                    Open ISO 22000 audits
                                </Link>
                            </article>
                        ) : null}
                        {iso27001 ? (
                            <article className="border border-slate-200 px-5 py-5">
                                <h2 className="text-lg font-semibold text-slate-900">ISO/IEC 27001 internal audits</h2>
                                <p className="mt-2 text-sm text-slate-600">
                                    Audit program, Annex A and Statement of Applicability references, findings and follow-up.
                                </p>
                                <Link href="/iso-27001/audits" className="mt-4 inline-block text-sm font-medium text-teal-800">
                                    Open ISO/IEC 27001 audits
                                </Link>
                            </article>
                        ) : null}
                    </div>
                ) : (
                    <div className="mt-6">
                        <EmptyState
                            title="No active ISO audit modules"
                            description="Activate ISO 22000 or ISO/IEC 27001 to open its independent internal audit module."
                        />
                    </div>
                )}
            </section>
        </AppLayout>
    );
}
