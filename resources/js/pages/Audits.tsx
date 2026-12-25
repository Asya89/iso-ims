import { Head } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import AppLayout from '@/layouts/AppLayout';

type PageProps = {
    organization: {
        id: number;
        name: string;
    };
};

export default function Audits({ organization }: PageProps) {
    return (
        <AppLayout>
            <Head title="Audits" />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">Audits</h1>
                <div className="mt-6">
                    <EmptyState
                        title="No audits available"
                        description="Audit management has not been implemented yet. No sample records are shown."
                    />
                </div>
            </section>
        </AppLayout>
    );
}
