import { Head, Link } from '@inertiajs/react';
import { useI18n } from '@/i18n';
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
        download: boolean;
    };
};

export default function Show({ organization, document, can }: ShowProps) {
    const { t, statusLabel } = useI18n();
    const categoryKey = `ui.documents_hub.categories.${document.category}`;
    const categoryLabel = t(categoryKey) === categoryKey ? document.category.replaceAll('_', ' ') : t(categoryKey);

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
                                {document.code} · {categoryLabel} · {statusLabel(document.status)}
                            </p>
                            <p className="mt-2 text-sm text-slate-600">
                                {t('ui.documents_hub.legacy_show')}
                            </p>
                        </div>
                        <Link href="/documents" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700">
                            {t('ui.documents_hub.back')}
                        </Link>
                    </div>

                    <dl className="mt-6 grid gap-4 text-sm md:grid-cols-2">
                        <div>
                            <dt className="text-slate-500">{t('ui.common.responsible_user')}</dt>
                            <dd className="font-medium">{document.responsible_user}</dd>
                        </div>
                        <div>
                            <dt className="text-slate-500">{t('ui.common.linked_standards')}</dt>
                            <dd className="font-medium">
                                {document.standards.map((standard) => standard.name).join(', ') || t('ui.common.none')}
                            </dd>
                        </div>
                        <div className="md:col-span-2">
                            <dt className="text-slate-500">{t('ui.common.description')}</dt>
                            <dd className="mt-1 text-slate-700">{document.description || t('ui.common.no_description')}</dd>
                        </div>
                    </dl>
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold text-slate-900">{t('ui.common.version_history')}</h2>
                    <ul className="mt-4 space-y-3">
                        {document.versions.map((version) => (
                            <li key={version.id} className="flex flex-wrap items-center justify-between gap-3 border border-slate-200 px-4 py-3">
                                <div>
                                    <p className="font-medium">{t('ui.common.version_label', { number: version.version_number })}</p>
                                    <p className="text-sm text-slate-600">
                                        {version.original_filename} · {version.uploaded_by} · {version.uploaded_at}
                                    </p>
                                </div>
                                {can.download ? (
                                    <a
                                        href={`/documents/${document.id}/versions/${version.id}/download`}
                                        className="text-sm text-teal-800"
                                    >
                                        {t('ui.common.download')}
                                    </a>
                                ) : null}
                            </li>
                        ))}
                    </ul>
                </div>
            </section>
        </AppLayout>
    );
}
