import { Head, Link } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type PageProps = {
    organization: {
        id: number;
        name: string;
    };
    modules: Array<{
        code: string;
        name: string;
    }>;
};

export default function Audits({ organization, modules }: PageProps) {
    const { t } = useI18n();
    const iso22000 = modules.some((module) => module.code === 'ISO_22000');
    const iso27001 = modules.some((module) => module.code === 'ISO_IEC_27001');

    return (
        <AppLayout>
            <Head title={t('ui.audits_hub.title')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('ui.audits_hub.title')}</h1>
                <p className="mt-2 text-sm text-slate-600">
                    {t('ui.audits_hub.help')}
                </p>

                {iso22000 || iso27001 ? (
                    <div className="mt-6 grid gap-4 md:grid-cols-2">
                        {iso22000 ? (
                            <article className="border border-slate-200 px-5 py-5">
                                <h2 className="text-lg font-semibold text-slate-900">{t('iso22000.audits.title')}</h2>
                                <p className="mt-2 text-sm text-slate-600">
                                    {t('iso22000.audits.hub_help')}
                                </p>
                                <Link href="/iso-22000/audits" className="mt-4 inline-block text-sm font-medium text-teal-800">
                                    {t('ui.audits_hub.open_iso22000')}
                                </Link>
                            </article>
                        ) : null}
                        {iso27001 ? (
                            <article className="border border-slate-200 px-5 py-5">
                                <h2 className="text-lg font-semibold text-slate-900">{t('iso27001.audits.title')}</h2>
                                <p className="mt-2 text-sm text-slate-600">
                                    {t('iso27001.audits.program_intro')}
                                </p>
                                <Link href="/iso-27001/audits" className="mt-4 inline-block text-sm font-medium text-teal-800">
                                    {t('ui.audits_hub.open_iso27001')}
                                </Link>
                            </article>
                        ) : null}
                    </div>
                ) : (
                    <div className="mt-6">
                        <EmptyState
                            title={t('ui.audits_hub.no_modules')}
                            description={t('ui.audits_hub.activate')}
                        />
                    </div>
                )}
            </section>
        </AppLayout>
    );
}
