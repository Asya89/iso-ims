import { Head, Link } from '@inertiajs/react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type IndexProps = {
    organization: { id: number; name: string };
    reports: Array<{ type: string; title: string; title_hy: string; total: number }>;
    generated_at: string;
};

export default function Index({ organization, reports, generated_at }: IndexProps) {
    const { t, localized } = useI18n();

    function reportTitle(report: { type: string; title: string; title_hy: string }): string {
        const key = `iso22000.reports.${report.type}`;
        const value = t(key);

        return value === key ? localized(report.title, report.title_hy) : value;
    }

    return (
        <AppLayout>
            <Head title={t('ui.nav.iso22000_reports')} />

            <section className="border border-slate-200 bg-white px-6 py-6">
                <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold text-slate-900">{t('iso22000.reports.title')}</h1>
                <p className="mt-2 text-sm text-slate-600">
                    {t('ui.reports.from_actual')} {t('ui.reports.generated', { date: generated_at })}
                </p>

                <div className="mt-6 grid gap-4 md:grid-cols-2">
                    {reports.map((report) => (
                        <article key={report.type} className="border border-slate-200 px-5 py-5">
                            <h2 className="text-lg font-semibold text-slate-900">{reportTitle(report)}</h2>
                            <p className="mt-3 text-sm text-slate-700">
                                {t('ui.reports.records')}: {report.total}
                            </p>
                            <Link href={`/iso-22000/reports/${report.type}`} className="mt-4 inline-block text-sm font-medium text-teal-800">
                                {t('ui.reports.open')}
                            </Link>
                        </article>
                    ))}
                </div>
            </section>
        </AppLayout>
    );
}
