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
                    This module is active for the current organization. Standard-specific registers are not available yet.
                </p>
                <Link href="/modules" className="mt-6 inline-block text-sm text-teal-800">
                    Back to modules
                </Link>
            </section>
        </AppLayout>
    );
}
