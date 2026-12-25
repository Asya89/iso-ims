<?php

namespace App\Support;

class Locale
{
    public const DEFAULT = 'hy';

    /**
     * @return list<string>
     */
    public static function supported(): array
    {
        return ['hy', 'en'];
    }

    public static function isSupported(?string $locale): bool
    {
        return is_string($locale) && in_array($locale, self::supported(), true);
    }

    public static function normalize(?string $locale): string
    {
        return self::isSupported($locale) ? $locale : self::DEFAULT;
    }

    public static function current(): string
    {
        return self::normalize(app()->getLocale());
    }

    public static function isArmenian(): bool
    {
        return self::current() === 'hy';
    }

    public static function pick(?string $english, ?string $armenian): string
    {
        if (self::isArmenian()) {
            return (string) ($armenian ?: $english ?: '');
        }

        return (string) ($english ?: $armenian ?: '');
    }
}
