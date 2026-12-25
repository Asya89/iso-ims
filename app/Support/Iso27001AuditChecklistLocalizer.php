<?php

namespace App\Support;

class Iso27001AuditChecklistLocalizer
{
    public static function question(?string $stored): ?string
    {
        if ($stored === null || $stored === '') {
            return $stored;
        }

        foreach (Iso27001AuditChecklistCatalog::questions() as $item) {
            $english = trans('iso27001.audits.questions.'.$item['key'], [], 'en');
            $armenian = trans('iso27001.audits.questions.'.$item['key'], [], 'hy');

            if (in_array($stored, [$item['question'], $english, $armenian, $item['question_hy'] ?? null], true)) {
                return Locale::pick($english, $armenian);
            }
        }

        return $stored;
    }
}
