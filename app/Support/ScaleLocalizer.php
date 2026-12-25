<?php

namespace App\Support;

class ScaleLocalizer
{
    /**
     * @param  list<array{value?: mixed, label?: mixed}>|null  $scale
     * @return list<array{value: string, label: string}>
     */
    public static function localize(?array $scale, string $dictionaryPrefix, array $defaultLabels): array
    {
        $localized = [];

        foreach ($scale ?? [] as $option) {
            $value = (string) ($option['value'] ?? '');
            $stored = (string) ($option['label'] ?? $value);
            $localized[] = [
                'value' => $value,
                'label' => self::label($dictionaryPrefix, $value, $stored, $defaultLabels[$value] ?? []),
            ];
        }

        return $localized;
    }

    /**
     * @param  list<string>  $defaultLabels
     */
    public static function label(string $dictionaryPrefix, string $value, string $stored, array $defaultLabels): string
    {
        $translated = trans($dictionaryPrefix.'.'.$value);

        if ($translated === $dictionaryPrefix.'.'.$value) {
            return $stored;
        }

        if ($stored === '' || in_array($stored, $defaultLabels, true) || $stored === $translated) {
            return $translated;
        }

        return $stored;
    }

    public static function defaultText(?string $stored, string $translationKey, array $defaultTexts): ?string
    {
        if ($stored === null || $stored === '') {
            return $stored;
        }

        $translated = trans($translationKey);

        if ($translated === $translationKey) {
            return $stored;
        }

        return in_array($stored, $defaultTexts, true) ? $translated : $stored;
    }

    /**
     * @return array<string, list<string>>
     */
    public static function iso22000SeverityDefaults(): array
    {
        return [
            'negligible' => ['Negligible', 'Աննշան'],
            'minor' => ['Minor', 'Փոքր'],
            'moderate' => ['Moderate', 'Միջին'],
            'major' => ['Major', 'Էական'],
            'severe' => ['Severe', 'Ծանր'],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function iso22000LikelihoodDefaults(): array
    {
        return [
            'rare' => ['Rare', 'Հազվադեպ'],
            'unlikely' => ['Unlikely', 'Քիչ հավանական'],
            'possible' => ['Possible', 'Հնարավոր'],
            'likely' => ['Likely', 'Հավանական'],
            'almost_certain' => ['Almost certain', 'Գրեթե անխուսափելի'],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function iso27001LikelihoodDefaults(): array
    {
        return [
            '1' => ['1 · Rare', '1 · Հազվադեպ'],
            '2' => ['2 · Unlikely', '2 · Քիչ հավանական'],
            '3' => ['3 · Possible', '3 · Հնարավոր'],
            '4' => ['4 · Likely', '4 · Հավանական'],
            '5' => ['5 · Almost certain', '5 · Գրեթե անխուսափելի'],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function iso27001ConsequenceDefaults(): array
    {
        return [
            '1' => ['1 · Insignificant', '1 · Աննշան'],
            '2' => ['2 · Minor', '2 · Փոքր'],
            '3' => ['3 · Moderate', '3 · Միջին'],
            '4' => ['4 · Major', '4 · Էական'],
            '5' => ['5 · Severe', '5 · Ծանր'],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function iso27001CiaDefaults(): array
    {
        return [
            'low' => ['Low', 'Ցածր'],
            'medium' => ['Medium', 'Միջին'],
            'high' => ['High', 'Բարձր'],
        ];
    }
}
