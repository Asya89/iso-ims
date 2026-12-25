import { Head } from '@inertiajs/react';
import { useI18n } from '@/i18n';
import AppLayout from '@/layouts/AppLayout';

type ShowProps = {
    organization: {
        id: number;
        name: string;
        slug: string;
    };
    role: string;
    standards: Array<{
        id: number;
        code: string;
        name: string;
        title: string;
    }>;
};

export default function Show({ organization, role, standards }: ShowProps) {
    const { t } = useI18n();
    const roleKey = `ui.roles.${role}`;
    const roleLabel = t(roleKey) === roleKey ? role : t(roleKey);

    return (
        <AppLayout>
            <Head title={organization.name} />

            <section className="rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
                <p className="text-sm font-medium tracking-wide text-teal-800 uppercase">{roleLabel}</p>
                <h1 className="mt-2 text-3xl font-semibold">{organization.name}</h1>
                <p className="mt-4 text-sm text-slate-600">
                    {t('ui.org.active_standards', { count: standards.length })}
                </p>
            </section>
        </AppLayout>
    );
}
