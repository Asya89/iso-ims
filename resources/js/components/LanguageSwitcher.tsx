import { useEffect } from 'react';
import { router, usePage } from '@inertiajs/react';
import { useI18n } from '@/i18n';
import type { SharedPageProps } from '@/types';

export default function LanguageSwitcher() {
    const { locale } = usePage<SharedPageProps>().props;
    const { t } = useI18n();

    useEffect(() => {
        document.documentElement.lang = locale;
    }, [locale]);

    function switchTo(nextLocale: 'hy' | 'en') {
        if (nextLocale === locale) {
            return;
        }

        router.post(
            '/locale',
            { locale: nextLocale },
            {
                preserveState: true,
                preserveScroll: true,
            },
        );
    }

    return (
        <div className="flex items-center gap-1" role="group" aria-label={t('ui.language.switch')}>
            <button
                type="button"
                className={`rounded-md px-2 py-1 text-xs font-semibold ${
                    locale === 'hy' ? 'bg-teal-800 text-white' : 'border border-slate-300 text-slate-700'
                }`}
                onClick={() => switchTo('hy')}
            >
                ՀԱՅ
            </button>
            <button
                type="button"
                className={`rounded-md px-2 py-1 text-xs font-semibold ${
                    locale === 'en' ? 'bg-teal-800 text-white' : 'border border-slate-300 text-slate-700'
                }`}
                onClick={() => switchTo('en')}
            >
                EN
            </button>
        </div>
    );
}
