import { Head, Link, router } from '@inertiajs/react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';
import type { RegisterField } from '@/pages/Iso27001/Registers/Fields';

type ShowProps = {
    organization: { id: number; name: string };
    record: {
        id: number;
        record_date: string | null;
        status: string;
        revision: number;
        retain_until: string | null;
        schema: { fields: RegisterField[] };
        data: Record<string, unknown>;
        template: { code: string | null; name: string | null; name_hy: string | null; version: number | null };
        standard: string | null;
        responsible_user: string | null;
        creator: string | null;
        confirmation: { by: string | null; at: string | null; notice: string } | null;
        attachments: Array<{ id: number; field_key: string; original_filename: string; revision_number: number }>;
        revisions: Array<{
            revision_number: number;
            status: string;
            change_summary: string | null;
            changed_by: string | null;
            created_at: string | null;
        }>;
    };
    can: {
        update: boolean;
        submit: boolean;
        review: boolean;
        archive: boolean;
        export: boolean;
        download: boolean;
    };
};

export default function Show({ organization, record, can }: ShowProps) {
    const { t, localized, statusLabel } = useI18n();

    return (
        <AppLayout>
            <Head title={record.template.code ?? t('iso27001.registers.show')} />

            <section className="space-y-6">
                <div className="border border-slate-200 bg-white px-6 py-6">
                    <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                    <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h1 className="text-3xl font-semibold text-slate-900">{localized(record.template.name, record.template.name_hy)}</h1>
                            <p className="mt-2 text-sm text-slate-600">
                                {t('iso27001.registers.meta', {
                                    code: record.template.code ?? '',
                                    status: statusLabel(record.status),
                                    version: record.template.version ?? '',
                                    revision: record.revision,
                                })}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {can.update ? (
                                <Link href={`/iso-27001/registers/${record.id}/edit`} className="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                    {t('ui.common.edit')}
                                </Link>
                            ) : null}
                            {can.submit ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-27001/registers/${record.id}/submit`)}>
                                    {t('ui.common.submit')}
                                </button>
                            ) : null}
                            {can.review ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-27001/registers/${record.id}/review`)}>
                                    {t('iso27001.registers.mark_reviewed')}
                                </button>
                            ) : null}
                            {can.archive ? (
                                <button type="button" className="rounded-md border border-slate-300 px-3 py-1.5 text-sm" onClick={() => router.post(`/iso-27001/registers/${record.id}/archive`)}>
                                    {t('ui.common.archive')}
                                </button>
                            ) : null}
                            {can.export ? (
                                <>
                                    <a href={`/iso-27001/registers/${record.id}/export/pdf`} className="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                        {t('ui.common.pdf')}
                                    </a>
                                    <a href={`/iso-27001/registers/${record.id}/export/xlsx`} className="rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                        {t('ui.common.excel')}
                                    </a>
                                </>
                            ) : null}
                        </div>
                    </div>

                    <dl className="mt-6 grid gap-4 text-sm md:grid-cols-2">
                        <div>
                            <dt className="text-slate-500">{t('ui.common.record_date')}</dt>
                            <dd className="font-medium">{record.record_date}</dd>
                        </div>
                        <div>
                            <dt className="text-slate-500">{t('iso27001.registers.responsible')}</dt>
                            <dd className="font-medium">{record.responsible_user}</dd>
                        </div>
                        <div>
                            <dt className="text-slate-500">{t('ui.common.created_by')}</dt>
                            <dd className="font-medium">{record.creator}</dd>
                        </div>
                        <div>
                            <dt className="text-slate-500">{t('ui.common.retain_until')}</dt>
                            <dd className="font-medium">{record.retain_until ?? t('ui.common.not_set')}</dd>
                        </div>
                    </dl>

                    {record.confirmation ? (
                        <p className="mt-4 text-sm text-slate-600">
                            {t('ui.common.confirmed_by', { name: record.confirmation.by ?? '', at: record.confirmation.at ?? '' })}{' '}
                            {record.confirmation.notice}
                        </p>
                    ) : (
                        <p className="mt-4 text-sm text-slate-500">{t('ui.common.not_signature')}</p>
                    )}
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">{t('ui.common.fields')}</h2>
                    <dl className="mt-4 space-y-3 text-sm">
                        {record.schema.fields.map((field) => (
                            <div key={field.key} className="border border-slate-200 px-3 py-3">
                                <dt className="text-slate-500">{field.label || localized(field.label_en, field.label_hy)}</dt>
                                <dd className="mt-1 font-medium">{formatValue(field, record.data[field.key], t, localized)}</dd>
                            </div>
                        ))}
                    </dl>
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">{t('ui.common.attachments')}</h2>
                    {record.attachments.length === 0 ? (
                        <p className="mt-3 text-sm text-slate-500">{t('ui.common.no_attachments')}</p>
                    ) : (
                        <ul className="mt-3 space-y-2 text-sm">
                            {record.attachments.map((attachment) => (
                                <li key={attachment.id} className="flex items-center justify-between border border-slate-200 px-3 py-2">
                                    <span>
                                        {attachment.original_filename} · {t('ui.common.revision_number', { number: attachment.revision_number })}
                                    </span>
                                    {can.download ? (
                                        <a href={`/iso-27001/registers/${record.id}/attachments/${attachment.id}/download`} className="text-teal-800">
                                            {t('ui.common.download')}
                                        </a>
                                    ) : null}
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">{t('ui.common.change_history')}</h2>
                    <ul className="mt-3 space-y-2 text-sm">
                        {record.revisions.map((revision) => (
                            <li key={revision.revision_number} className="border border-slate-200 px-3 py-2">
                                {t('ui.common.revision_number', { number: revision.revision_number })} · {statusLabel(revision.status)} · {revision.change_summary} ·{' '}
                                {revision.changed_by} · {revision.created_at}
                            </li>
                        ))}
                    </ul>
                </div>
            </section>
        </AppLayout>
    );
}

function formatValue(
    field: RegisterField,
    value: unknown,
    t: (key: string, replace?: Record<string, string | number>) => string,
    localized: (english?: string | null, armenian?: string | null) => string,
): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    if (Array.isArray(value)) {
        return value
            .map((item) => optionLabel(field, String(item), localized) ?? String(item))
            .join(', ');
    }

    if (typeof value === 'object') {
        const objectValue = value as { value?: unknown; unit?: string; original_filename?: string };
        if (objectValue.original_filename) {
            return objectValue.original_filename;
        }
        if (objectValue.value !== undefined) {
            return `${objectValue.value ?? ''} ${objectValue.unit ?? ''}`.trim();
        }
    }

    const text = String(value);
    if (text === 'yes') {
        return t('ui.common.yes');
    }
    if (text === 'no') {
        return t('ui.common.no');
    }

    return optionLabel(field, text, localized) ?? text;
}

function optionLabel(
    field: RegisterField,
    value: string,
    localized: (english?: string | null, armenian?: string | null) => string,
): string | undefined {
    const option = field.options?.find((item) => item.value === value);
    if (!option) {
        return undefined;
    }

    return option.label || localized(option.label_en, option.label_hy);
}
