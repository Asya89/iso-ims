import { Head, Link } from '@inertiajs/react';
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
    can: {
        update: boolean;
        manageMembers: boolean;
        manageModules: boolean;
        audit: boolean;
    };
};

export default function Dashboard({ organization, role, standards, can }: DashboardProps) {
    return (
        <AppLayout>
            <Head title={organization.name} />

            <section className="rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
                <p className="text-sm font-medium tracking-wide text-teal-800 uppercase">Organization</p>
                <h1 className="mt-2 text-3xl font-semibold">{organization.name}</h1>
                <p className="mt-2 text-slate-600">Your role is {role}.</p>

                <dl className="mt-6 grid gap-3 text-sm sm:grid-cols-3">
                    <div className="rounded-lg bg-slate-50 px-4 py-3">
                        <dt className="text-slate-500">Update organization</dt>
                        <dd className="font-medium">{can.update ? 'Allowed' : 'Not allowed'}</dd>
                    </div>
                    <div className="rounded-lg bg-slate-50 px-4 py-3">
                        <dt className="text-slate-500">Manage members</dt>
                        <dd className="font-medium">{can.manageMembers ? 'Allowed' : 'Not allowed'}</dd>
                    </div>
                    <div className="rounded-lg bg-slate-50 px-4 py-3">
                        <dt className="text-slate-500">Audit</dt>
                        <dd className="font-medium">{can.audit ? 'Allowed' : 'Not allowed'}</dd>
                    </div>
                </dl>

                <div className="mt-8 flex items-center justify-between gap-3">
                    <h2 className="text-lg font-semibold">Active standards</h2>
                    <Link href="/modules" className="text-sm text-teal-800">
                        {can.manageModules ? 'Manage modules' : 'View modules'}
                    </Link>
                </div>
                {standards.length === 0 ? (
                    <p className="mt-2 text-sm text-slate-500">No standards are active for this organization.</p>
                ) : (
                    <ul className="mt-3 space-y-2">
                        {standards.map((standard) => (
                            <li key={standard.id} className="rounded-lg border border-slate-200 px-4 py-3">
                                <Link href={`/modules/${standard.code}`} className="font-medium text-teal-800">
                                    {standard.name}
                                </Link>
                                <p className="text-sm text-slate-600">{standard.title}</p>
                            </li>
                        ))}
                    </ul>
                )}
            </section>
        </AppLayout>
    );
}
