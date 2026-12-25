<?php

namespace App\Support;

class Iso22000RegisterLocalizer
{
    /**
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public function localize(array $schema): array
    {
        $fields = [];

        foreach ($schema['fields'] ?? [] as $field) {
            $fields[] = $this->localizeField($field);
        }

        $schema['fields'] = $fields;

        return $schema;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    public function localizeField(array $field): array
    {
        $key = (string) ($field['key'] ?? '');
        $field['label_en'] = $this->label($key, 'en', $field['label_en'] ?? $key);
        $field['label_hy'] = $this->label($key, 'hy', $field['label_hy'] ?? $key);
        $field['label'] = Locale::pick($field['label_en'], $field['label_hy']);
        $field['help_en'] = $this->help($key, 'en', $field['help_en'] ?? null);
        $field['help_hy'] = $this->help($key, 'hy', $field['help_hy'] ?? null);
        $field['help'] = Locale::pick($field['help_en'], $field['help_hy']);

        $options = [];
        foreach ($field['options'] ?? [] as $option) {
            $value = (string) ($option['value'] ?? '');
            $option['label_en'] = $this->option($value, 'en', $option['label_en'] ?? $option['label_hy'] ?? $value);
            $option['label_hy'] = $this->option($value, 'hy', $option['label_hy'] ?? $value);
            $option['label'] = Locale::pick($option['label_en'], $option['label_hy']);
            $options[] = $option;
        }
        $field['options'] = $options;

        return $field;
    }

    public function fieldLabel(array $field): string
    {
        return $this->localizeField($field)['label'];
    }

    private function label(string $key, string $locale, mixed $fallback): string
    {
        $translated = trans('iso22000.fields.'.$key, [], $locale);

        return $translated === 'iso22000.fields.'.$key ? (string) $fallback : $translated;
    }

    private function option(string $value, string $locale, mixed $fallback): string
    {
        $translated = trans('iso22000.options.'.$value, [], $locale);

        return $translated === 'iso22000.options.'.$value ? (string) $fallback : $translated;
    }

    private function help(string $key, string $locale, mixed $fallback): ?string
    {
        $translated = trans('iso22000.help.'.$key, [], $locale);

        if ($translated !== 'iso22000.help.'.$key) {
            return $translated;
        }

        return $fallback !== null && $fallback !== '' ? (string) $fallback : null;
    }
}
