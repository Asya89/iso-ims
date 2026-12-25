import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';
import Form, { type DocumentFormData } from '@/pages/Iso27001/Documents/Form';

type EditProps = {
    organization: { id: number; name: string };
    document: DocumentFormData & { id: number };
    options: {
        categories: Array<{ value: string; label: string }>;
        members: Array<{ id: number; name: string }>;
    };
};

export default function Edit({ organization, document, options }: EditProps) {
    const { t } = useI18n();
    const [data, setData] = useState<DocumentFormData>({
        title: document.title,
        code: document.code,
        description: document.description ?? '',
        category: document.category,
        responsible_user_id: document.responsible_user_id,
        reviewer_ids: document.reviewer_ids ?? [],
        approver_ids: document.approver_ids ?? [],
    });
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    function submit(event: FormEvent) {
        event.preventDefault();
        setProcessing(true);
        router.put(`/iso-27001/documents/${document.id}`, data, {
            onError: (nextErrors) => setErrors(nextErrors as Record<string, string>),
            onFinish: () => setProcessing(false),
        });
    }

    return (
        <AppLayout>
            <Head title={t('iso27001.documents.edit')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('iso27001.documents.edit')}</h1>

                <form onSubmit={submit} className="mt-6 space-y-4">
                    <Form data={data} errors={errors} options={options} onChange={(field, value) => setData({ ...data, [field]: value })} />
                    <div className="flex gap-3">
                        <button type="submit" disabled={processing} className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            {t('ui.common.save_changes')}
                        </button>
                        <Link href={`/iso-27001/documents/${document.id}`} className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            {t('ui.common.cancel')}
                        </Link>
                    </div>
                </form>
            </section>
        </AppLayout>
    );
}
