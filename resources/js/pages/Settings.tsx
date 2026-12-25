import { Head } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import AppLayout from '@/layouts/AppLayout';

type PageProps = {
    organization: {
        id: number;
        name: string;
    };
};

export default function Settings({ organization }: PageProps) {
    return (
        <AppLayout>
            <Head title="Settings" />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">Settings</h1>
                <div className="mt-6">
                    <EmptyState
                        title="Organization settings are not available yet"
                        description="Settings are reserved for organization owners and admins. No configuration records are shown."
                    />
                </div>
            </section>
        </AppLayout>
    );
}
