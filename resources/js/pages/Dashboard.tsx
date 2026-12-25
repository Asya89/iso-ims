import { Head, Link } from '@inertiajs/react';
import EmptyState from '@/components/EmptyState';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type Standard = {
    id: number;
    code: string;
    name: string;
    title: string;
};

type DashboardProps = {
    organization: {
        id: number;
        name: string;
        slug: string;
    };
    role: string;
    standards: Standard[];
    stats: {
        members: number;
        activeModules: number;
    };
    can: {
        update: boolean;
        manageMembers: boolean;
        manageModules: boolean;
        audit: boolean;
        settings: boolean;
    };
};

export default function Dashboard({ organization, role, standards, stats, can }: DashboardProps) {
    const { t, standardOfficial, standardArmenianTitle } = useI18n();
    const roleKey = `ui.roles.${role}`;
    const roleLabel = t(roleKey) === roleKey ? role : t(roleKey);

    return (
        <AppLayout>
            <Head title={t('ui.dashboard.title')} />

            <div className="space-y-6">
                <section className="border border-slate-200 bg-white px-6 py-6">
                    <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">{t('ui.org.organization')}</p>
                    <h1 className="mt-2 text-3xl font-semibold text-slate-900">{organization.name}</h1>
                    <p className="mt-2 text-sm text-slate-600">{t('ui.dashboard.signed_in_as', { role: roleLabel })}</p>
                </section>

                <section className="grid gap-4 sm:grid-cols-2">
                    <article className="border border-slate-200 bg-white px-5 py-5">
                        <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">
                            {t('ui.dashboard.members')}
                        </p>
                        <p className="mt-3 text-3xl font-semibold text-slate-900">{stats.members}</p>
                    </article>
                    <article className="border border-slate-200 bg-white px-5 py-5">
                        <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">
                            {t('ui.dashboard.active_modules')}
                        </p>
                        <p className="mt-3 text-3xl font-semibold text-slate-900">{stats.activeModules}</p>
                    </article>
                </section>

                <section className="border border-slate-200 bg-white px-6 py-6">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className="text-lg font-semibold text-slate-900">{t('ui.dashboard.active_modules')}</h2>
                        <Link href="/modules" className="text-sm text-teal-800">
                            {can.manageModules ? t('ui.dashboard.manage_modules') : t('ui.dashboard.view_modules')}
                        </Link>
                    </div>

                    {standards.length === 0 ? (
                        <div className="mt-4">
                            <EmptyState
                                title={t('ui.dashboard.no_modules')}
                                description={t('ui.dashboard.no_modules_help')}
                            />
                        </div>
                    ) : (
                        <div className="mt-4 grid gap-4 md:grid-cols-2">
                            {standards.map((standard) => (
                                <article key={standard.id} className="border border-slate-200 px-5 py-5">
                                    <p className="text-[11px] font-semibold tracking-[0.18em] text-teal-800 uppercase">
                                        {standard.code.replaceAll('_', ' ')}
                                    </p>
                                    <h3 className="mt-2 text-xl font-semibold text-slate-900">{standard.name}</h3>
                                    <p className="mt-1 text-sm text-slate-600">{standardOfficial(standard.code, standard.title)}</p>
                                    {standardArmenianTitle(standard.code) ? (
                                        <p className="mt-1 text-sm text-slate-600">{standardArmenianTitle(standard.code)}</p>
                                    ) : null}
                                    <Link
                                        href={`/modules/${standard.code}`}
                                        className="mt-4 inline-block text-sm font-medium text-teal-800"
                                    >
                                        {t('ui.dashboard.open_module')}
                                    </Link>
                                </article>
                            ))}
                        </div>
                    )}
                </section>

                <section className="grid gap-4 lg:grid-cols-3">
                    <article className="border border-slate-200 bg-white px-5 py-5">
                        <h2 className="text-base font-semibold text-slate-900">{t('ui.dashboard.risk_management')}</h2>
                        <p className="mt-2 text-sm text-slate-600">{t('ui.dashboard.risk_help')}</p>
                        <div className="mt-4 flex flex-col gap-2">
                            {standards.some((standard) => standard.code === 'ISO_22000') ? (
                                <Link href="/iso-22000/hazards" className="text-sm text-teal-800">
                                    {t('ui.dashboard.iso22000_hazards')}
                                </Link>
                            ) : null}
                            {standards.some((standard) => standard.code === 'ISO_IEC_27001') ? (
                                <Link href="/iso-27001/risks" className="text-sm text-teal-800">
                                    {t('ui.dashboard.iso27001_risks')}
                                </Link>
                            ) : null}
                            {standards.length === 0 ? (
                                <p className="text-sm text-slate-500">{t('ui.dashboard.activate_risk')}</p>
                            ) : null}
                        </div>
                    </article>
                    <article className="border border-slate-200 bg-white px-5 py-5">
                        <h2 className="text-base font-semibold text-slate-900">{t('ui.dashboard.documents')}</h2>
                        <p className="mt-2 text-sm text-slate-600">{t('ui.dashboard.documents_help')}</p>
                        <div className="mt-4 flex flex-col gap-2">
                            {standards.some((standard) => standard.code === 'ISO_22000') ? (
                                <Link href="/iso-22000/documents" className="text-sm text-teal-800">
                                    {t('ui.dashboard.iso22000_documents')}
                                </Link>
                            ) : null}
                            {standards.some((standard) => standard.code === 'ISO_IEC_27001') ? (
                                <Link href="/iso-27001/documents" className="text-sm text-teal-800">
                                    {t('ui.dashboard.iso27001_documents')}
                                </Link>
                            ) : null}
                            <Link href="/documents" className="text-sm text-teal-800">
                                {t('ui.dashboard.view_documents')}
                            </Link>
                            {standards.length === 0 ? (
                                <p className="text-sm text-slate-500">{t('ui.dashboard.activate_documents')}</p>
                            ) : null}
                        </div>
                    </article>
                    <article className="border border-slate-200 bg-white px-5 py-5">
                        <h2 className="text-base font-semibold text-slate-900">{t('ui.dashboard.reports')}</h2>
                        <p className="mt-2 text-sm text-slate-600">{t('ui.dashboard.reports_help')}</p>
                        <div className="mt-4 flex flex-col gap-2">
                            {standards.some((standard) => standard.code === 'ISO_22000') ? (
                                <Link href="/iso-22000/reports" className="text-sm text-teal-800">
                                    {t('ui.dashboard.iso22000_reports')}
                                </Link>
                            ) : null}
                            {standards.some((standard) => standard.code === 'ISO_IEC_27001') ? (
                                <Link href="/iso-27001/reports" className="text-sm text-teal-800">
                                    {t('ui.dashboard.iso27001_reports')}
                                </Link>
                            ) : null}
                            {standards.length === 0 ? (
                                <p className="text-sm text-slate-500">{t('ui.dashboard.activate_reports')}</p>
                            ) : null}
                        </div>
                    </article>
                    <article className="border border-slate-200 bg-white px-5 py-5">
                        <h2 className="text-base font-semibold text-slate-900">{t('ui.dashboard.registers')}</h2>
                        <p className="mt-2 text-sm text-slate-600">{t('ui.dashboard.registers_help')}</p>
                        <div className="mt-4 flex flex-col gap-2">
                            {standards.some((standard) => standard.code === 'ISO_22000') ? (
                                <Link href="/iso-22000/registers" className="text-sm text-teal-800">
                                    {t('ui.dashboard.iso22000_registers')}
                                </Link>
                            ) : null}
                            {standards.some((standard) => standard.code === 'ISO_IEC_27001') ? (
                                <Link href="/iso-27001/registers" className="text-sm text-teal-800">
                                    {t('ui.dashboard.iso27001_registers')}
                                </Link>
                            ) : null}
                            {standards.length === 0 ? (
                                <p className="text-sm text-slate-500">{t('ui.dashboard.activate_registers')}</p>
                            ) : null}
                        </div>
                    </article>
                    <article className="border border-slate-200 bg-white px-5 py-5">
                        <h2 className="text-base font-semibold text-slate-900">{t('ui.dashboard.tasks')}</h2>
                        <p className="mt-2 text-sm text-slate-600">{t('ui.dashboard.tasks_help')}</p>
                        <Link href="/tasks" className="mt-4 inline-block text-sm text-teal-800">
                            {t('ui.dashboard.view_tasks')}
                        </Link>
                    </article>
                    <article className="border border-slate-200 bg-white px-5 py-5">
                        <h2 className="text-base font-semibold text-slate-900">{t('ui.dashboard.audits')}</h2>
                        <p className="mt-2 text-sm text-slate-600">{t('ui.dashboard.audits_help')}</p>
                        <div className="mt-4 flex flex-col gap-2">
                            {standards.some((standard) => standard.code === 'ISO_22000') ? (
                                <Link href="/iso-22000/audits" className="text-sm text-teal-800">
                                    {t('ui.dashboard.iso22000_audits')}
                                </Link>
                            ) : null}
                            {standards.some((standard) => standard.code === 'ISO_IEC_27001') ? (
                                <Link href="/iso-27001/audits" className="text-sm text-teal-800">
                                    {t('ui.dashboard.iso27001_audits')}
                                </Link>
                            ) : null}
                            {can.audit ? (
                                <Link href="/audits" className="text-sm text-teal-800">
                                    {t('ui.dashboard.view_audits')}
                                </Link>
                            ) : null}
                            {standards.length === 0 && !can.audit ? (
                                <p className="text-sm text-slate-500">{t('ui.dashboard.activate_audits')}</p>
                            ) : null}
                        </div>
                    </article>
                    <article className="border border-slate-200 bg-white px-5 py-5">
                        <h2 className="text-base font-semibold text-slate-900">{t('ui.dashboard.capa')}</h2>
                        <p className="mt-2 text-sm text-slate-600">{t('ui.dashboard.capa_help')}</p>
                        <div className="mt-4 flex flex-col gap-2">
                            {standards.some((standard) => standard.code === 'ISO_22000') ? (
                                <Link href="/iso-22000/capa" className="text-sm text-teal-800">
                                    {t('ui.dashboard.iso22000_capa')}
                                </Link>
                            ) : null}
                            {standards.some((standard) => standard.code === 'ISO_IEC_27001') ? (
                                <Link href="/iso-27001/capa" className="text-sm text-teal-800">
                                    {t('ui.dashboard.iso27001_capa')}
                                </Link>
                            ) : null}
                            {standards.length === 0 ? (
                                <p className="text-sm text-slate-500">{t('ui.dashboard.activate_capa')}</p>
                            ) : null}
                        </div>
                    </article>
                </section>
            </div>
        </AppLayout>
    );
}
