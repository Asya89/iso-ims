import type { ReactNode } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import type { SharedPageProps } from '@/types';

type AppLayoutProps = {
    children: ReactNode;
};

export default function AppLayout({ children }: AppLayoutProps) {
    const { name, auth } = usePage<SharedPageProps>().props;

    return (
        <div className="min-h-screen bg-slate-50 text-slate-900">
            <header className="border-b border-slate-200 bg-white">
                <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-6 py-4">
                    <div>
                        <p className="text-xs font-semibold tracking-[0.2em] text-teal-800 uppercase">
                            Compliance platform
                        </p>
                        <Link href="/" className="text-xl font-semibold text-slate-900">
                            {name}
                        </Link>
                    </div>

                    {auth.user ? (
                        <div className="flex items-center gap-3 text-sm">
                            {auth.organization ? (
                                <Link href="/dashboard" className="hidden text-slate-600 sm:block">
                                    {auth.organization.name}
                                    {auth.role ? ` · ${auth.role}` : ''}
                                </Link>
                            ) : null}
                            <Link href="/organizations" className="text-teal-800">
                                Organizations
                            </Link>
                            <button
                                type="button"
                                className="rounded-md border border-slate-300 px-3 py-1.5 text-slate-700"
                                onClick={() => router.post('/logout')}
                            >
                                Log out
                            </button>
                        </div>
                    ) : (
                        <div className="flex items-center gap-3 text-sm">
                            <Link href="/login" className="text-teal-800">
                                Log in
                            </Link>
                            <Link href="/register" className="rounded-md bg-teal-800 px-3 py-1.5 text-white">
                                Register
                            </Link>
                        </div>
                    )}
                </div>

                {auth.user && auth.organization ? (
                    <nav className="border-t border-slate-100">
                        <div className="mx-auto flex max-w-6xl flex-wrap items-center gap-4 px-6 py-3 text-sm">
                            <Link href="/dashboard" className="text-slate-700">
                                Dashboard
                            </Link>
                            <Link href="/modules" className="text-slate-700">
                                Modules
                            </Link>
                            {auth.modules.map((module) => (
                                <Link key={module.code} href={`/modules/${module.code}`} className="text-teal-800">
                                    {module.name}
                                </Link>
                            ))}
                        </div>
                    </nav>
                ) : null}
            </header>

            <main className="mx-auto max-w-6xl px-6 py-10">{children}</main>
        </div>
    );
}
