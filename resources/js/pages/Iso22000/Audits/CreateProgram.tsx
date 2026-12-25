import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type CreateProgramProps = {
    organization: { id: number; name: string };
    options: { statuses: string[] };
};

export default function CreateProgram({ organization, options }: CreateProgramProps) {
    const { t, statusLabel } = useI18n();
    const [data, setData] = useState({
        year: new Date().getFullYear(),
        title: '',
        objectives: '',
        status: 'draft',
    });
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    function submit(event: FormEvent) {
        event.preventDefault();
        setProcessing(true);
        router.post('/iso-22000/audits/programs', data, {
            onError: (nextErrors) => setErrors(nextErrors as Record<string, string>),
            onFinish: () => setProcessing(false),
        });
    }

    return (
        <AppLayout>
            <Head title={t('iso22000.audits.new_program')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('iso22000.audits.program')}</h1>

                <form onSubmit={submit} className="mt-6 space-y-4">
                    <label className="block text-sm">
                        <span className="text-slate-600">{t('ui.common.year')}</span>
                        <input
                            type="number"
                            value={data.year}
                            onChange={(event) => setData({ ...data, year: Number(event.target.value) })}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                        />
                        {errors.year ? <p className="mt-1 text-sm text-red-700">{errors.year}</p> : null}
                    </label>
                    <label className="block text-sm">
                        <span className="text-slate-600">{t('ui.common.title')}</span>
                        <input
                            value={data.title}
                            onChange={(event) => setData({ ...data, title: event.target.value })}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                        />
                        {errors.title ? <p className="mt-1 text-sm text-red-700">{errors.title}</p> : null}
                    </label>
                    <label className="block text-sm">
                        <span className="text-slate-600">{t('ui.common.objectives')}</span>
                        <textarea
                            value={data.objectives}
                            onChange={(event) => setData({ ...data, objectives: event.target.value })}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                            rows={4}
                        />
                    </label>
                    <label className="block text-sm">
                        <span className="text-slate-600">{t('ui.common.status')}</span>
                        <select
                            value={data.status}
                            onChange={(event) => setData({ ...data, status: event.target.value })}
                            className="mt-1 w-full rounded-md border border-slate-300 px-3 py-2"
                        >
                            {options.statuses.map((status) => (
                                <option key={status} value={status}>
                                    {statusLabel(status)}
                                </option>
                            ))}
                        </select>
                    </label>
                    <div className="flex flex-wrap gap-3">
                        <button type="submit" disabled={processing} className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                            {t('iso22000.audits.save_program')}
                        </button>
                        <Link href="/iso-22000/audits" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                            {t('ui.common.cancel')}
                        </Link>
                    </div>
                </form>
            </section>
        </AppLayout>
    );
}
