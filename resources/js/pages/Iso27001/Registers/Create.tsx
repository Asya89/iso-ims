import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';
import Fields, { type RegisterField, type RegisterFieldValue } from '@/pages/Iso27001/Registers/Fields';

type CreateProps = {
    organization: { id: number; name: string };
    template: {
        id: number;
        code: string;
        name: string;
        name_hy: string;
        schema: { fields: RegisterField[] };
    };
    options: {
        members: Array<{ id: number; name: string }>;
        max_file_kb: number;
        allowed_extensions: string[];
    };
};

export default function Create({ organization, template, options }: CreateProps) {
    const { t, localized } = useI18n();
    const [recordDate, setRecordDate] = useState('');
    const [responsibleUserId, setResponsibleUserId] = useState(options.members[0]?.id ?? 0);
    const [fields, setFields] = useState<Record<string, RegisterFieldValue>>({});
    const [files, setFiles] = useState<Record<string, File | null>>({});
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    function submit(status: 'draft' | 'submitted') {
        setProcessing(true);
        router.post(
            '/iso-27001/registers',
            {
                iso27001_register_template_id: template.id,
                record_date: recordDate,
                responsible_user_id: responsibleUserId,
                status,
                fields,
                files,
            },
            {
                forceFormData: true,
                onError: (nextErrors) => setErrors(nextErrors as Record<string, string>),
                onFinish: () => setProcessing(false),
            },
        );
    }

    return (
        <AppLayout>
            <Head title={t('iso27001.registers.new_title', { code: template.code })} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">{localized(template.name, template.name_hy)}</h1>
                <p className="mt-1 text-sm text-slate-600">{template.code}</p>

                <form
                    onSubmit={(event: FormEvent) => {
                        event.preventDefault();
                        submit('draft');
                    }}
                    className="mt-6 space-y-4"
                >
                    <div className="grid gap-4 md:grid-cols-2">
                        <label className="block text-sm">
                            <span className="text-slate-700">{t('ui.common.record_date')} *</span>
                            <input
                                type="date"
                                value={recordDate}
                                onChange={(event) => setRecordDate(event.target.value)}
                                className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                                required
                            />
                            {errors.record_date ? <span className="mt-1 block text-red-700">{errors.record_date}</span> : null}
                        </label>
                        <label className="block text-sm">
                            <span className="text-slate-700">{t('iso27001.registers.responsible')} *</span>
                            <select
                                value={responsibleUserId}
                                onChange={(event) => setResponsibleUserId(Number(event.target.value))}
                                className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                            >
                                {options.members.map((member) => (
                                    <option key={member.id} value={member.id}>
                                        {member.name}
                                    </option>
                                ))}
                            </select>
                        </label>
                    </div>

                    <Fields
                        fields={template.schema.fields}
                        values={fields}
                        errors={errors}
                        allowedExtensions={options.allowed_extensions}
                        maxFileKb={options.max_file_kb}
                        onChange={(key, value) => setFields({ ...fields, [key]: value })}
                        onFile={(key, file) => setFiles({ ...files, [key]: file })}
                    />

                    <p className="text-xs text-slate-500">{t('ui.common.not_signature')}</p>

                    <div className="flex flex-wrap gap-3">
                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700"
                        >
                            {t('ui.common.save_draft')}
                        </button>
                        <button
                            type="button"
                            disabled={processing}
                            onClick={() => submit('submitted')}
                            className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white"
                        >
                            {t('ui.common.submit')}
                        </button>
                        <Link href="/iso-27001/registers/templates" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            {t('ui.common.cancel')}
                        </Link>
                    </div>
                </form>
            </section>
        </AppLayout>
    );
}
