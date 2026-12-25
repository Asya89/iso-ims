import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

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
        revision: number;
        legacy_document_id: number | null;
        current_step: { role: string; sequence: number; user: string | null } | null;
        versions: Array<{
            id: number;
            version_number: number;
            original_filename: string;
            status: string;
            locked: boolean;
            change_summary: string | null;
            uploaded_by: string | null;
            uploaded_at: string | null;
            approval_steps: Array<{
                id: number;
                role: string;
                sequence: number;
                user: string | null;
                decision: string;
                comments: string | null;
                decided_at: string | null;
            }>;
        }>;
        revisions: Array<{
            revision_number: number;
            status: string;
            change_summary: string | null;
            changed_by: string | null;
            created_at: string | null;
        }>;
    };
    can: { update: boolean; submit: boolean; decide: boolean; version: boolean; obsolete: boolean; download: boolean };
};

export default function Show({ organization, document, can }: ShowProps) {
    const { t, statusLabel } = useI18n();
    const [file, setFile] = useState<File | null>(null);
    const [comments, setComments] = useState('');

    function categoryLabel(value: string): string {
        const key = `iso27001.documents.categories.${value}`;
        const label = t(key);

        return label === key ? value.replaceAll('_', ' ') : label;
    }

    function roleLabel(role: string): string {
        if (role === 'reviewer') {
            return t('ui.common.reviewer');
        }
        if (role === 'approver') {
            return t('ui.common.approver');
        }

        return statusLabel(role);
    }

    function uploadVersion(event: FormEvent) {
        event.preventDefault();
        if (!file) {
            return;
        }
        router.post(`/iso-27001/documents/${document.id}/versions`, { file, change_summary: t('iso27001.documents.new_version') }, { forceFormData: true });
    }

    function decide(decision: 'approved' | 'rejected') {
        router.post(`/iso-27001/documents/${document.id}/decide`, { decision, comments });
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
                                {document.code} · {categoryLabel(document.category)} · {statusLabel(document.status)} · {t('ui.common.revision_number', { number: document.revision })}
                            </p>
                            <p className="mt-2 text-sm text-slate-500">{t('ui.common.internal_approval_not_signature')}</p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {can.update ? (
                                <Link href={`/iso-27001/documents/${document.id}/edit`} className="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                    {t('ui.common.edit')}
                                </Link>
                            ) : null}
                            {can.submit ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-27001/documents/${document.id}/submit`)}>
                                    {t('iso27001.documents.submit_approval')}
                                </button>
                            ) : null}
                            {can.obsolete ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-27001/documents/${document.id}/obsolete`)}>
                                    {t('iso27001.documents.mark_obsolete')}
                                </button>
                            ) : null}
                        </div>
                    </div>

                    <dl className="mt-6 grid gap-4 text-sm md:grid-cols-2">
                        <div>
                            <dt className="text-slate-500">{t('ui.common.responsible_user')}</dt>
                            <dd className="font-medium">{document.responsible_user}</dd>
                        </div>
                        <div>
                            <dt className="text-slate-500">{t('iso27001.documents.current_step')}</dt>
                            <dd className="font-medium">
                                {document.current_step
                                    ? `${document.current_step.sequence}. ${roleLabel(document.current_step.role)} · ${document.current_step.user}`
                                    : t('ui.common.none')}
                            </dd>
                        </div>
                        <div className="md:col-span-2">
                            <dt className="text-slate-500">{t('ui.common.description')}</dt>
                            <dd className="mt-1 text-slate-700">{document.description || t('iso27001.documents.no_description')}</dd>
                        </div>
                    </dl>
                </div>

                {can.decide ? (
                    <div className="border border-slate-200 bg-white px-6 py-6">
                        <h2 className="text-lg font-semibold">{t('iso27001.documents.record_decision')}</h2>
                        <textarea
                            value={comments}
                            onChange={(event) => setComments(event.target.value)}
                            placeholder={t('ui.common.comments')}
                            className="mt-3 w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                            rows={3}
                        />
                        <div className="mt-3 flex gap-3">
                            <button type="button" className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white" onClick={() => decide('approved')}>
                                {t('iso27001.documents.approve_step')}
                            </button>
                            <button type="button" className="rounded-md border border-slate-300 px-4 py-2 text-sm" onClick={() => decide('rejected')}>
                                {t('ui.common.reject')}
                            </button>
                        </div>
                    </div>
                ) : null}

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">{t('ui.common.version_history')}</h2>
                    <ul className="mt-4 space-y-4">
                        {document.versions.map((version) => (
                            <li key={version.id} className="border border-slate-200 px-4 py-3">
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <p className="font-medium">
                                            {t('ui.common.version_label', { number: version.version_number })} · {statusLabel(version.status)}
                                            {version.locked ? ` · ${t('ui.common.locked')}` : ''}
                                        </p>
                                        <p className="text-sm text-slate-600">
                                            {version.original_filename} · {version.uploaded_by} · {version.uploaded_at}
                                        </p>
                                    </div>
                                    {can.download ? (
                                        <a href={`/iso-27001/documents/${document.id}/versions/${version.id}/download`} className="text-sm text-teal-800">
                                            {t('ui.common.download')}
                                        </a>
                                    ) : null}
                                </div>
                                <ul className="mt-3 space-y-1 text-sm text-slate-600">
                                    {version.approval_steps.map((step) => (
                                        <li key={step.id}>
                                            {step.sequence}. {roleLabel(step.role)} · {step.user} · {statusLabel(step.decision)}
                                            {step.comments ? ` · ${step.comments}` : ''}
                                            {step.decided_at ? ` · ${step.decided_at}` : ''}
                                        </li>
                                    ))}
                                </ul>
                            </li>
                        ))}
                    </ul>

                    {can.version ? (
                        <form onSubmit={uploadVersion} className="mt-6 space-y-3">
                            <p className="text-sm text-slate-600">{t('ui.common.new_version_notice')}</p>
                            <input type="file" accept=".pdf,.docx,.xlsx" onChange={(event) => setFile(event.target.files?.[0] ?? null)} className="w-full rounded-md border border-slate-300 px-3 py-2 text-sm" required />
                            <button type="submit" className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                                {t('iso27001.documents.upload_version')}
                            </button>
                        </form>
                    ) : null}
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">{t('ui.common.change_history')}</h2>
                    <ul className="mt-3 space-y-2 text-sm">
                        {document.revisions.map((revision) => (
                            <li key={revision.revision_number} className="border border-slate-200 px-3 py-2">
                                {t('ui.common.revision_number', { number: revision.revision_number })} · {statusLabel(revision.status)} · {revision.change_summary} · {revision.changed_by} · {revision.created_at}
                            </li>
                        ))}
                    </ul>
                </div>
            </section>
        </AppLayout>
    );
}
