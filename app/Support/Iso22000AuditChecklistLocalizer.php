<?php

namespace App\Support;

class Iso22000AuditChecklistLocalizer
{
    public static function question(?string $stored): ?string
    {
        if ($stored === null || $stored === '') {
            return $stored;
        }

        foreach (Iso22000AuditChecklistCatalog::questions() as $item) {
            $english = trans('iso22000.audits.questions.'.$item['key'], [], 'en');
            $armenian = trans('iso22000.audits.questions.'.$item['key'], [], 'hy');

            $legacy = self::legacyQuestions()[$item['key']] ?? [];

            if (in_array($stored, [$item['question'], $english, $armenian, $item['question_hy'] ?? null, ...$legacy], true)) {
                return Locale::pick($english, $armenian);
            }
        }

        return $stored;
    }

    public static function processName(?string $stored): ?string
    {
        if ($stored === null || $stored === '') {
            return $stored;
        }

        $english = trans('iso22000.audits.process_names.'.$stored, [], 'en');
        $armenian = trans('iso22000.audits.process_names.'.$stored, [], 'hy');

        if ($english !== 'iso22000.audits.process_names.'.$stored) {
            return Locale::pick($english, $armenian);
        }

        foreach (trans('iso22000.audits.process_names', [], 'hy') as $enName => $hyName) {
            if ($stored === $hyName) {
                return Locale::pick((string) $enName, (string) $hyName);
            }
        }

        foreach (self::legacyProcessNames() as $legacy => $enName) {
            if ($stored === $legacy) {
                $armenian = trans('iso22000.audits.process_names.'.$enName, [], 'hy');

                return Locale::pick($enName, $armenian);
            }
        }

        return $stored;
    }

    /**
     * @return array<string, list<string>>
     */
    private static function legacyQuestions(): array
    {
        return [
            'prp' => ['Աուդիտվող տարածքի համար նախնական ծրագրերը ներդրվա՞ծ և մոնիթորինգի ենթարկվա՞ծ են։'],
            'hygiene' => ['Հիգիենայի, մաքրման և անձնակազմի գործելակերպը վերահսկվո՞ւմ է ՊՆԾ-ի համաձայն։'],
            'ccp_monitoring' => ['ԿԿԿ կրիտիկական սահմանները մոնիթորինգի են ենթարկվո՞ւմ պլանավորված հաճախականությամբ՝ հասանելի գրառումներով։'],
            'ccp_correction' => ['ԿԿԿ շեղման դեպքում ուղղումները և արտադրանքի տնօրինումը գրանցվո՞ւմ են։'],
            'oprp_monitoring' => ['ՕՊԿՊ գործողության չափանիշները մոնիթորինգի են ենթարկվո՞ւմ և գրանցվո՞ւմ կազմակերպության սահմանած կերպով։'],
            'oprp_correction' => ['ՕՊԿՊ խափանումները ուղղվո՞ւմ և վերանայվո՞ւմ են՝ ՕՊԿՊ-ն ինքնաբերաբար ԿԿԿ չհամարելով։'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function legacyProcessNames(): array
    {
        return [
            'ՊՆԾ' => 'PRP',
            'ԿԿԿ մոնիթորինգ' => 'CCP monitoring',
            'ԿԿԿ ուղղում' => 'CCP correction',
            'ՕՊԿՊ մոնիթորինգ' => 'OPRP monitoring',
            'ՕՊԿՊ ուղղում' => 'OPRP correction',
        ];
    }
}
