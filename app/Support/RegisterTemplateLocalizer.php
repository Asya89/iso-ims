<?php

namespace App\Support;

class RegisterTemplateLocalizer
{
    public static function name(string $module, ?string $code, ?string $english, ?string $armenian): string
    {
        return Locale::pick(
            self::englishName($module, $code, $english),
            self::armenianName($module, $code, $english, $armenian),
        );
    }

    public static function englishName(string $module, ?string $code, ?string $english): string
    {
        return $english ?: (string) $code;
    }

    public static function armenianName(string $module, ?string $code, ?string $english, ?string $armenian): string
    {
        $translated = self::translated($module, $code, 'name', 'hy');

        if ($translated === null) {
            return $armenian ?: ($english ?: (string) $code);
        }

        if (self::isCatalogText($module, $code, $english, $armenian, 'name')) {
            return $translated;
        }

        return $armenian ?: ($english ?: (string) $code);
    }

    public static function description(string $module, ?string $code, ?string $english, ?string $armenian): ?string
    {
        $picked = Locale::pick(
            $english,
            self::armenianDescription($module, $code, $english, $armenian),
        );

        return $picked !== '' ? $picked : null;
    }

    public static function armenianDescription(string $module, ?string $code, ?string $english, ?string $armenian): ?string
    {
        $translated = self::translated($module, $code, 'description', 'hy');

        if ($translated !== null && self::isCatalogText($module, $code, $english, $armenian, 'description')) {
            return $translated;
        }

        return $armenian ?: $english;
    }

    private static function translated(string $module, ?string $code, string $field, string $locale): ?string
    {
        if ($code === null || $code === '') {
            return null;
        }

        $key = $module.'.templates.'.$code.'.'.$field;
        $translated = trans($key, [], $locale);

        return $translated === $key ? null : $translated;
    }

    private static function isCatalogText(
        string $module,
        ?string $code,
        ?string $english,
        ?string $stored,
        string $field,
    ): bool {
        if ($stored === null || $stored === '') {
            return true;
        }

        $candidates = array_filter([
            $english,
            self::translated($module, $code, $field, 'en'),
            self::translated($module, $code, $field, 'hy'),
            ...self::legacy($module, $code, $field),
        ]);

        return in_array($stored, $candidates, true);
    }

    /**
     * @return list<string>
     */
    private static function legacy(string $module, ?string $code, string $field): array
    {
        return match ([$module, $code, $field]) {
            ['iso22000', 'CCP-THERMAL', 'name'] => [
                'Ջերմային մշակման ԿԿԿ մոնիթորինգի գրանցամատյան',
            ],
            ['iso27001', 'ISMS-RISK', 'description'] => [
                'Կարգավորվող ռիսկերի ձևանմուշ։ Կիրառելիության հայտարարագիրը կազմակերպությանն է։',
            ],
            default => [],
        };
    }
}
