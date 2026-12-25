import type { ReactNode } from 'react';
import { usePage } from '@inertiajs/react';
import type { SharedPageProps } from '@/types';

type AppLayoutProps = {
    children: ReactNode;
};

export default function AppLayout({ children }: AppLayoutProps) {
    const { name } = usePage<SharedPageProps>().props;

    return (
        <div className="min-h-screen bg-slate-50 text-slate-900">
            <header className="border-b border-slate-200 bg-white">
                <div className="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
                    <div>
                        <p className="text-xs font-semibold tracking-[0.2em] text-teal-800 uppercase">
                            Compliance platform
                        </p>
                        <h1 className="text-xl font-semibold text-slate-900">{name}</h1>
                    </div>
                    <p className="hidden text-sm text-slate-500 sm:block">
                        Integrated Management System
                    </p>
                </div>
            </header>

            <main className="mx-auto max-w-6xl px-6 py-10">{children}</main>

            <footer className="border-t border-slate-200 bg-white">
                <div className="mx-auto max-w-6xl px-6 py-4 text-sm text-slate-500">
                    ISO IMS foundation. Management-standard modules are not implemented yet.
                </div>
            </footer>
        </div>
    );
}
