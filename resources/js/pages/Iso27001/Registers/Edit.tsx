import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';
import Fields, { type RegisterField, type RegisterFieldValue } from '@/pages/Iso27001/Registers/Fields';

type EditProps = {
    organization: { id: number; name: string };
    record: {
        id: number;
        record_date: string | null;
        responsible_user_id: number;
        data: Record<string, RegisterFieldValue>;
        schema: { fields: RegisterField[] };
        template: { code: string | null; name?: string | null; name_hy: string | null };
    };
    options: {
        members: Array<{ id: number; name: string }>;
        max_file_kb: number;
        allowed_extensions: string[];
    };
};

export default function Edit({ organization, record, options }: EditProps) {
    const { t, localized } = useI18n();
    const [recordDate, setRecordDate] = useState(record.record_date ?? '');
    const [responsibleUserId, setResponsibleUserId] = useState(record.responsible_user_id);
    const [fields, setFields] = useState<Record<string, RegisterFieldValue>>(record.data ?? {});
    const [files, setFiles] = useState<Record<string, File | null>>({});
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    function submit(event: FormEvent) {
        event.preventDefault();
        setProcessing(true);
        router.post(
            `/iso-27001/registers/${record.id}`,
            {
                _method: 'put',
                record_date: recordDate,
                responsible_user_id: responsibleUserId,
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
            <Head title={t('iso27001.registers.edit_title', { code: record.template.code ?? '' })} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">
                    {t('ui.common.edit')} {localized(record.template.name, record.template.name_hy)}
                </h1>

                <form onSubmit={submit} className="mt-6 space-y-4">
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
                        fields={record.schema.fields}
                        values={fields}
                        errors={errors}
                        allowedExtensions={options.allowed_extensions}
                        maxFileKb={options.max_file_kb}
                        onChange={(key, value) => setFields({ ...fields, [key]: value })}
                        onFile={(key, file) => setFiles({ ...files, [key]: file })}
                    />

                    <div className="flex gap-3">
                        <button type="submit" disabled={processing} className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            {t('ui.common.save_changes')}
                        </button>
                        <Link href={`/iso-27001/registers/${record.id}`} className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            {t('ui.common.cancel')}
                        </Link>
                    </div>
                </form>
            </section>
        </AppLayout>
    );
}
