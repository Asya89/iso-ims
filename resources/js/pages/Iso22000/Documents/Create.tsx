import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';
import Form, { type DocumentFormData } from '@/pages/Iso22000/Documents/Form';

type CreateProps = {
    organization: { id: number; name: string };
    options: {
        categories: Array<{ value: string; label: string }>;
        members: Array<{ id: number; name: string }>;
        max_file_kb: number;
        allowed_extensions: string[];
    };
};

export default function Create({ organization, options }: CreateProps) {
    const { t } = useI18n();
    const [data, setData] = useState<DocumentFormData>({
        title: '',
        code: '',
        description: '',
        category: options.categories[0]?.value ?? 'policy',
        responsible_user_id: options.members[0]?.id ?? 0,
        reviewer_ids: [],
        approver_ids: options.members[0] ? [options.members[0].id] : [],
        file: null,
    });
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    function submit(event: FormEvent) {
        event.preventDefault();
        setProcessing(true);
        router.post('/iso-22000/documents', data, {
            forceFormData: true,
            onError: (nextErrors) => setErrors(nextErrors as Record<string, string>),
            onFinish: () => setProcessing(false),
        });
    }

    return (
        <AppLayout>
            <Head title={t('iso22000.documents.new')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('iso22000.documents.new')}</h1>
                <p className="mt-2 text-sm text-slate-600">{t('ui.common.approval_not_signature')}</p>

                <form onSubmit={submit} className="mt-6 space-y-4">
                    <Form data={data} errors={errors} options={options} includeFile onChange={(field, value) => setData({ ...data, [field]: value })} />
                    <div className="flex gap-3">
                        <button type="submit" disabled={processing} className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            {t('iso22000.documents.create')}
                        </button>
                        <Link href="/iso-22000/documents" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            {t('ui.common.cancel')}
                        </Link>
                    </div>
                </form>
            </section>
        </AppLayout>
    );
}
