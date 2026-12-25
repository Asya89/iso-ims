import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';

type StandardModule = {
    id: number;
    code: string;
    name: string;
    title: string;
    description: string | null;
    status: string;
    activated_at: string | null;
};

type IndexProps = {
    organization: {
        id: number;
        name: string;
    };
    standards: StandardModule[];
    can: {
        manage: boolean;
    };
};

export default function Index({ organization, standards, can }: IndexProps) {
    return (
        <AppLayout>
            <Head title="Modules" />

            <section className="rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
                <p className="text-sm font-medium tracking-wide text-teal-800 uppercase">ISO modules</p>
                <h1 className="mt-2 text-3xl font-semibold">{organization.name}</h1>
                <p className="mt-2 text-slate-600">
                    Available standards can be activated for this organization. Deactivation keeps existing organization
                    data.
                </p>

                <ul className="mt-6 space-y-4">
                    {standards.map((standard) => {
                        const active = standard.status === 'active';

                        return (
                            <li key={standard.id} className="rounded-lg border border-slate-200 px-4 py-4">
                                <div className="flex flex-wrap items-start justify-between gap-4">
                                    <div>
                                        <p className="font-medium">{standard.name}</p>
                                        <p className="text-sm text-slate-600">{standard.title}</p>
                                        {standard.description ? (
                                            <p className="mt-1 text-sm text-slate-500">{standard.description}</p>
                                        ) : null}
                                        <p className="mt-2 text-sm text-slate-500">
                                            Status: {active ? 'Active' : 'Inactive'}
                                        </p>
                                    </div>

                                    <div className="flex items-center gap-2">
                                        {active ? (
                                            <Link
                                                href={`/modules/${standard.code}`}
                                                className="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700"
                                            >
                                                Open
                                            </Link>
                                        ) : null}

                                        {can.manage ? (
                                            active ? (
                                                <button
                                                    type="button"
                                                    className="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700"
                                                    onClick={() => router.post(`/modules/${standard.code}/deactivate`)}
                                                >
                                                    Deactivate
                                                </button>
                                            ) : (
                                                <button
                                                    type="button"
                                                    className="rounded-md bg-teal-800 px-3 py-1.5 text-sm text-white"
                                                    onClick={() => router.post(`/modules/${standard.code}/activate`)}
                                                >
                                                    Activate
                                                </button>
                                            )
                                        ) : null}
                                    </div>
                                </div>
                            </li>
                        );
                    })}
                </ul>
            </section>
        </AppLayout>
    );
}
