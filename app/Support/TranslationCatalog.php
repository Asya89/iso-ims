<?php

namespace App\Support;

class TranslationCatalog
{
    /**
     * @return array<string, mixed>
     */
    public static function shared(): array
    {
        return [
            'ui' => trans('ui'),
            'iso22000' => trans('iso22000'),
            'iso27001' => trans('iso27001'),
        ];
    }

    /**
     * @return list<string>
     */
    public static function missingKeys(): array
    {
        $missing = [];

        foreach (['ui', 'iso22000', 'iso27001'] as $group) {
            $english = self::flatten(trans($group, [], 'en'));
            $armenian = self::flatten(trans($group, [], 'hy'));

            foreach (array_keys($english) as $key) {
                if (! array_key_exists($key, $armenian) || $armenian[$key] === '' || $armenian[$key] === $group.'.'.$key) {
                    $missing[] = 'hy.'.$group.'.'.$key;
                }
            }

            foreach (array_keys($armenian) as $key) {
                if (! array_key_exists($key, $english) || $english[$key] === '' || $english[$key] === $group.'.'.$key) {
                    $missing[] = 'en.'.$group.'.'.$key;
                }
            }
        }

        return $missing;
    }

    /**
     * @param  array<string, mixed>  $items
     * @return array<string, string>
     */
    public static function flatten(array $items, string $prefix = ''): array
    {
        $flat = [];

        foreach ($items as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;

            if (is_array($value)) {
                $flat += self::flatten($value, $path);
                continue;
            }

            $flat[$path] = (string) $value;
        }

        return $flat;
    }
}
