import { useI18n } from '@/i18n';

type FieldOption = { value: string; label?: string; label_hy?: string; label_en?: string };

export type RegisterFieldValue =
    | string
    | number
    | boolean
    | string[]
    | { value?: string | number; unit?: string }
    | { attachment_id?: number; original_filename?: string }
    | null;

export type RegisterField = {
    key: string;
    label?: string;
    label_hy: string;
    label_en?: string;
    type: string;
    required: boolean;
    order: number;
    unit?: string | null;
    options?: FieldOption[];
    help?: string | null;
    help_hy?: string | null;
    help_en?: string | null;
};

type FieldsProps = {
    fields: RegisterField[];
    values: Record<string, RegisterFieldValue>;
    errors: Record<string, string>;
    allowedExtensions: string[];
    maxFileKb: number;
    onChange: (key: string, value: RegisterFieldValue) => void;
    onFile: (key: string, file: File | null) => void;
};

export default function Fields({ fields, values, errors, allowedExtensions, maxFileKb, onChange, onFile }: FieldsProps) {
    const { t, localized } = useI18n();

    return (
        <div className="grid gap-4 md:grid-cols-2">
            {fields.map((field) => (
                <label key={field.key} className={`block text-sm ${field.type === 'text' ? 'md:col-span-2' : ''}`}>
                    <span className="text-slate-700">
                        {field.label || localized(field.label_en, field.label_hy)}
                        {field.required ? ' *' : ''}
                    </span>
                    {renderInput(field, values[field.key], allowedExtensions, onChange, onFile, t, localized)}
                    {field.help || field.help_hy || field.help_en ? (
                        <span className="mt-1 block text-xs text-slate-500">
                            {field.help || localized(field.help_en, field.help_hy)}
                        </span>
                    ) : null}
                    {field.type === 'file' ? (
                        <span className="mt-1 block text-xs text-slate-500">
                            {t('ui.common.max_file', {
                                types: allowedExtensions.join(', ').toUpperCase(),
                                size: maxFileKb / 1024,
                            })}
                        </span>
                    ) : null}
                    {errors[`fields.${field.key}`] || errors[`files.${field.key}`] ? (
                        <span className="mt-1 block text-red-700">{errors[`fields.${field.key}`] || errors[`files.${field.key}`]}</span>
                    ) : null}
                </label>
            ))}
        </div>
    );
}

function renderInput(
    field: RegisterField,
    value: RegisterFieldValue | undefined,
    allowedExtensions: string[],
    onChange: (key: string, value: RegisterFieldValue) => void,
    onFile: (key: string, file: File | null) => void,
    t: (key: string, replace?: Record<string, string | number>) => string,
    localized: (english?: string | null, armenian?: string | null) => string,
) {
    const className = 'mt-1 w-full rounded-md border border-slate-300 px-3 py-2';

    if (field.type === 'dropdown') {
        return (
            <select className={className} value={String(value ?? '')} onChange={(event) => onChange(field.key, event.target.value)}>
                <option value="">{t('ui.common.select')}</option>
                {(field.options ?? []).map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label || localized(option.label_en, option.label_hy)}
                    </option>
                ))}
            </select>
        );
    }

    if (field.type === 'yes_no') {
        return (
            <select className={className} value={String(value ?? '')} onChange={(event) => onChange(field.key, event.target.value)}>
                <option value="">{t('ui.common.select')}</option>
                <option value="yes">{t('ui.common.yes')}</option>
                <option value="no">{t('ui.common.no')}</option>
            </select>
        );
    }

    if (field.type === 'checkbox') {
        const selected = Array.isArray(value) ? (value as string[]) : [];
        return (
            <div className="mt-2 space-y-2">
                {(field.options ?? []).map((option) => (
                    <label key={option.value} className="flex items-center gap-2">
                        <input
                            type="checkbox"
                            checked={selected.includes(option.value)}
                            onChange={() =>
                                onChange(
                                    field.key,
                                    selected.includes(option.value)
                                        ? selected.filter((item) => item !== option.value)
                                        : [...selected, option.value],
                                )
                            }
                        />
                        {option.label || localized(option.label_en, option.label_hy)}
                    </label>
                ))}
            </div>
        );
    }

    if (field.type === 'measurement') {
        const measurement = (value as { value?: string | number; unit?: string } | null) ?? {};
        return (
            <div className="mt-1 grid grid-cols-[1fr_7rem] gap-2">
                <input
                    type="number"
                    step="any"
                    className="w-full rounded-md border border-slate-300 px-3 py-2"
                    value={measurement.value ?? ''}
                    onChange={(event) => onChange(field.key, { ...measurement, value: event.target.value, unit: measurement.unit ?? field.unit ?? '' })}
                />
                <input
                    className="w-full rounded-md border border-slate-300 px-3 py-2"
                    value={measurement.unit ?? field.unit ?? ''}
                    onChange={(event) => onChange(field.key, { ...measurement, unit: event.target.value })}
                />
            </div>
        );
    }

    if (field.type === 'file') {
        const existing = value as { original_filename?: string } | null;
        return (
            <div>
                {existing?.original_filename ? <p className="mt-1 text-xs text-slate-500">{existing.original_filename}</p> : null}
                <input
                    type="file"
                    accept={allowedExtensions.map((extension) => `.${extension}`).join(',')}
                    className={className}
                    onChange={(event) => onFile(field.key, event.target.files?.[0] ?? null)}
                />
            </div>
        );
    }

    const inputType = field.type === 'datetime' ? 'datetime-local' : field.type === 'number' ? 'number' : field.type;

    return (
        <input
            type={inputType}
            className={className}
            value={String(value ?? '')}
            onChange={(event) => onChange(field.key, event.target.value)}
        />
    );
}
