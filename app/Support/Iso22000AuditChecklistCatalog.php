<?php

namespace App\Support;

class Iso22000AuditChecklistCatalog
{
    /**
     * Default unanswered questions copied onto a new audit. Results stay pending.
     *
     * @return list<array{key: string, area: string, process_name: string, question: string, question_hy: string}>
     */
    public static function questions(): array
    {
        return [
            ['key' => 'receiving', 'area' => 'process', 'process_name' => 'Receiving', 'question' => 'Are incoming materials identified, inspected and recorded against the defined process controls?', 'question_hy' => 'Մուտքային նյութերը նույնականացվո՞ւմ, ստուգվո՞ւմ և գրանցվո՞ւմ են սահմանված գործընթացային հսկողությունների համաձայն։'],
            ['key' => 'production', 'area' => 'process', 'process_name' => 'Production', 'question' => 'Is the process flow followed as planned, with responsibilities and records available?', 'question_hy' => 'Գործընթացի հոսքը իրականացվո՞ւմ է պլանավորված կերպով՝ պատասխանատվություններով և հասանելի գրառումներով։'],
            ['key' => 'haccp_plan', 'area' => 'haccp', 'process_name' => 'HACCP plan', 'question' => 'Is the HACCP plan current, and are hazard analysis records available for the audited processes?', 'question_hy' => 'ՎՎՀԿԿ պլանը արդիակա՞ն է, և աուդիտվող գործընթացների համար հասանելի՞ են վտանգի վերլուծության գրառումները։'],
            ['key' => 'haccp_verification', 'area' => 'haccp', 'process_name' => 'HACCP verification', 'question' => 'Are HACCP verification activities planned, performed and recorded?', 'question_hy' => 'ՎՎՀԿԿ ստուգման գործողությունները պլանավորվո՞ւմ, իրականացվո՞ւմ և գրանցվո՞ւմ են։'],
            ['key' => 'prp', 'area' => 'prp', 'process_name' => 'PRP', 'question' => 'Are prerequisite programmes implemented and monitored for the audited area?', 'question_hy' => 'Աուդիտվող տարածքի համար նախապայմանային ծրագրերը ներդրվա՞ծ և մոնիթորինգի ենթարկվա՞ծ են։'],
            ['key' => 'hygiene', 'area' => 'prp', 'process_name' => 'Hygiene', 'question' => 'Are hygiene, cleaning and personnel practices controlled according to the PRP?', 'question_hy' => 'Հիգիենայի, մաքրման և անձնակազմի գործելակերպը վերահսկվո՞ւմ է նախապայմանային ծրագրի համաձայն։'],
            ['key' => 'ccp_monitoring', 'area' => 'ccp', 'process_name' => 'CCP monitoring', 'question' => 'Are CCP critical limits monitored at the planned frequency, with records available?', 'question_hy' => 'Հսկման կրիտիկական կետի (CCP) կրիտիկական սահմանները մոնիթորինգի են ենթարկվո՞ւմ պլանավորված հաճախականությամբ՝ հասանելի գրառումներով։'],
            ['key' => 'ccp_correction', 'area' => 'ccp', 'process_name' => 'CCP correction', 'question' => 'When a CCP deviation occurs, are corrections and product disposition recorded?', 'question_hy' => 'Հսկման կրիտիկական կետի (CCP) շեղման դեպքում ուղղումները և արտադրանքի տնօրինումը գրանցվո՞ւմ են։'],
            ['key' => 'oprp_monitoring', 'area' => 'oprp', 'process_name' => 'OPRP monitoring', 'question' => 'Are OPRP action criteria monitored and recorded as defined by the organization?', 'question_hy' => 'Գործառնական նախապայմանային ծրագրի (OPRP) գործողության չափանիշները մոնիթորինգի են ենթարկվո՞ւմ և գրանցվո՞ւմ կազմակերպության սահմանած կերպով։'],
            ['key' => 'oprp_correction', 'area' => 'oprp', 'process_name' => 'OPRP correction', 'question' => 'Are OPRP failures corrected and reviewed without treating the OPRP as an automatic CCP?', 'question_hy' => 'Գործառնական նախապայմանային ծրագրի (OPRP) խափանումները ուղղվո՞ւմ և վերանայվո՞ւմ են՝ այն ինքնաբերաբար հսկման կրիտիկական կետ (CCP) չհամարելով։'],
        ];
    }
}
