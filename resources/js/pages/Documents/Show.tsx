import { FormEvent } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';

type Version = {
    id: number;
    version_number: number;
    original_filename: string;
    file_size: number;
    uploaded_by: string | null;
    uploaded_at: string | null;
};

type ShowProps = {
    organization: { id: number; name: string };
    document: {
        id: number;
        title: string;
        code: string;
        description: string | null;
        category: string;
        status: string;
        responsible_user: string | null;
        standards: Array<{ id: number; code: string; name: string }>;
        versions: Version[];
    };
    can: {
        update: boolean;
        archive: boolean;
        download: boolean;
    };
};

export default function Show({ organization, document, can }: ShowProps) {
    const form = useForm({ file: null as File | null });

    function uploadVersion(event: FormEvent) {
        event.preventDefault();
        form.post(`/documents/${document.id}/versions`, { forceFormData: true });
    }

    return (
        <AppLayout>
            <Head title={document.code} />

            <section className="space-y-6">
                <div className="border border-slate-200 bg-white px-6 py-6">
                    <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                    <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h1 className="text-3xl font-semibold text-slate-900">{document.title}</h1>
                            <p className="mt-2 text-sm text-slate-600">
                                {document.code} · {document.category.replaceAll('_', ' ')} · {document.status}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {can.update ? (
                                <Link
                                    href={`/documents/${document.id}/edit`}
                                    className="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700"
                                >
                                    Edit
                                </Link>
                            ) : null}
                            {can.archive ? (
                                <button
                                    type="button"
                                    className="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700"
                                    onClick={() => router.post(`/documents/${document.id}/archive`)}
                                >
                                    Archive
                                </button>
                            ) : null}
                        </div>
                    </div>

                    <dl className="mt-6 grid gap-4 text-sm md:grid-cols-2">
                        <div>
                            <dt className="text-slate-500">Responsible user</dt>
                            <dd className="font-medium">{document.responsible_user}</dd>
                        </div>
                        <div>
                            <dt className="text-slate-500">Linked standards</dt>
                            <dd className="font-medium">
                                {document.standards.map((standard) => standard.name).join(', ') || 'None'}
                            </dd>
                        </div>
                        <div className="md:col-span-2">
                            <dt className="text-slate-500">Description</dt>
                            <dd className="mt-1 text-slate-700">{document.description || 'No description provided.'}</dd>
                        </div>
                    </dl>
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold text-slate-900">Version history</h2>
                    <ul className="mt-4 space-y-3">
                        {document.versions.map((version) => (
                            <li key={version.id} className="flex flex-wrap items-center justify-between gap-3 border border-slate-200 px-4 py-3">
                                <div>
                                    <p className="font-medium">Version {version.version_number}</p>
                                    <p className="text-sm text-slate-600">
                                        {version.original_filename} · {version.uploaded_by} · {version.uploaded_at}
                                    </p>
                                </div>
                                {can.download ? (
                                    <a
                                        href={`/documents/${document.id}/versions/${version.id}/download`}
                                        className="text-sm text-teal-800"
                                    >
                                        Download
                                    </a>
                                ) : null}
                            </li>
                        ))}
                    </ul>

                    {can.update ? (
                        <form onSubmit={uploadVersion} className="mt-6 space-y-3">
                            <label className="block text-sm">
                                <span className="text-slate-700">Upload a new version</span>
                                <input
                                    type="file"
                                    accept=".pdf,.docx,.xlsx"
                                    onChange={(event) => form.setData('file', event.target.files?.[0] ?? null)}
                                    className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                                    required
                                />
                                {form.errors.file ? <span className="mt-1 block text-red-700">{form.errors.file}</span> : null}
                            </label>
                            <button
                                type="submit"
                                disabled={form.processing}
                                className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white disabled:opacity-60"
                            >
                                Upload version
                            </button>
                        </form>
                    ) : null}
                </div>
            </section>
        </AppLayout>
    );
}
