import { usePage } from '@inertiajs/react';
import type { SharedPageProps } from '@/types';

type Dictionary = Record<string, unknown>;

function lookup(dictionary: Dictionary, key: string): string | undefined {
    const value = key.split('.').reduce<unknown>((current, part) => {
        if (current && typeof current === 'object' && part in (current as Dictionary)) {
            return (current as Dictionary)[part];
        }

        return undefined;
    }, dictionary);

    return typeof value === 'string' ? value : undefined;
}

function interpolate(template: string, replace?: Record<string, string | number>): string {
    if (!replace) {
        return template;
    }

    return Object.entries(replace).reduce(
        (text, [name, value]) => text.replaceAll(`:${name}`, String(value)),
        template,
    );
}

export function useI18n() {
    const { locale, translations } = usePage<SharedPageProps>().props;

    function t(key: string, replace?: Record<string, string | number>): string {
        const value = lookup((translations ?? {}) as Dictionary, key);

        return interpolate(value ?? key, replace);
    }

    function localized(english?: string | null, armenian?: string | null): string {
        if (locale === 'hy') {
            return armenian || english || '';
        }

        return english || armenian || '';
    }

    function statusLabel(status?: string | null): string {
        if (!status) {
            return '';
        }

        const key = `ui.status.${status}`;
        const value = t(key);

        return value === key ? status.replaceAll('_', ' ') : value;
    }

    function standardOfficial(code?: string | null, fallback?: string | null): string {
        const key = code === 'ISO_22000'
            ? 'ui.common.iso_22000_official'
            : code === 'ISO_IEC_27001'
                ? 'ui.common.iso_iec_27001_official'
                : '';
        if (!key) {
            return fallback ?? '';
        }

        const value = t(key);

        return value === key ? (fallback ?? '') : value;
    }

    function standardArmenianTitle(code?: string | null): string | null {
        if (locale !== 'hy') {
            return null;
        }

        const key = code === 'ISO_22000'
            ? 'ui.common.iso_22000_title'
            : code === 'ISO_IEC_27001'
                ? 'ui.common.iso_iec_27001_title'
                : '';
        if (!key) {
            return null;
        }

        const value = t(key);

        return value === key ? null : value;
    }

    return { t, locale, localized, statusLabel, standardOfficial, standardArmenianTitle };
}
