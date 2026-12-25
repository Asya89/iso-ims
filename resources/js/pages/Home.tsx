import { Head } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';

type HomeProps = {
    appName: string;
};

export default function Home({ appName }: HomeProps) {
    return (
        <AppLayout>
            <Head title="Home" />

            <section className="rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
                <p className="text-sm font-medium tracking-wide text-teal-800 uppercase">
                    Project foundation
                </p>
                <h2 className="mt-2 text-3xl font-semibold text-slate-900">{appName}</h2>
                <p className="mt-4 max-w-2xl text-base leading-7 text-slate-600">
                    Integrated Management System and Compliance Automation Platform.
                    This application is structured for multiple organizations, ISO
                    standards, shared modules, role-based access control, and future
                    API integrations.
                </p>
            </section>
        </AppLayout>
    );
}
