import { Head, Link, router } from '@inertiajs/react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type StandardModule = {
    id: number;
    code: string;
    name: string;
    title: string;
    description: string | null;
    status: string;
    activated_at: string | null;
};

type IndexProps = {
    organization: {
        id: number;
        name: string;
    };
    standards: StandardModule[];
    can: {
        manage: boolean;
    };
};

export default function Index({ organization, standards, can }: IndexProps) {
    const { t, statusLabel, standardOfficial, standardArmenianTitle } = useI18n();

    return (
        <AppLayout>
            <Head title={t('ui.modules.title')} />

            <section className="rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
                <p className="text-sm font-medium tracking-wide text-teal-800 uppercase">{t('ui.modules.title')}</p>
                <h1 className="mt-2 text-3xl font-semibold">{organization.name}</h1>
                <p className="mt-2 text-slate-600">
                    {t('ui.modules.help')}
                </p>

                <ul className="mt-6 space-y-4">
                    {standards.map((standard) => {
                        const active = standard.status === 'active';

                        return (
                            <li key={standard.id} className="rounded-lg border border-slate-200 px-4 py-4">
                                <div className="flex flex-wrap items-start justify-between gap-4">
                                    <div>
                                        <p className="font-medium">{standard.name}</p>
                                        <p className="text-sm text-slate-600">{standardOfficial(standard.code, standard.title)}</p>
                                        {standardArmenianTitle(standard.code) ? (
                                            <p className="text-sm text-slate-600">{standardArmenianTitle(standard.code)}</p>
                                        ) : null}
                                        {standard.description ? (
                                            <p className="mt-1 text-sm text-slate-500">{standard.description}</p>
                                        ) : null}
                                        <p className="mt-2 text-sm text-slate-500">
                                            {t('ui.common.status')}: {statusLabel(standard.status)}
                                        </p>
                                    </div>

                                    <div className="flex items-center gap-2">
                                        {active ? (
                                            <Link
                                                href={`/modules/${standard.code}`}
                                                className="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700"
                                            >
                                                {t('ui.common.open')}
                                            </Link>
                                        ) : null}

                                        {can.manage ? (
                                            active ? (
                                                <button
                                                    type="button"
                                                    className="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700"
                                                    onClick={() => router.post(`/modules/${standard.code}/deactivate`)}
                                                >
                                                    {t('ui.modules.deactivate')}
                                                </button>
                                            ) : (
                                                <button
                                                    type="button"
                                                    className="rounded-md bg-teal-800 px-3 py-1.5 text-sm text-white"
                                                    onClick={() => router.post(`/modules/${standard.code}/activate`)}
                                                >
                                                    {t('ui.modules.activate')}
                                                </button>
                                            )
                                        ) : null}
                                    </div>
                                </div>
                            </li>
                        );
                    })}
                </ul>
            </section>
        </AppLayout>
    );
}
