import { Head } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type PageProps = {
    organization: {
        id: number;
        name: string;
    };
};

export default function Settings({ organization }: PageProps) {
    const { t } = useI18n();

    return (
        <AppLayout>
            <Head title={t('ui.settings.title')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('ui.settings.title')}</h1>
                <div className="mt-6">
                    <EmptyState
                        title={t('ui.org.settings_unavailable')}
                        description={t('ui.settings.reserved')}
                    />
                </div>
            </section>
        </AppLayout>
    );
}
