import { FormEvent } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type IndexProps = {
    organization: { id: number; name: string };
    documents: Array<{
        id: number;
        title: string;
        code: string;
        category: string;
        status: string;
        responsible_user: string | null;
        current_version: number | null;
    }>;
    filters: { q: string; category: string; status: string };
    options: {
        categories: Array<{ value: string; label: string }>;
        statuses: string[];
    };
    can: { create: boolean };
};

export default function Index({ organization, documents, filters, options, can }: IndexProps) {
    const { t, statusLabel } = useI18n();

    function categoryLabel(value: string, fallback?: string): string {
        const key = `iso27001.documents.categories.${value}`;
        const label = t(key);

        return label === key ? (fallback ?? value.replaceAll('_', ' ')) : label;
    }

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        router.get('/iso-27001/documents', Object.fromEntries(form.entries()), { preserveState: true });
    }

    return (
        <AppLayout>
            <Head title={t('iso27001.documents.title')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                        <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('iso27001.documents.title')}</h1>
                        <p className="mt-2 text-sm text-slate-600">{t('iso27001.documents.intro')}</p>
                    </div>
                    {can.create ? (
                        <Link href="/iso-27001/documents/create" className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            {t('iso27001.documents.new_document')}
                        </Link>
                    ) : null}
                </div>

                <form onSubmit={submit} className="mt-6 grid gap-3 md:grid-cols-4">
                    <input name="q" defaultValue={filters.q} placeholder={t('iso27001.documents.search')} className="rounded-md border border-slate-300 px-3 py-2 text-sm" />
                    <select name="category" defaultValue={filters.category} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">{t('ui.common.all_categories')}</option>
                        {options.categories.map((category) => (
                            <option key={category.value} value={category.value}>
                                {categoryLabel(category.value, category.label)}
                            </option>
                        ))}
                    </select>
                    <select name="status" defaultValue={filters.status} className="rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">{t('ui.common.all_statuses')}</option>
                        {options.statuses.map((status) => (
                            <option key={status} value={status}>
                                {statusLabel(status)}
                            </option>
                        ))}
                    </select>
                    <button type="submit" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 md:w-fit">
                        {t('ui.common.filter')}
                    </button>
                </form>

                {documents.length === 0 ? (
                    <div className="mt-6">
                        <EmptyState title={t('iso27001.documents.empty')} description={t('ui.common.create_document_notice')} />
                    </div>
                ) : (
                    <div className="mt-6 overflow-x-auto">
                        <table className="min-w-full text-left text-sm">
                            <thead className="border-b border-slate-200 text-slate-500">
                                <tr>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.code')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.title')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.status')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.version')}</th>
                                    <th className="px-3 py-2 font-medium">{t('ui.common.responsible')}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {documents.map((document) => (
                                    <tr key={document.id} className="border-b border-slate-100">
                                        <td className="px-3 py-3">
                                            <Link href={`/iso-27001/documents/${document.id}`} className="font-medium text-teal-800">
                                                {document.code}
                                            </Link>
                                        </td>
                                        <td className="px-3 py-3">{document.title}</td>
                                        <td className="px-3 py-3">{statusLabel(document.status)}</td>
                                        <td className="px-3 py-3">{document.current_version ?? '—'}</td>
                                        <td className="px-3 py-3">{document.responsible_user}</td>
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
