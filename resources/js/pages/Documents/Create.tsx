import { FormEvent } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type Option = { value: string; label: string };
type Member = { id: number; name: string };
type Standard = { id: number; code: string; name: string };

type CreateProps = {
    organization: { id: number; name: string };
    options: {
        categories: Option[];
        members: Member[];
        standards: Standard[];
        max_file_kb: number;
        allowed_extensions: string[];
    };
};

export default function Create({ organization, options }: CreateProps) {
    const { t } = useI18n();
    const form = useForm({
        title: '',
        code: '',
        description: '',
        category: options.categories[0]?.value ?? 'policy',
        responsible_user_id: options.members[0]?.id ?? '',
        standard_ids: [] as number[],
        file: null as File | null,
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post('/documents', { forceFormData: true });
    }

    function toggleStandard(id: number) {
        form.setData(
            'standard_ids',
            form.data.standard_ids.includes(id)
                ? form.data.standard_ids.filter((standardId) => standardId !== id)
                : [...form.data.standard_ids, id],
        );
    }

    function categoryLabel(value: string, fallback: string): string {
        const key = `ui.documents_hub.categories.${value}`;
        const translated = t(key);

        return translated === key ? fallback : translated;
    }

    return (
        <AppLayout>
            <Head title={t('ui.documents_hub.new')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('ui.documents_hub.new')}</h1>

                <form onSubmit={submit} className="mt-6 grid gap-4 md:grid-cols-2">
                    <label className="block text-sm">
                        <span className="text-slate-700">{t('ui.common.title')}</span>
                        <input
                            value={form.data.title}
                            onChange={(event) => form.setData('title', event.target.value)}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                            required
                        />
                        {form.errors.title ? <span className="mt-1 block text-red-700">{form.errors.title}</span> : null}
                    </label>
                    <label className="block text-sm">
                        <span className="text-slate-700">{t('ui.common.code')}</span>
                        <input
                            value={form.data.code}
                            onChange={(event) => form.setData('code', event.target.value)}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                            required
                        />
                        {form.errors.code ? <span className="mt-1 block text-red-700">{form.errors.code}</span> : null}
                    </label>
                    <label className="block text-sm md:col-span-2">
                        <span className="text-slate-700">{t('ui.common.description')}</span>
                        <textarea
                            value={form.data.description}
                            onChange={(event) => form.setData('description', event.target.value)}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                            rows={4}
                        />
                    </label>
                    <label className="block text-sm">
                        <span className="text-slate-700">{t('ui.common.category')}</span>
                        <select
                            value={form.data.category}
                            onChange={(event) => form.setData('category', event.target.value)}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                        >
                            {options.categories.map((category) => (
                                <option key={category.value} value={category.value}>
                                    {categoryLabel(category.value, category.label)}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="block text-sm">
                        <span className="text-slate-700">{t('ui.common.responsible_user')}</span>
                        <select
                            value={form.data.responsible_user_id}
                            onChange={(event) => form.setData('responsible_user_id', Number(event.target.value))}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                        >
                            {options.members.map((member) => (
                                <option key={member.id} value={member.id}>
                                    {member.name}
                                </option>
                            ))}
                        </select>
                    </label>
                    <fieldset className="md:col-span-2">
                        <legend className="text-sm text-slate-700">{t('ui.common.linked_standards')}</legend>
                        <div className="mt-2 flex flex-wrap gap-4">
                            {options.standards.map((standard) => (
                                <label key={standard.id} className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={form.data.standard_ids.includes(standard.id)}
                                        onChange={() => toggleStandard(standard.id)}
                                    />
                                    {standard.name}
                                </label>
                            ))}
                        </div>
                    </fieldset>
                    <label className="block text-sm md:col-span-2">
                        <span className="text-slate-700">
                            {t('ui.common.file')} ({t('ui.common.max_file', {
                                types: options.allowed_extensions.join(', ').toUpperCase(),
                                size: options.max_file_kb / 1024,
                            })})
                        </span>
                        <input
                            type="file"
                            accept=".pdf,.docx,.xlsx"
                            onChange={(event) => form.setData('file', event.target.files?.[0] ?? null)}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                            required
                        />
                        {form.errors.file ? <span className="mt-1 block text-red-700">{form.errors.file}</span> : null}
                    </label>
                    <div className="flex gap-3 md:col-span-2">
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white disabled:opacity-60"
                        >
                            {t('ui.documents_hub.create')}
                        </button>
                        <Link href="/documents" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            {t('ui.common.cancel')}
                        </Link>
                    </div>
                </form>
            </section>
        </AppLayout>
    );
}
