import { FormEvent } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import AppLayout from '@/layouts/AppLayout';

type RecordRow = {
    id: number;
    record_date: string | null;
    status: string;
    template: string | null;
    template_code: string | null;
    standard: string | null;
    responsible_user: string | null;
    revision: number;
};

type IndexProps = {
    organization: { id: number; name: string };
    records: RecordRow[];
    filters: {
        date_from: string;
        date_to: string;
        template_id: number | string;
        standard_id: number | string;
        status: string;
        responsible_user_id: number | string;
    };
    options: {
        templates: Array<{ id: number; code: string; name_hy: string }>;
        standards: Array<{ id: number; name: string }>;
        statuses: string[];
        members: Array<{ id: number; name: string }>;
    };
    can: { create: boolean; configure: boolean; export: boolean };
};

export default function Index({ organization, records, filters, options, can }: IndexProps) {
    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.get('/registers', Object.fromEntries(form.entries()), { preserveState: true });
    }

    return (
        <AppLayout>
            <Head title="Registers" />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                        <h1 className="mt-2 text-3xl font-semibold text-slate-900">Registers</h1>
                        <p className="mt-2 text-sm text-slate-600">Configurable ISO register records for active modules.</p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Link href="/registers/templates" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            Templates
                        </Link>
                        {can.export ? (
                            <a href="/registers/export" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                                Export Excel
                            </a>
                        ) : null}
                    </div>
                </div>

                <form onSubmit={submit} className="mt-6 grid gap-3 md:grid-cols-3">
                    <input type="date" name="date_from" defaultValue={filters.date_from} className="rounded-md border border-slate-300 px-3 py-2 text-sm" />
                    <input type="date" name="date_to" defaultValue={filters.date_to} className="rounded-md border border-slate-300 px-3 py-2 text-sm" />
                    <select name="template_id" defaultValue={filters.template_id} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">All templates</option>
                        {options.templates.map((template) => (
                            <option key={template.id} value={template.id}>
                                {template.code} · {template.name_hy}
                            </option>
                        ))}
                    </select>
                    <select name="standard_id" defaultValue={filters.standard_id} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">All standards</option>
                        {options.standards.map((standard) => (
                            <option key={standard.id} value={standard.id}>
                                {standard.name}
                            </option>
                        ))}
                    </select>
                    <select name="status" defaultValue={filters.status} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">All statuses</option>
                        {options.statuses.map((status) => (
                            <option key={status} value={status}>
                                {status}
                            </option>
                        ))}
                    </select>
                    <select
                        name="responsible_user_id"
                        defaultValue={filters.responsible_user_id}
                        className="rounded-md border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option value="">All responsible users</option>
                        {options.members.map((member) => (
                            <option key={member.id} value={member.id}>
                                {member.name}
                            </option>
                        ))}
                    </select>
                    <button type="submit" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 md:w-fit">
                        Apply filters
                    </button>
                </form>

                {records.length === 0 ? (
                    <div className="mt-6">
                        <EmptyState title="No register records" description="Create a record from an available template. No sample records are preloaded." />
                    </div>
                ) : (
                    <div className="mt-6 overflow-x-auto">
                        <table className="min-w-full text-left text-sm">
                            <thead className="border-b border-slate-200 text-slate-500">
                                <tr>
                                    <th className="px-3 py-2 font-medium">Date</th>
                                    <th className="px-3 py-2 font-medium">Template</th>
                                    <th className="px-3 py-2 font-medium">Standard</th>
                                    <th className="px-3 py-2 font-medium">Status</th>
                                    <th className="px-3 py-2 font-medium">Responsible</th>
                                    <th className="px-3 py-2 font-medium">Revision</th>
                                </tr>
                            </thead>
                            <tbody>
                                {records.map((record) => (
                                    <tr key={record.id} className="border-b border-slate-100">
                                        <td className="px-3 py-3">
                                            <Link href={`/registers/${record.id}`} className="font-medium text-teal-800">
                                                {record.record_date}
                                            </Link>
                                        </td>
                                        <td className="px-3 py-3">
                                            {record.template_code} · {record.template}
                                        </td>
                                        <td className="px-3 py-3">{record.standard}</td>
                                        <td className="px-3 py-3">{record.status}</td>
                                        <td className="px-3 py-3">{record.responsible_user}</td>
                                        <td className="px-3 py-3">{record.revision}</td>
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
