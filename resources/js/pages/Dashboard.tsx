import { Head, Link } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import AppLayout from '@/layouts/AppLayout';

type Standard = {
    id: number;
    code: string;
    name: string;
    title: string;
};

type DashboardProps = {
    organization: {
        id: number;
        name: string;
        slug: string;
    };
    role: string;
    standards: Standard[];
    stats: {
        members: number;
        activeModules: number;
    };
    can: {
        update: boolean;
        manageMembers: boolean;
        manageModules: boolean;
        audit: boolean;
        settings: boolean;
    };
};

export default function Dashboard({ organization, role, standards, stats, can }: DashboardProps) {
    return (
        <AppLayout>
            <Head title="Dashboard" />

            <div className="space-y-6">
                <section className="border border-slate-200 bg-white px-6 py-6">
                    <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">Organization</p>
                    <h1 className="mt-2 text-3xl font-semibold text-slate-900">{organization.name}</h1>
                    <p className="mt-2 text-sm text-slate-600">Signed in as {role}.</p>
                </section>

                <section className="grid gap-4 sm:grid-cols-2">
                    <article className="border border-slate-200 bg-white px-5 py-5">
                        <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">
                            Organization members
                        </p>
                        <p className="mt-3 text-3xl font-semibold text-slate-900">{stats.members}</p>
                    </article>
                    <article className="border border-slate-200 bg-white px-5 py-5">
                        <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">
                            Active ISO modules
                        </p>
                        <p className="mt-3 text-3xl font-semibold text-slate-900">{stats.activeModules}</p>
                    </article>
                </section>

                <section className="border border-slate-200 bg-white px-6 py-6">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className="text-lg font-semibold text-slate-900">Active ISO modules</h2>
                        <Link href="/modules" className="text-sm text-teal-800">
                            {can.manageModules ? 'Manage modules' : 'View modules'}
                        </Link>
                    </div>

                    {standards.length === 0 ? (
                        <div className="mt-4">
                            <EmptyState
                                title="No active ISO modules"
                                description="ISO 22000 and ISO/IEC 27001 will appear here after they are activated for this organization."
                            />
                        </div>
                    ) : (
                        <div className="mt-4 grid gap-4 md:grid-cols-2">
                            {standards.map((standard) => (
                                <article key={standard.id} className="border border-slate-200 px-5 py-5">
                                    <p className="text-[11px] font-semibold tracking-[0.18em] text-teal-800 uppercase">
                                        {standard.code.replaceAll('_', ' ')}
                                    </p>
                                    <h3 className="mt-2 text-xl font-semibold text-slate-900">{standard.name}</h3>
                                    <p className="mt-1 text-sm text-slate-600">{standard.title}</p>
                                    <Link
                                        href={`/modules/${standard.code}`}
                                        className="mt-4 inline-block text-sm font-medium text-teal-800"
                                    >
                                        Open module
                                    </Link>
                                </article>
                            ))}
                        </div>
                    )}
                </section>

                <section className="grid gap-4 lg:grid-cols-4">
                    <article className="border border-slate-200 bg-white px-5 py-5">
                        <h2 className="text-base font-semibold text-slate-900">Documents</h2>
                        <p className="mt-2 text-sm text-slate-600">Controlled documents for this organization.</p>
                        <Link href="/documents" className="mt-4 inline-block text-sm text-teal-800">
                            View documents
                        </Link>
                    </article>
                    <article className="border border-slate-200 bg-white px-5 py-5">
                        <h2 className="text-base font-semibold text-slate-900">Registers</h2>
                        <p className="mt-2 text-sm text-slate-600">Configurable ISO register records for active modules.</p>
                        <Link href="/registers" className="mt-4 inline-block text-sm text-teal-800">
                            View registers
                        </Link>
                    </article>
                    <article className="border border-slate-200 bg-white px-5 py-5">
                        <h2 className="text-base font-semibold text-slate-900">Tasks</h2>
                        <p className="mt-2 text-sm text-slate-600">Task management is not available yet.</p>
                        <Link href="/tasks" className="mt-4 inline-block text-sm text-teal-800">
                            View tasks
                        </Link>
                    </article>
                    {can.audit ? (
                        <article className="border border-slate-200 bg-white px-5 py-5">
                            <h2 className="text-base font-semibold text-slate-900">Audits</h2>
                            <p className="mt-2 text-sm text-slate-600">Audit management is not available yet.</p>
                            <Link href="/audits" className="mt-4 inline-block text-sm text-teal-800">
                                View audits
                            </Link>
                        </article>
                    ) : (
                        <article className="border border-slate-200 bg-white px-5 py-5">
                            <h2 className="text-base font-semibold text-slate-900">Audits</h2>
                            <p className="mt-2 text-sm text-slate-600">
                                Audit access is limited to owners, admins and auditors.
                            </p>
                        </article>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
