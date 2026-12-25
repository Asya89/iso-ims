import { useState, type ReactNode } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import type { SharedPageProps } from '@/types';

type AppLayoutProps = {
    children: ReactNode;
};

type NavItem = {
    href: string;
    label: string;
};

export default function AppLayout({ children }: AppLayoutProps) {
    const { name, auth } = usePage<SharedPageProps>().props;
    const currentUrl = usePage().url;
    const [menuOpen, setMenuOpen] = useState(false);
    const inWorkspace = Boolean(auth.user && auth.organization);

    const navItems: NavItem[] = [
        { href: '/dashboard', label: 'Dashboard' },
        { href: '/modules', label: 'ISO Modules' },
        { href: '/documents', label: 'Documents' },
        { href: '/tasks', label: 'Tasks' },
    ];

    if (auth.modules.some((module) => module.code === 'ISO_22000')) {
        navItems.push({ href: '/iso-22000/registers', label: 'ISO 22000 Registers' });
        navItems.push({ href: '/iso-22000/hazards', label: 'ISO 22000 Hazards' });
        navItems.push({ href: '/iso-22000/audits', label: 'ISO 22000 Audits' });
        navItems.push({ href: '/iso-22000/capa', label: 'ISO 22000 CAPA' });
    }

    if (auth.modules.some((module) => module.code === 'ISO_IEC_27001')) {
        navItems.push({ href: '/iso-27001/registers', label: 'ISO/IEC 27001 Registers' });
        navItems.push({ href: '/iso-27001/risks', label: 'ISO/IEC 27001 Risks' });
        navItems.push({ href: '/iso-27001/audits', label: 'ISO/IEC 27001 Audits' });
        navItems.push({ href: '/iso-27001/capa', label: 'ISO/IEC 27001 CAPA' });
    }

    if (auth.can?.audit) {
        navItems.push({ href: '/audits', label: 'Audits' });
    }

    if (auth.can?.settings) {
        navItems.push({ href: '/settings', label: 'Settings' });
    }

    function isActive(href: string): boolean {
        return currentUrl === href || currentUrl.startsWith(`${href}/`);
    }

    const sidebar = (
        <div className="flex h-full flex-col bg-slate-900 text-slate-100">
            <div className="border-b border-slate-700 px-5 py-5">
                <p className="text-[11px] font-semibold tracking-[0.22em] text-teal-300 uppercase">ISO IMS</p>
                <p className="mt-2 text-sm font-semibold text-white">{auth.organization?.name}</p>
                {auth.role ? <p className="mt-1 text-xs tracking-wide text-slate-400 uppercase">{auth.role}</p> : null}
            </div>

            <nav className="flex-1 space-y-1 px-3 py-4">
                {navItems.map((item) => (
                    <Link
                        key={item.href}
                        href={item.href}
                        className={`block rounded-md px-3 py-2 text-sm ${
                            isActive(item.href) ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                        }`}
                        onClick={() => setMenuOpen(false)}
                    >
                        {item.label}
                    </Link>
                ))}

                {auth.modules.length > 0 ? (
                    <div className="pt-4">
                        <p className="px-3 pb-2 text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">
                            Active modules
                        </p>
                        {auth.modules.map((module) => (
                            <Link
                                key={module.code}
                                href={`/modules/${module.code}`}
                                className={`block rounded-md px-3 py-2 text-sm ${
                                    currentUrl === `/modules/${module.code}`
                                        ? 'bg-slate-800 text-white'
                                        : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                                }`}
                                onClick={() => setMenuOpen(false)}
                            >
                                {module.name}
                            </Link>
                        ))}
                    </div>
                ) : null}
            </nav>
        </div>
    );

    return (
        <div className="min-h-screen bg-slate-100 text-slate-900">
            {inWorkspace ? (
                <div className="lg:flex">
                    <aside className="hidden w-64 shrink-0 lg:block">{sidebar}</aside>

                    {menuOpen ? (
                        <div className="fixed inset-0 z-40 lg:hidden">
                            <button
                                type="button"
                                className="absolute inset-0 bg-slate-900/50"
                                aria-label="Close navigation"
                                onClick={() => setMenuOpen(false)}
                            />
                            <aside className="relative z-50 h-full w-64">{sidebar}</aside>
                        </div>
                    ) : null}

                    <div className="flex min-h-screen min-w-0 flex-1 flex-col">
                        <header className="border-b border-slate-200 bg-white">
                            <div className="flex items-center justify-between gap-4 px-4 py-3 sm:px-6">
                                <div className="flex items-center gap-3">
                                    <button
                                        type="button"
                                        className="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700 lg:hidden"
                                        onClick={() => setMenuOpen(true)}
                                    >
                                        Menu
                                    </button>
                                    <div>
                                        <p className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">
                                            {name}
                                        </p>
                                        <p className="text-sm font-semibold text-slate-900">{auth.organization?.name}</p>
                                    </div>
                                </div>

                                <div className="flex items-center gap-3 text-sm">
                                    <Link href="/notifications" className="text-teal-800">
                                        Notifications
                                        {auth.unreadNotifications > 0 ? ` (${auth.unreadNotifications})` : ''}
                                    </Link>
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
                            </div>
                        </header>

                        <main className="flex-1 px-4 py-6 sm:px-6 lg:px-8">{children}</main>
                    </div>
                </div>
            ) : (
                <>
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
                    </header>

                    <main className="mx-auto max-w-6xl px-6 py-10">{children}</main>
                </>
            )}
        </div>
    );
}
