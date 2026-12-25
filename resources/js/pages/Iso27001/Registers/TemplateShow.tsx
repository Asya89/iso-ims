import { FormEvent } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';
import type { RegisterField } from '@/pages/Iso27001/Registers/Fields';

type TemplateShowProps = {
    organization: { id: number; name: string };
    template: {
        id: number;
        code: string;
        name: string;
        name_hy: string;
        description: string | null;
        description_hy: string | null;
        current_version: number;
        schema: { fields: RegisterField[] };
        standard: { name: string } | null;
    };
    config: {
        enabled: boolean;
        retention_days: number | null;
        field_overrides: Record<string, { required?: boolean; unit?: string | null; order?: number | null }>;
    };
    can: { create: boolean; configure: boolean };
};

export default function TemplateShow({ organization, template, config, can }: TemplateShowProps) {
    const { t, localized } = useI18n();
    const form = useForm({
        enabled: config.enabled,
        retention_days: config.retention_days ?? '',
        field_overrides: Object.fromEntries(
            template.schema.fields.map((field) => [
                field.key,
                {
                    required: config.field_overrides[field.key]?.required ?? field.required,
                    unit: config.field_overrides[field.key]?.unit ?? field.unit ?? '',
                    order: config.field_overrides[field.key]?.order ?? field.order,
                },
            ]),
        ) as Record<string, { required: boolean; unit: string; order: number }>,
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.put(`/iso-27001/registers/templates/${template.id}`);
    }

    function fieldTypeLabel(type: string): string {
        const key = `iso27001.registers.types.${type}`;
        const label = t(key);

        return label === key ? type : label;
    }

    return (
        <AppLayout>
            <Head title={template.code} />

            <section className="space-y-6">
                <div className="border border-slate-200 bg-white px-6 py-6">
                    <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                    <h1 className="mt-2 text-3xl font-semibold text-slate-900">{localized(template.name, template.name_hy)}</h1>
                    <p className="mt-1 text-sm text-slate-600">
                        {template.code} · {localized(template.name, template.name_hy)} · {t('ui.common.version_label', { number: template.current_version })}
                    </p>
                    <p className="mt-3 text-sm text-slate-600">{localized(template.description, template.description_hy)}</p>
                    <p className="mt-2 text-sm text-slate-500">{t('ui.common.template_configurable')}</p>
                    {can.create ? (
                        <Link href={`/iso-27001/registers/create?template_id=${template.id}`} className="mt-4 inline-block text-sm text-teal-800">
                            {t('ui.common.new_record')}
                        </Link>
                    ) : null}
                </div>

                <div className="border border-slate-200 bg-white px-6 py-6">
                    <h2 className="text-lg font-semibold">{t('ui.common.fields')}</h2>
                    <ul className="mt-4 space-y-2 text-sm">
                        {template.schema.fields.map((field) => (
                            <li key={field.key} className="border border-slate-200 px-3 py-2">
                                {field.order}. {field.label || localized(field.label_en, field.label_hy)} · {fieldTypeLabel(field.type)}
                                {field.required ? ` · ${t('ui.common.required_mark')}` : ''}
                                {field.unit ? ` · ${field.unit}` : ''}
                            </li>
                        ))}
                    </ul>
                </div>

                {can.configure ? (
                    <form onSubmit={submit} className="border border-slate-200 bg-white px-6 py-6">
                        <h2 className="text-lg font-semibold">{t('ui.common.organization_configuration')}</h2>
                        <label className="mt-4 flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={form.data.enabled}
                                onChange={(event) => form.setData('enabled', event.target.checked)}
                            />
                            {t('ui.common.enabled')}
                        </label>
                        <label className="mt-4 block text-sm">
                            <span className="text-slate-700">{t('ui.common.retention_days')}</span>
                            <input
                                type="number"
                                min={1}
                                value={form.data.retention_days}
                                onChange={(event) => form.setData('retention_days', event.target.value)}
                                className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 md:w-64"
                            />
                        </label>
                        <div className="mt-4 space-y-3">
                            {template.schema.fields.map((field) => (
                                <div key={field.key} className="grid gap-2 border border-slate-200 px-3 py-3 md:grid-cols-3">
                                    <p className="text-sm font-medium">{field.label || localized(field.label_en, field.label_hy)}</p>
                                    <label className="flex items-center gap-2 text-sm">
                                        <input
                                            type="checkbox"
                                            checked={form.data.field_overrides[field.key]?.required ?? false}
                                            onChange={(event) =>
                                                form.setData('field_overrides', {
                                                    ...form.data.field_overrides,
                                                    [field.key]: {
                                                        ...form.data.field_overrides[field.key],
                                                        required: event.target.checked,
                                                    },
                                                })
                                            }
                                        />
                                        {t('ui.common.required')}
                                    </label>
                                    <input
                                        value={form.data.field_overrides[field.key]?.unit ?? ''}
                                        onChange={(event) =>
                                            form.setData('field_overrides', {
                                                ...form.data.field_overrides,
                                                [field.key]: {
                                                    ...form.data.field_overrides[field.key],
                                                    unit: event.target.value,
                                                },
                                            })
                                        }
                                        placeholder={t('ui.common.unit')}
                                        className="rounded-md border border-slate-300 px-3 py-2 text-sm"
                                    />
                                </div>
                            ))}
                        </div>
                        <button type="submit" className="mt-4 rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            {t('ui.common.save_configuration')}
                        </button>
                    </form>
                ) : null}
            </section>
        </AppLayout>
    );
}
