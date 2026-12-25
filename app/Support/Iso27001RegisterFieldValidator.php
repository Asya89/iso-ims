<?php

namespace App\Support;

use App\Enums\Iso27001\RegisterFieldType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Iso27001RegisterFieldValidator
{
    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $input
     * @param  array<string, UploadedFile|null>  $files
     * @return array<string, mixed>
     */
    public function validate(array $schema, array $input, array $files, bool $requireRequired): array
    {
        $rules = [];
        $attributes = [];

        foreach (app(Iso27001RegisterSchema::class)->fields($schema) as $field) {
            $key = $field['key'];
            $type = RegisterFieldType::from($field['type']);
            $required = $requireRequired && ! empty($field['required']);
            $prefix = $required ? ['required'] : ['nullable'];
            $attributes['fields.'.$key] = app(Iso27001RegisterLocalizer::class)->fieldLabel($field);

            $rules['fields.'.$key] = match ($type) {
                RegisterFieldType::Text => [...$prefix, 'string', 'max:5000'],
                RegisterFieldType::Number => [...$prefix, 'numeric'],
                RegisterFieldType::Date => [...$prefix, 'date'],
                RegisterFieldType::Time => [...$prefix, 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
                RegisterFieldType::Datetime => [...$prefix, 'date'],
                RegisterFieldType::Dropdown => [...$prefix, 'string', Rule::in(collect($field['options'] ?? [])->pluck('value')->all())],
                RegisterFieldType::Checkbox => [...$prefix, 'array'],
                RegisterFieldType::YesNo => [...$prefix, Rule::in(['yes', 'no', true, false, 1, 0, '1', '0'])],
                RegisterFieldType::File => ['nullable'],
                RegisterFieldType::Measurement => [...$prefix, 'array'],
            };

            if ($type === RegisterFieldType::Checkbox) {
                $rules['fields.'.$key.'.*'] = ['string', Rule::in(collect($field['options'] ?? [])->pluck('value')->all() ?: ['1'])];
            }

            if ($type === RegisterFieldType::Measurement) {
                $rules['fields.'.$key.'.value'] = [...$prefix, 'numeric'];
                $rules['fields.'.$key.'.unit'] = ['nullable', 'string', 'max:32'];
            }

            if ($type === RegisterFieldType::File) {
                $hasExisting = ! empty($input[$key]['attachment_id'] ?? null);
                $fileRequired = $required && ! $hasExisting;
                $rules['files.'.$key] = [
                    $fileRequired ? 'required' : 'nullable',
                    'file',
                    'max:'.Iso27001RegisterStorage::MAX_KILOBYTES,
                    'mimes:'.implode(',', Iso27001RegisterStorage::allowedExtensions()),
                ];
            }
        }

        $validator = Validator::make(
            ['fields' => $input, 'files' => $files],
            $rules,
            [],
            $attributes,
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $this->normalize($schema, $input, $requireRequired);
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function normalize(array $schema, array $input, bool $requireRequired): array
    {
        $normalized = [];

        foreach (app(Iso27001RegisterSchema::class)->fields($schema) as $field) {
            $key = $field['key'];
            $type = RegisterFieldType::from($field['type']);
            $value = $input[$key] ?? null;

            if ($type === RegisterFieldType::File) {
                $normalized[$key] = is_array($value) ? $value : null;

                continue;
            }

            if ($value === null || $value === '') {
                if ($requireRequired && ! empty($field['required'])) {
                    continue;
                }

                $normalized[$key] = null;

                continue;
            }

            $normalized[$key] = match ($type) {
                RegisterFieldType::Number => $value + 0,
                RegisterFieldType::YesNo => in_array($value, ['yes', true, 1, '1'], true) ? 'yes' : 'no',
                RegisterFieldType::Checkbox => array_values((array) $value),
                RegisterFieldType::Measurement => [
                    'value' => ($value['value'] ?? null) === null || ($value['value'] ?? '') === '' ? null : ($value['value'] + 0),
                    'unit' => $value['unit'] ?? ($field['unit'] ?? null),
                ],
                default => $value,
            };
        }

        return $normalized;
    }
}
