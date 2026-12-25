<?php

namespace App\Support;

class Iso22000RegisterTemplateCatalog
{
    public static function templates(): array
    {
        return [
            self::template('PRP-03-01', 'Pest Control Monitoring Register', 'Վնասատուների դեմ պայքարի մոնիթորինգի գրանցամատյան', 'Configurable pest-control monitoring template based on PRP practice. Not claimed as universally mandatory.', 'Կարգավորվող ձևանմուշ։ Պարտադիր չէ բոլոր կազմակերպությունների համար։', [
                self::field('record_date', 'Ամսաթիվ', 'date', 1),
                self::field('shift_number', 'Հերթափոխի համար', 'text', 2),
                self::field('trap_id', 'Թակարդի համար / ID', 'text', 3),
                self::field('trap_type', 'Թակարդի տեսակ', 'dropdown', 4, true, [
                    'options' => [
                        self::option('outdoor_bait', 'Արտաքին խայծ'),
                        self::option('indoor_trap', 'Ներքին թակարդ'),
                        self::option('uv_lamp', 'ՈւՄ լամպ'),
                    ],
                ]),
                self::field('location', 'Տեղակայում / արտադրական տարածք', 'text', 5),
                self::field('pest_activity', 'Վնասատուի ակտիվություն / հայտնաբերված վնասատու', 'text', 6),
                self::field('trap_bait_condition', 'Թակարդի և խայծի վիճակ', 'text', 7),
                self::field('action_taken', 'Ձեռնարկված գործողություն', 'dropdown', 8, true, [
                    'options' => [
                        self::option('replacement', 'Փոխարինում'),
                        self::option('cleaning', 'Մաքրում'),
                        self::option('disinfection', 'Ախտահանում'),
                        self::option('other', 'Այլ'),
                    ],
                ]),
                self::field('confirmation', 'Հաստատում (նույնականացված օգտատիրոջ հաստատում, ոչ էլեկտրոնային ստորագրություն)', 'yes_no', 9),
                self::field('service_provider', 'Ծառայություն մատուցող', 'text', 10, false),
                self::field('inspection_report_reference', 'Ստուգման հաշվետվության հղում', 'text', 11, false),
                self::field('follow_up_date', 'Հետագա ստուգման ամսաթիվ', 'date', 12, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 13, false),
            ]),
            self::template('CCP-THERMAL', 'Thermal Processing Monitoring Register', 'Ջերմային մշակման հսկման կրիտիկական կետի (CCP) մոնիթորինգի գրանցամատյան', 'Configurable CCP monitoring template. Critical limits must be set and validated by the organization for the actual process. Example limits from a supplied record are not universal defaults.', 'Կրիտիկական սահմանները պետք է սահմանի և վավերացնի կազմակերպությունը իրական գործընթացի համար։', [
                self::field('monitored_at', 'Ամսաթիվ և ժամ', 'datetime', 1),
                self::field('ccp_number_name', 'Հսկման կրիտիկական կետի (CCP) համար և անվանում', 'text', 2),
                self::field('controlled_hazard', 'Վերահսկվող վտանգ', 'text', 3),
                self::field('critical_limits', 'Կրիտիկական սահմաններ', 'text', 4, true, [
                    'help_hy' => 'Սահմանեք կազմակերպության իրական գործընթացի վավերացված սահմանները։ Նախնական արժեք չի տրվում։',
                ]),
                self::field('actual_result', 'Փաստացի մոնիթորինգի արդյունք', 'text', 5),
                self::field('temperature', 'Ջերմաստիճան', 'measurement', 6, true, ['unit' => '°C']),
                self::field('holding_duration', 'Մշակման / պահման տևողություն', 'measurement', 7, true, ['unit' => 's']),
                self::field('deviation_detected', 'Շեղում հայտնաբերվել է', 'yes_no', 8),
                self::field('corrective_action', 'Ուղղիչ գործողություն', 'text', 9, false),
                self::field('review_verification', 'Վերանայում / ստուգում', 'text', 10),
                self::field('product_name', 'Արտադրանքի անվանում', 'text', 11, false),
                self::field('batch_number', 'Խմբաքանակի համար', 'text', 12, false),
                self::field('production_line', 'Արտադրական գիծ', 'text', 13, false),
                self::field('measuring_device_id', 'Չափիչ սարքի համար', 'text', 14, false),
                self::field('affected_product_disposition', 'Տուժած արտադրանքի տնօրինում', 'text', 15, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 16, false),
            ]),
            self::template('PRP-CLEAN', 'Cleaning and Disinfection Monitoring', 'Մաքրման և ախտահանման մոնիթորինգ', 'Configurable hygiene monitoring template based on Codex food hygiene practice.', 'Կարգավորվող ձևանմուշ՝ Codex սննդի հիգիենայի մոտեցմամբ։', [
                self::field('record_date', 'Ամսաթիվ', 'date', 1),
                self::field('record_time', 'Ժամ', 'time', 2),
                self::field('area_or_equipment', 'Տարածք կամ սարքավորում', 'text', 3),
                self::field('cleaning_method', 'Մաքրման / ախտահանման մեթոդ', 'text', 4),
                self::field('chemical_name', 'Քիմիական միջոց', 'text', 5, false),
                self::field('concentration', 'Խտություն', 'measurement', 6, false, ['unit' => '%']),
                self::field('contact_time', 'Կոնտակտի տևողություն', 'measurement', 7, false, ['unit' => 'min']),
                self::field('rinse_verified', 'Ողողումը ստուգված է', 'yes_no', 8, false),
                self::field('visual_result', 'Տեսողական արդյունք', 'dropdown', 9, true, [
                    'options' => [
                        self::option('acceptable', 'Ընդունելի'),
                        self::option('unacceptable', 'Անընդունելի'),
                    ],
                ]),
                self::field('verification_result', 'Ստուգման արդյունք', 'text', 10, false),
                self::field('corrective_action', 'Ուղղիչ գործողություն', 'text', 11, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 12, false),
            ]),
            self::template('PRP-MAINT', 'Equipment Maintenance and Calibration', 'Սարքավորումների սպասարկում և չափաբերում', 'Configurable maintenance and calibration template.', 'Կարգավորվող ձևանմուշ սպասարկման և չափաբերման համար։', [
                self::field('record_date', 'Ամսաթիվ', 'date', 1),
                self::field('equipment_id', 'Սարքավորման համար', 'text', 2),
                self::field('equipment_name', 'Սարքավորման անվանում', 'text', 3),
                self::field('activity_type', 'Գործողության տեսակ', 'dropdown', 4, true, [
                    'options' => [
                        self::option('maintenance', 'Սպասարկում'),
                        self::option('calibration', 'Չափաբերում'),
                        self::option('repair', 'Վերանորոգում'),
                    ],
                ]),
                self::field('procedure_reference', 'Ընթացակարգի հղում', 'text', 5, false),
                self::field('result', 'Արդյունք', 'text', 6),
                self::field('within_tolerance', 'Թույլատրելի սահմաններում է', 'yes_no', 7, false),
                self::field('certificate_reference', 'Վկայականի հղում', 'text', 8, false),
                self::field('next_due_date', 'Հաջորդ ժամկետ', 'date', 9, false),
                self::field('performed_by', 'Կատարող', 'text', 10, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 11, false),
            ]),
            self::template('PRP-STORAGE', 'Storage and Refrigeration Temperature Monitoring', 'Պահպանման և սառնարանային ջերմաստիճանի մոնիթորինգ', 'Configurable storage temperature template. Limits must be set by the organization.', 'Ջերմաստիճանի սահմանները սահմանում է կազմակերպությունը։', [
                self::field('record_date', 'Ամսաթիվ', 'date', 1),
                self::field('record_time', 'Ժամ', 'time', 2),
                self::field('unit_id', 'Սարքի / խցի համար', 'text', 3),
                self::field('location', 'Տեղակայում', 'text', 4),
                self::field('measured_temperature', 'Չափված ջերմաստիճան', 'measurement', 5, true, ['unit' => '°C']),
                self::field('applicable_limits', 'Կիրառելի սահմաններ', 'text', 6, true, [
                    'help_hy' => 'Սահմանները կազմաձևվում են կազմակերպության գործընթացի համար։',
                ]),
                self::field('within_limits', 'Սահմաններում է', 'yes_no', 7),
                self::field('corrective_action', 'Ուղղիչ գործողություն', 'text', 8, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 9, false),
            ]),
            self::template('PRP-WATER', 'Water Quality Monitoring', 'Ջրի որակի մոնիթորինգ', 'Configurable water quality monitoring template.', 'Կարգավորվող ձևանմուշ ջրի որակի համար։', [
                self::field('record_date', 'Ամսաթիվ', 'date', 1),
                self::field('sampling_point', 'Նմուշառման կետ', 'text', 2),
                self::field('parameter', 'Ցուցանիշ', 'text', 3),
                self::field('result_value', 'Արդյունք', 'measurement', 4, true, ['unit' => '']),
                self::field('applicable_limit', 'Կիրառելի սահման', 'text', 5, false),
                self::field('within_specification', 'Համապատասխանում է', 'yes_no', 6),
                self::field('lab_report_reference', 'Լաբորատոր հաշվետվության հղում', 'text', 7, false),
                self::field('corrective_action', 'Ուղղիչ գործողություն', 'text', 8, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 9, false),
            ]),
            self::template('PRP-SUPPLIER', 'Supplier and Incoming Raw-Material Inspection', 'Մատակարարի և մուտքային հումքի ստուգում', 'Configurable incoming inspection template.', 'Կարգավորվող ձևանմուշ մուտքային ստուգման համար։', [
                self::field('record_date', 'Ամսաթիվ', 'date', 1),
                self::field('supplier_name', 'Մատակարար', 'text', 2),
                self::field('material_name', 'Հումք / նյութ', 'text', 3),
                self::field('lot_number', 'Խմբաքանակ', 'text', 4),
                self::field('coa_received', 'Համապատասխանության վկայականը ստացվել է', 'yes_no', 5, false),
                self::field('visual_inspection', 'Տեսողական ստուգում', 'text', 6),
                self::field('temperature', 'Ջերմաստիճան', 'measurement', 7, false, ['unit' => '°C']),
                self::field('decision', 'Որոշում', 'dropdown', 8, true, [
                    'options' => [
                        self::option('accepted', 'Ընդունված'),
                        self::option('rejected', 'Մերժված'),
                        self::option('held', 'Պահված'),
                    ],
                ]),
                self::field('notes', 'Նշումներ', 'text', 9, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 10, false),
            ]),
            self::template('PRP-TRACE', 'Product Traceability and Recall', 'Արտադրանքի հետագծելիություն և հետկանչ', 'Configurable traceability and recall template.', 'Կարգավորվող ձևանմուշ հետագծելիության համար։', [
                self::field('record_date', 'Ամսաթիվ', 'date', 1),
                self::field('product_name', 'Արտադրանք', 'text', 2),
                self::field('batch_number', 'Խմբաքանակ', 'text', 3),
                self::field('quantity', 'Քանակ', 'measurement', 4, false, ['unit' => 'kg']),
                self::field('destination', 'Նպատակակետ / հաճախորդ', 'text', 5, false),
                self::field('recall_initiated', 'Հետկանչ է սկսվել', 'yes_no', 6),
                self::field('reason', 'Պատճառ', 'text', 7, false),
                self::field('disposition', 'Տնօրինում', 'text', 8, false),
                self::field('effectiveness_check', 'Արդյունավետության ստուգում', 'text', 9, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 10, false),
            ]),
            self::template('PRP-TRAIN', 'Personnel Training and Hygiene Records', 'Անձնակազմի ուսուցում և հիգիենայի գրառումներ', 'Configurable personnel training and hygiene template.', 'Կարգավորվող ձևանմուշ ուսուցման և հիգիենայի համար։', [
                self::field('record_date', 'Ամսաթիվ', 'date', 1),
                self::field('employee_name', 'Աշխատակից', 'text', 2),
                self::field('topic', 'Թեմա', 'text', 3),
                self::field('trainer', 'Ուսուցանող', 'text', 4, false),
                self::field('hygiene_check', 'Հիգիենայի ստուգում', 'yes_no', 5, false),
                self::field('competence_result', 'Իրավասության արդյունք', 'dropdown', 6, true, [
                    'options' => [
                        self::option('competent', 'Իրավասու'),
                        self::option('needs_retraining', 'Վերաուսուցում է պահանջվում'),
                    ],
                ]),
                self::field('next_due_date', 'Հաջորդ ժամկետ', 'date', 7, false),
                self::field('notes', 'Նշումներ', 'text', 8, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 9, false),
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
}
