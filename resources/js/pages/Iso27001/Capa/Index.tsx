import { FormEvent } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import AppLayout from '@/layouts/AppLayout';

type IndexProps = {
    organization: { id: number; name: string };
    capas: Array<{
        id: number;
        source: string;
        description: string;
        status: string;
        deadline: string | null;
        overdue: boolean;
        responsible_user: string | null;
    }>;
    filters: { status: string; source: string; overdue: boolean };
    options: { statuses: string[]; sources: string[] };
    can: { create: boolean };
};

export default function Index({ organization, capas, filters, options, can }: IndexProps) {
    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.get('/iso-27001/capa', Object.fromEntries(form.entries()), { preserveState: true });
    }

    return (
        <AppLayout>
            <Head title="ISO/IEC 27001 CAPA" />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                        <h1 className="mt-2 text-3xl font-semibold text-slate-900">ISO/IEC 27001 CAPA</h1>
                        <p className="mt-2 text-sm text-slate-600">
                            Nonconformities from audits, security incidents, control failures or other sources.
                        </p>
                    </div>
                    {can.create ? (
                        <Link href="/iso-27001/capa/create" className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            Register nonconformity
                        </Link>
                    ) : null}
                </div>

                <form onSubmit={submit} className="mt-6 grid gap-3 md:grid-cols-4">
                    <select name="status" defaultValue={filters.status} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">All statuses</option>
                        {options.statuses.map((status) => (
                            <option key={status} value={status}>
                                {status.replaceAll('_', ' ')}
                            </option>
                        ))}
                    </select>
                    <select name="source" defaultValue={filters.source} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">All sources</option>
                        {options.sources.map((source) => (
                            <option key={source} value={source}>
                                {source.replaceAll('_', ' ')}
                            </option>
                        ))}
                    </select>
                    <label className="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="overdue" value="1" defaultChecked={filters.overdue} />
                        Overdue only
                    </label>
                    <button type="submit" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 md:w-fit">
                        Apply filters
                    </button>
                </form>

                {capas.length === 0 ? (
                    <div className="mt-6">
                        <EmptyState title="No CAPA records" description="Register a nonconformity. No sample or completed cases are preloaded." />
                    </div>
                ) : (
                    <div className="mt-6 overflow-x-auto">
                        <table className="min-w-full text-left text-sm">
                            <thead className="border-b border-slate-200 text-slate-500">
                                <tr>
                                    <th className="px-3 py-2 font-medium">Description</th>
                                    <th className="px-3 py-2 font-medium">Source</th>
                                    <th className="px-3 py-2 font-medium">Status</th>
                                    <th className="px-3 py-2 font-medium">Deadline</th>
                                    <th className="px-3 py-2 font-medium">Responsible</th>
                                </tr>
                            </thead>
                            <tbody>
                                {capas.map((capa) => (
                                    <tr key={capa.id} className="border-b border-slate-100">
                                        <td className="px-3 py-3">
                                            <Link href={`/iso-27001/capa/${capa.id}`} className="font-medium text-teal-800">
                                                {capa.description}
                                            </Link>
                                        </td>
                                        <td className="px-3 py-3">{capa.source.replaceAll('_', ' ')}</td>
                                        <td className="px-3 py-3">{capa.status.replaceAll('_', ' ')}</td>
                                        <td className="px-3 py-3">
                                            {capa.deadline ?? '—'}
                                            {capa.overdue ? ' · overdue' : ''}
                                        </td>
                                        <td className="px-3 py-3">{capa.responsible_user}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>
        </AppLayout>
    );
}
