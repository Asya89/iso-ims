import { Head, Link } from '@inertiajs/react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type HomeProps = {
    appName: string;
};

export default function Home({ appName }: HomeProps) {
    const { t } = useI18n();

    return (
        <AppLayout>
            <Head title={t('ui.home.title')} />

            <section className="rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
                <p className="text-sm font-medium tracking-wide text-teal-800 uppercase">
                    {t('ui.home.kicker')}
                </p>
                <h2 className="mt-2 text-3xl font-semibold text-slate-900">{appName}</h2>
                <p className="mt-4 max-w-2xl text-base leading-7 text-slate-600">
                    {t('ui.home.intro')}
                </p>
                <div className="mt-6 flex gap-3">
                    <Link href="/login" className="rounded-md bg-teal-800 px-4 py-2 text-sm text-white">
                        {t('ui.nav.login')}
                    </Link>
                    <Link href="/register" className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700">
                        {t('ui.nav.register')}
                    </Link>
                </div>
            </section>
        </AppLayout>
    );
}
