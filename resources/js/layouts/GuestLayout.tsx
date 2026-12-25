import type { ReactNode } from 'react';
import { Link, usePage } from '@inertiajs/react';
import LanguageSwitcher from '@/components/LanguageSwitcher';
import type { SharedPageProps } from '@/types';

type GuestLayoutProps = {
    children: ReactNode;
    title: string;
};

export default function GuestLayout({ children, title }: GuestLayoutProps) {
    const { name } = usePage<SharedPageProps>().props;

    return (
        <div className="min-h-screen bg-slate-50 text-slate-900">
            <header className="border-b border-slate-200 bg-white">
                <div className="mx-auto flex max-w-md items-center justify-between px-6 py-4">
                    <Link href="/" className="text-lg font-semibold text-slate-900">
                        {name}
                    </Link>
                    <div className="flex items-center gap-3">
                        <p className="text-sm text-slate-500">{title}</p>
                        <LanguageSwitcher />
                    </div>
                </div>
            </header>
            <main className="mx-auto max-w-md px-6 py-10">{children}</main>
        </div>
    );
}
