<?php

namespace App\Support;

class Iso27001RegisterTemplateCatalog
{
    public static function templates(): array
    {
        return [
            self::template('ISMS-ASSET', 'Information Asset Inventory', 'Տեղեկատվական ակտիվների գույքագրում', 'Configurable asset inventory template based on ISO/IEC 27001:2022 and ISO/IEC 27002:2022 control guidance. Scope and classification remain organization-specific.', 'Կարգավորվող ձևանմուշ։ Շրջանակը և դասակարգումը որոշում է կազմակերպությունը։', [
                self::field('record_date', 'Ամսաթիվ', 'date', 1),
                self::field('asset_id', 'Ակտիվի համար', 'text', 2),
                self::field('asset_name', 'Ակտիվի անվանում', 'text', 3),
                self::field('asset_type', 'Ակտիվի տեսակ', 'dropdown', 4, true, [
                    'options' => [
                        self::option('information', 'Տեղեկատվություն'),
                        self::option('software', 'Ծրագրային ապահովում'),
                        self::option('hardware', 'Սարքավորում'),
                        self::option('service', 'Ծառայություն'),
                        self::option('people', 'Անձնակազմ'),
                        self::option('facility', 'Տարածք'),
                    ],
                ]),
                self::field('asset_owner', 'Ակտիվի սեփականատեր', 'text', 5),
                self::field('classification', 'Դասակարգում', 'dropdown', 6, true, [
                    'options' => [
                        self::option('public', 'Հանրային'),
                        self::option('internal', 'Ներքին'),
                        self::option('confidential', 'Գաղտնի'),
                        self::option('restricted', 'Սահմանափակ'),
                    ],
                ]),
                self::field('confidentiality_impact', 'Գաղտնիության ազդեցություն', 'dropdown', 7, true, ['options' => self::impactOptions()]),
                self::field('integrity_impact', 'Ամբողջականության ազդեցություն', 'dropdown', 8, true, ['options' => self::impactOptions()]),
                self::field('availability_impact', 'Հասանելիության ազդեցություն', 'dropdown', 9, true, ['options' => self::impactOptions()]),
                self::field('location', 'Տեղակայում', 'text', 10, false),
                self::field('review_date', 'Վերանայման ամսաթիվ', 'date', 11, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 12, false),
            ]),
            self::template('ISMS-RISK', 'Information Security Risk Assessment and Treatment', 'Տեղեկատվական անվտանգության ռիսկերի գնահատում և մշակում', 'Configurable risk template. Treatment and Statement of Applicability references are organization-specific.', 'Կարգավորվող ռիսկերի ձևանմուշ։ Կիրառելիության հայտարարությունը կազմակերպությանն է։', [
                self::field('record_date', 'Ամսաթիվ', 'date', 1),
                self::field('risk_id', 'Ռիսկի համար', 'text', 2),
                self::field('asset_reference', 'Ակտիվ', 'text', 3),
                self::field('threat', 'Սպառնալիք', 'text', 4),
                self::field('vulnerability', 'Խոցելիություն', 'text', 5),
                self::field('confidentiality_impact', 'Գաղտնիության ազդեցություն', 'dropdown', 6, true, ['options' => self::impactOptions()]),
                self::field('integrity_impact', 'Ամբողջականության ազդեցություն', 'dropdown', 7, true, ['options' => self::impactOptions()]),
                self::field('availability_impact', 'Հասանելիության ազդեցություն', 'dropdown', 8, true, ['options' => self::impactOptions()]),
                self::field('likelihood', 'Հավանականություն', 'dropdown', 9, true, ['options' => self::impactOptions()]),
                self::field('risk_level', 'Ռիսկի մակարդակ', 'text', 10),
                self::field('risk_owner', 'Ռիսկի սեփականատեր', 'text', 11),
                self::field('treatment_option', 'Մշակման տարբերակ', 'dropdown', 12, true, [
                    'options' => [
                        self::option('modify', 'Նվազեցնել'),
                        self::option('retain', 'Ընդունել'),
                        self::option('avoid', 'Խուսափել'),
                        self::option('share', 'Փոխանցել'),
                    ],
                ]),
                self::field('treatment_plan', 'Մշակման պլան', 'text', 13, false),
                self::field('soa_control_refs', 'Կիրառելիության հայտարարության վերահսկիչ միջոցներ', 'text', 14, false),
                self::field('review_date', 'Վերանայման ամսաթիվ', 'date', 15, false),
                self::field('outcome', 'Արդյունք', 'text', 16, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 17, false),
            ]),
            self::template('ISMS-ACCESS', 'User Access Rights Review', 'Օգտատերերի մուտքի իրավունքների վերանայում', 'Configurable access review template based on access-control guidance.', 'Կարգավորվող ձևանմուշ մուտքի իրավունքների վերանայման համար։', [
                self::field('review_date', 'Վերանայման ամսաթիվ', 'date', 1),
                self::field('user_identifier', 'Օգտատեր', 'text', 2),
                self::field('system_name', 'Համակարգ', 'text', 3),
                self::field('access_rights', 'Մուտքի իրավունքներ', 'text', 4),
                self::field('business_need', 'Գործարար անհրաժեշտություն', 'text', 5),
                self::field('still_required', 'Դեռ անհրաժեշտ է', 'yes_no', 6),
                self::field('action_taken', 'Ձեռնարկված գործողություն', 'text', 7, false),
                self::field('reviewer', 'Վերանայող', 'text', 8, false),
                self::field('outcome', 'Արդյունք', 'text', 9, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 10, false),
            ]),
            self::template('ISMS-INCIDENT', 'Information Security Incident Register', 'Տեղեկատվական անվտանգության միջադեպերի գրանցամատյան', 'Configurable incident register template.', 'Կարգավորվող միջադեպերի ձևանմուշ։', [
                self::field('occurred_at', 'Ամսաթիվ և ժամ', 'datetime', 1),
                self::field('incident_id', 'Միջադեպի համար', 'text', 2),
                self::field('description', 'Նկարագրություն', 'text', 3),
                self::field('classification', 'Դասակարգում', 'text', 4, false),
                self::field('confidentiality_impact', 'Գաղտնիության ազդեցություն', 'dropdown', 5, false, ['options' => self::impactOptions()]),
                self::field('integrity_impact', 'Ամբողջականության ազդեցություն', 'dropdown', 6, false, ['options' => self::impactOptions()]),
                self::field('availability_impact', 'Հասանելիության ազդեցություն', 'dropdown', 7, false, ['options' => self::impactOptions()]),
                self::field('severity', 'Լրջություն', 'dropdown', 8, true, ['options' => self::impactOptions()]),
                self::field('reported_by', 'Հաղորդող', 'text', 9, false),
                self::field('containment', 'Զսպում', 'text', 10, false),
                self::field('corrective_action', 'Ուղղիչ գործողություն', 'text', 11, false),
                self::field('lessons_learned', 'Դասեր', 'text', 12, false),
                self::field('outcome', 'Արդյունք', 'text', 13, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 14, false),
            ]),
            self::template('ISMS-BACKUP', 'Backup and Restoration Testing', 'Պահուստային պատճենում և վերականգնման փորձարկում', 'Configurable backup and restoration testing template.', 'Կարգավորվող ձևանմուշ պահուստային պատճենման համար։', [
                self::field('record_date', 'Ամսաթիվ', 'date', 1),
                self::field('system_name', 'Համակարգ', 'text', 2),
                self::field('backup_type', 'Պահուստային պատճենման տեսակ', 'dropdown', 3, true, [
                    'options' => [
                        self::option('full', 'Լրիվ'),
                        self::option('incremental', 'Աճող'),
                        self::option('differential', 'Տարբերակային'),
                    ],
                ]),
                self::field('restoration_tested', 'Վերականգնումը փորձարկվել է', 'yes_no', 4),
                self::field('result', 'Արդյունք', 'text', 5),
                self::field('issues', 'Խնդիրներ', 'text', 6, false),
                self::field('next_test_date', 'Հաջորդ փորձարկման ամսաթիվ', 'date', 7, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 8, false),
            ]),
            self::template('ISMS-SUPPLIER', 'Supplier Information Security Assessment', 'Մատակարարի տեղեկատվական անվտանգության գնահատում', 'Configurable supplier security assessment template.', 'Կարգավորվող ձևանմուշ մատակարարների գնահատման համար։', [
                self::field('assessment_date', 'Գնահատման ամսաթիվ', 'date', 1),
                self::field('supplier_name', 'Մատակարար', 'text', 2),
                self::field('service_description', 'Ծառայություն', 'text', 3),
                self::field('security_requirements', 'Անվտանգության պահանջներ', 'text', 4),
                self::field('assessment_outcome', 'Գնահատման արդյունք', 'text', 5),
                self::field('residual_risk', 'Մնացորդային ռիսկ', 'text', 6, false),
                self::field('review_date', 'Վերանայման ամսաթիվ', 'date', 7, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 8, false),
            ]),
            self::template('ISMS-AWARE', 'Information Security Awareness and Training', 'Տեղեկատվական անվտանգության իրազեկում և ուսուցում', 'Configurable awareness and training template.', 'Կարգավորվող ձևանմուշ իրազեկման և ուսուցման համար։', [
                self::field('record_date', 'Ամսաթիվ', 'date', 1),
                self::field('employee_name', 'Աշխատակից', 'text', 2),
                self::field('topic', 'Թեմա', 'text', 3),
                self::field('delivery_method', 'Անցկացման ձև', 'dropdown', 4, false, [
                    'options' => [
                        self::option('classroom', 'Լսարան'),
                        self::option('online', 'Առցանց'),
                        self::option('briefing', 'Հրահանգավորում'),
                    ],
                ]),
                self::field('completed', 'Ավարտված է', 'yes_no', 5),
                self::field('assessment_result', 'Գնահատման արդյունք', 'text', 6, false),
                self::field('next_due_date', 'Հաջորդ ժամկետ', 'date', 7, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 8, false),
            ]),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $fields
     * @return array<string, mixed>
     */
    private static function template(
        string $code,
        string $name,
        string $nameHy,
        string $description,
        string $descriptionHy,
        array $fields,
    ): array {
        return [
            'code' => $code,
            'name' => $name,
            'name_hy' => $nameHy,
            'description' => $description,
            'description_hy' => $descriptionHy,
            'status' => 'available',
            'is_mandatory' => false,
            'schema' => [
                'fields' => $fields,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private static function field(
        string $key,
        string $labelHy,
        string $type,
        int $order,
        bool $required = true,
        array $extra = [],
    ): array {
        return array_merge([
            'key' => $key,
            'label_hy' => $labelHy,
            'label_en' => $key,
            'type' => $type,
            'required' => $required,
            'order' => $order,
            'unit' => null,
            'options' => [],
            'help_hy' => null,
            'validation' => [],
        ], $extra);
    }

    /**
     * @return array{value: string, label_hy: string}
     */
    private static function option(string $value, string $labelHy): array
    {
        return [
            'value' => $value,
            'label_hy' => $labelHy,
        ];
    }

    /**
     * @return list<array{value: string, label_hy: string}>
     */
    private static function impactOptions(): array
    {
        return [
            self::option('low', 'Ցածր'),
            self::option('medium', 'Միջին'),
            self::option('high', 'Բարձր'),
        ];
    }
}
