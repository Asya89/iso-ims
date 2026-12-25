import { FormEvent } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import AppLayout from '@/layouts/AppLayout';

type DocumentRow = {
    id: number;
    title: string;
    code: string;
    category: string;
    status: string;
    responsible_user: string | null;
    standards: string[];
    current_version: number | null;
};

type IndexProps = {
    organization: { id: number; name: string };
    documents: DocumentRow[];
    filters: {
        q: string;
        category: string;
        status: string;
        standard_id: number | string;
    };
    options: {
        categories: Array<{ value: string; label: string }>;
        statuses: Array<{ value: string; label: string }>;
        standards: Array<{ id: number; code: string; name: string }>;
    };
    can: { create: boolean };
};

export default function Index({ organization, documents, filters, options, can }: IndexProps) {
    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.get('/documents', Object.fromEntries(form.entries()), { preserveState: true });
    }

    return (
        <AppLayout>
            <Head title="Documents" />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">
                            {organization.name}
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold text-slate-900">Documents</h1>
                    </div>
                    {can.create ? (
                        <Link href="/documents/create" className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            New document
                        </Link>
                    ) : null}
                </div>

                <form onSubmit={submit} className="mt-6 grid gap-3 md:grid-cols-5">
                    <input
                        name="q"
                        defaultValue={filters.q}
                        placeholder="Search title, code or description"
                        className="rounded-md border border-slate-300 px-3 py-2 text-sm md:col-span-2"
                    />
                    <select name="category" defaultValue={filters.category} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">All categories</option>
                        {options.categories.map((category) => (
                            <option key={category.value} value={category.value}>
                                {category.label}
                            </option>
                        ))}
                    </select>
                    <select name="status" defaultValue={filters.status} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">All statuses</option>
                        {options.statuses.map((status) => (
                            <option key={status.value} value={status.value}>
                                {status.label}
                            </option>
                        ))}
                    </select>
                    <select
                        name="standard_id"
                        defaultValue={filters.standard_id}
                        className="rounded-md border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option value="">All standards</option>
                        {options.standards.map((standard) => (
                            <option key={standard.id} value={standard.id}>
                                {standard.name}
                            </option>
                        ))}
                    </select>
                    <button type="submit" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 md:col-span-5 md:w-fit">
                        Apply filters
                    </button>
                </form>

                {documents.length === 0 ? (
                    <div className="mt-6">
                        <EmptyState
                            title="No documents found"
                            description="No documents match the current organization and filters."
                        />
                    </div>
                ) : (
                    <div className="mt-6 overflow-x-auto">
                        <table className="min-w-full text-left text-sm">
                            <thead className="border-b border-slate-200 text-slate-500">
                                <tr>
                                    <th className="px-3 py-2 font-medium">Code</th>
                                    <th className="px-3 py-2 font-medium">Title</th>
                                    <th className="px-3 py-2 font-medium">Category</th>
                                    <th className="px-3 py-2 font-medium">Status</th>
                                    <th className="px-3 py-2 font-medium">Responsible</th>
                                    <th className="px-3 py-2 font-medium">Standards</th>
                                    <th className="px-3 py-2 font-medium">Version</th>
                                </tr>
                            </thead>
                            <tbody>
                                {documents.map((document) => (
                                    <tr key={document.id} className="border-b border-slate-100">
                                        <td className="px-3 py-3">
                                            <Link href={`/documents/${document.id}`} className="font-medium text-teal-800">
                                                {document.code}
                                            </Link>
                                        </td>
                                        <td className="px-3 py-3">{document.title}</td>
                                        <td className="px-3 py-3">{document.category.replaceAll('_', ' ')}</td>
                                        <td className="px-3 py-3">{document.status}</td>
                                        <td className="px-3 py-3">{document.responsible_user}</td>
                                        <td className="px-3 py-3">{document.standards.join(', ') || '—'}</td>
                                        <td className="px-3 py-3">{document.current_version ?? '—'}</td>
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
