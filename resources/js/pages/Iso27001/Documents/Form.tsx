import { useI18n } from '@/i18n';

export type DocumentFormData = {
    title: string;
    code: string;
    description: string;
    category: string;
    responsible_user_id: number;
    reviewer_ids: number[];
    approver_ids: number[];
    file?: File | null;
};

type FormProps = {
    data: DocumentFormData;
    errors: Record<string, string>;
    options: {
        categories: Array<{ value: string; label: string }>;
        members: Array<{ id: number; name: string }>;
        max_file_kb?: number;
        allowed_extensions?: string[];
    };
    includeFile?: boolean;
    onChange: (field: keyof DocumentFormData, value: string | number | number[] | File | null) => void;
};

export default function Form({ data, errors, options, includeFile = false, onChange }: FormProps) {
    const { t } = useI18n();

    function categoryLabel(value: string, fallback?: string): string {
        const key = `iso27001.documents.categories.${value}`;
        const label = t(key);

        return label === key ? (fallback ?? value.replaceAll('_', ' ')) : label;
    }

    function toggle(field: 'reviewer_ids' | 'approver_ids', id: number) {
        const current = data[field];
        onChange(field, current.includes(id) ? current.filter((value) => value !== id) : [...current, id]);
    }

    return (
        <div className="grid gap-4 md:grid-cols-2">
            <label className="block text-sm">
                <span className="text-slate-700">{t('ui.common.title')}</span>
                <input value={data.title} onChange={(event) => onChange('title', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" />
                {errors.title ? <span className="mt-1 block text-red-700">{errors.title}</span> : null}
            </label>
            <label className="block text-sm">
                <span className="text-slate-700">{t('ui.common.code')}</span>
                <input value={data.code} onChange={(event) => onChange('code', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" />
                {errors.code ? <span className="mt-1 block text-red-700">{errors.code}</span> : null}
            </label>
            <label className="block text-sm md:col-span-2">
                <span className="text-slate-700">{t('ui.common.description')}</span>
                <textarea value={data.description} onChange={(event) => onChange('description', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2" rows={3} />
            </label>
            <label className="block text-sm">
                <span className="text-slate-700">{t('ui.common.category')}</span>
                <select value={data.category} onChange={(event) => onChange('category', event.target.value)} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2">
                    {options.categories.map((category) => (
                        <option key={category.value} value={category.value}>
                            {categoryLabel(category.value, category.label)}
                        </option>
                    ))}
                </select>
            </label>
            <label className="block text-sm">
                <span className="text-slate-700">{t('ui.common.responsible_user')}</span>
                <select value={data.responsible_user_id} onChange={(event) => onChange('responsible_user_id', Number(event.target.value))} className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2">
                    {options.members.map((member) => (
                        <option key={member.id} value={member.id}>
                            {member.name}
                        </option>
                    ))}
                </select>
            </label>
            <fieldset className="md:col-span-2">
                <legend className="text-sm text-slate-700">{t('iso27001.documents.reviewers')}</legend>
                <div className="mt-2 flex flex-wrap gap-4">
                    {options.members.map((member) => (
                        <label key={member.id} className="flex items-center gap-2 text-sm">
                            <input type="checkbox" checked={data.reviewer_ids.includes(member.id)} onChange={() => toggle('reviewer_ids', member.id)} />
                            {member.name}
                        </label>
                    ))}
                </div>
            </fieldset>
            <fieldset className="md:col-span-2">
                <legend className="text-sm text-slate-700">{t('iso27001.documents.approvers')}</legend>
                <div className="mt-2 flex flex-wrap gap-4">
                    {options.members.map((member) => (
                        <label key={member.id} className="flex items-center gap-2 text-sm">
                            <input type="checkbox" checked={data.approver_ids.includes(member.id)} onChange={() => toggle('approver_ids', member.id)} />
                            {member.name}
                        </label>
                    ))}
                </div>
                {errors.approver_ids ? <span className="mt-1 block text-sm text-red-700">{errors.approver_ids}</span> : null}
            </fieldset>
            {includeFile ? (
                <label className="block text-sm md:col-span-2">
                    <span className="text-slate-700">
                        {t('ui.common.file')} (
                        {t('ui.common.max_file', {
                            types: (options.allowed_extensions ?? []).join(', ').toUpperCase(),
                            size: (options.max_file_kb ?? 2048) / 1024,
                        })}
                        )
                    </span>
                    <input
                        type="file"
                        accept=".pdf,.docx,.xlsx"
                        onChange={(event) => onChange('file', event.target.files?.[0] ?? null)}
                        className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                    />
                    {errors.file ? <span className="mt-1 block text-red-700">{errors.file}</span> : null}
                </label>
            ) : null}
        </div>
    );
}
