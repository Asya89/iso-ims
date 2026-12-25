import { Head, Link } from '@inertiajs/react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type ShowProps = {
    organization: {
        id: number;
        name: string;
    };
    standard: {
        id: number;
        code: string;
        name: string;
        title: string;
        description: string | null;
    };
};

export default function Show({ organization, standard }: ShowProps) {
    const { t, standardOfficial, standardArmenianTitle } = useI18n();

    return (
        <AppLayout>
            <Head title={standard.name} />

            <section className="rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
                <p className="text-sm font-medium tracking-wide text-teal-800 uppercase">{organization.name}</p>
                <h1 className="mt-2 text-3xl font-semibold">{standard.name}</h1>
                <p className="mt-2 text-slate-600">{standardOfficial(standard.code, standard.title)}</p>
                {standardArmenianTitle(standard.code) ? (
                    <p className="mt-1 text-slate-600">{standardArmenianTitle(standard.code)}</p>
                ) : null}
                {standard.description ? <p className="mt-4 text-sm text-slate-600">{standard.description}</p> : null}
                <p className="mt-6 text-sm text-slate-500">
                    {t('ui.modules.active_help')}
                </p>
                <div className="mt-6 flex flex-wrap gap-4">
                    {standard.code === 'ISO_22000' ? (
                        <>
                            <Link href="/iso-22000/registers/templates" className="text-sm text-teal-800">
                                {t('iso22000.registers.templates')}
                            </Link>
                            <Link href="/iso-22000/hazards" className="text-sm text-teal-800">
                                {t('iso22000.hazards.title')}
                            </Link>
                            <Link href="/iso-22000/audits" className="text-sm text-teal-800">
                                {t('iso22000.audits.title')}
                            </Link>
                            <Link href="/iso-22000/capa" className="text-sm text-teal-800">
                                {t('iso22000.capa.title')}
                            </Link>
                            <Link href="/iso-22000/documents" className="text-sm text-teal-800">
                                {t('iso22000.documents.title')}
                            </Link>
                            <Link href="/iso-22000/reports" className="text-sm text-teal-800">
                                {t('iso22000.reports.title')}
                            </Link>
                        </>
                    ) : null}
                    {standard.code === 'ISO_IEC_27001' ? (
                        <>
                            <Link href="/iso-27001/registers/templates" className="text-sm text-teal-800">
                                {t('iso27001.registers.templates')}
                            </Link>
                            <Link href="/iso-27001/risks" className="text-sm text-teal-800">
                                {t('iso27001.risks.title')}
                            </Link>
                            <Link href="/iso-27001/audits" className="text-sm text-teal-800">
                                {t('iso27001.audits.title')}
                            </Link>
                            <Link href="/iso-27001/capa" className="text-sm text-teal-800">
                                {t('iso27001.capa.title')}
                            </Link>
                            <Link href="/iso-27001/documents" className="text-sm text-teal-800">
                                {t('iso27001.documents.title')}
                            </Link>
                            <Link href="/iso-27001/reports" className="text-sm text-teal-800">
                                {t('iso27001.reports.title')}
                            </Link>
                        </>
                    ) : null}
                    <Link href="/modules" className="text-sm text-teal-800">
                        {t('ui.modules.back')}
                    </Link>
                </div>
            </section>
        </AppLayout>
    );
}
