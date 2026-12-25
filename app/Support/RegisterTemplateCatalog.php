<?php

namespace App\Support;

class RegisterTemplateCatalog
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function templates(): array
    {
        return [
            ...self::iso22000(),
            ...self::iso27001(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function iso22000(): array
    {
        return [
            self::template('ISO_22000', 'PRP-03-01', 'Pest Control Monitoring Register', 'Վնասատուների դեմ պայքարի մոնիթորինգի գրանցամատյան', 'Configurable pest-control monitoring template based on PRP practice. Not claimed as universally mandatory.', 'Կարգավորվող ձևանմուշ։ Պարտադիր չէ բոլոր կազմակերպությունների համար։', [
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
            self::template('ISO_22000', 'CCP-THERMAL', 'Thermal Processing Monitoring Register', 'Ջերմային մշակման հսկման կրիտիկական կետի (CCP) մոնիթորինգի գրանցամատյան', 'Configurable CCP monitoring template. Critical limits must be set and validated by the organization for the actual process. Example limits from a supplied record are not universal defaults.', 'Կրիտիկական սահմանները պետք է սահմանի և վավերացնի կազմակերպությունը իրական գործընթացի համար։', [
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
            self::template('ISO_22000', 'PRP-CLEAN', 'Cleaning and Disinfection Monitoring', 'Մաքրման և ախտահանման մոնիթորինգ', 'Configurable hygiene monitoring template based on Codex food hygiene practice.', 'Կարգավորվող ձևանմուշ՝ Codex սննդի հիգիենայի մոտեցմամբ։', [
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
            self::template('ISO_22000', 'PRP-MAINT', 'Equipment Maintenance and Calibration', 'Սարքավորումների սպասարկում և չափաբերում', 'Configurable maintenance and calibration template.', 'Կարգավորվող ձևանմուշ սպասարկման և չափաբերման համար։', [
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
            self::template('ISO_22000', 'PRP-STORAGE', 'Storage and Refrigeration Temperature Monitoring', 'Պահպանման և սառնարանային ջերմաստիճանի մոնիթորինգ', 'Configurable storage temperature template. Limits must be set by the organization.', 'Ջերմաստիճանի սահմանները սահմանում է կազմակերպությունը։', [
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
            self::template('ISO_22000', 'PRP-WATER', 'Water Quality Monitoring', 'Ջրի որակի մոնիթորինգ', 'Configurable water quality monitoring template.', 'Կարգավորվող ձևանմուշ ջրի որակի համար։', [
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
            self::template('ISO_22000', 'PRP-SUPPLIER', 'Supplier and Incoming Raw-Material Inspection', 'Մատակարարի և մուտքային հումքի ստուգում', 'Configurable incoming inspection template.', 'Կարգավորվող ձևանմուշ մուտքային ստուգման համար։', [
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
            self::template('ISO_22000', 'PRP-TRACE', 'Product Traceability and Recall', 'Արտադրանքի հետագծելիություն և հետկանչ', 'Configurable traceability and recall template.', 'Կարգավորվող ձևանմուշ հետագծելիության համար։', [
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
            self::template('ISO_22000', 'PRP-TRAIN', 'Personnel Training and Hygiene Records', 'Անձնակազմի ուսուցում և հիգիենայի գրառումներ', 'Configurable personnel training and hygiene template.', 'Կարգավորվող ձևանմուշ ուսուցման և հիգիենայի համար։', [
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
     * @return list<array<string, mixed>>
     */
    private static function iso27001(): array
    {
        return [
            self::template('ISO_IEC_27001', 'ISMS-ASSET', 'Information Asset Inventory', 'Տեղեկատվական ակտիվների գույքագրում', 'Configurable asset inventory template based on ISO/IEC 27001:2022 and ISO/IEC 27002:2022 control guidance. Scope and classification remain organization-specific.', 'Կարգավորվող ձևանմուշ։ Շրջանակը և դասակարգումը որոշում է կազմակերպությունը։', [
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
            self::template('ISO_IEC_27001', 'ISMS-RISK', 'Information Security Risk Assessment and Treatment', 'Տեղեկատվական անվտանգության ռիսկերի գնահատում և մշակում', 'Configurable risk template. Treatment and Statement of Applicability references are organization-specific.', 'Կարգավորվող ռիսկերի ձևանմուշ։ Կիրառելիության հայտարարությունը կազմակերպությանն է։', [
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
            self::template('ISO_IEC_27001', 'ISMS-ACCESS', 'User Access Rights Review', 'Օգտատերերի մուտքի իրավունքների վերանայում', 'Configurable access review template based on access-control guidance.', 'Կարգավորվող ձևանմուշ մուտքի իրավունքների վերանայման համար։', [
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
            self::template('ISO_IEC_27001', 'ISMS-INCIDENT', 'Information Security Incident Register', 'Տեղեկատվական անվտանգության միջադեպերի գրանցամատյան', 'Configurable incident register template.', 'Կարգավորվող միջադեպերի ձևանմուշ։', [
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
            self::template('ISO_IEC_27001', 'ISMS-BACKUP', 'Backup and Restoration Testing', 'Պահուստային պատճենում և վերականգնման փորձարկում', 'Configurable backup and restoration testing template.', 'Կարգավորվող ձևանմուշ պահուստային պատճենման համար։', [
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
            self::template('ISO_IEC_27001', 'ISMS-SUPPLIER', 'Supplier Information Security Assessment', 'Մատակարարի տեղեկատվական անվտանգության գնահատում', 'Configurable supplier security assessment template.', 'Կարգավորվող ձևանմուշ մատակարարների գնահատման համար։', [
                self::field('assessment_date', 'Գնահատման ամսաթիվ', 'date', 1),
                self::field('supplier_name', 'Մատակարար', 'text', 2),
                self::field('service_description', 'Ծառայություն', 'text', 3),
                self::field('security_requirements', 'Անվտանգության պահանջներ', 'text', 4),
                self::field('assessment_outcome', 'Գնահատման արդյունք', 'text', 5),
                self::field('residual_risk', 'Մնացորդային ռիսկ', 'text', 6, false),
                self::field('review_date', 'Վերանայման ամսաթիվ', 'date', 7, false),
                self::field('evidence_file', 'Կցված ֆայլ', 'file', 8, false),
            ]),
            self::template('ISO_IEC_27001', 'ISMS-AWARE', 'Information Security Awareness and Training', 'Տեղեկատվական անվտանգության իրազեկում և ուսուցում', 'Configurable awareness and training template.', 'Կարգավորվող ձևանմուշ իրազեկման և ուսուցման համար։', [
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
        string $standardCode,
        string $code,
        string $name,
        string $nameHy,
        string $description,
        string $descriptionHy,
        array $fields,
    ): array {
        return [
            'standard_code' => $standardCode,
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
