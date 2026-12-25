<?php

namespace App\Support;

class Iso27001AuditChecklistCatalog
{
    /**
     * Default unanswered ISO/IEC 27001 questions. Results stay pending.
     *
     * @return list<array{clause_reference: string, annex_a_reference: string|null, soa_reference: string|null, question: string}>
     */
    public static function questions(): array
    {
        return [
            ['clause_reference' => '4.3', 'annex_a_reference' => null, 'soa_reference' => null, 'question' => 'Is the ISMS scope defined, documented and consistent with internal and external issues?'],
            ['clause_reference' => '6.1.2', 'annex_a_reference' => null, 'soa_reference' => 'SoA', 'question' => 'Is the information security risk assessment performed according to the defined methodology?'],
            ['clause_reference' => '6.1.3', 'annex_a_reference' => 'A.5.1', 'soa_reference' => 'SoA', 'question' => 'Does the Statement of Applicability justify inclusion or exclusion of Annex A controls?'],
            ['clause_reference' => '8.1', 'annex_a_reference' => 'A.5.15', 'soa_reference' => 'SoA A.5.15', 'question' => 'Are access rights provisioned, reviewed and removed according to the access control rules?'],
            ['clause_reference' => '8.1', 'annex_a_reference' => 'A.8.13', 'soa_reference' => 'SoA A.8.13', 'question' => 'Are backups performed, protected and restoration-tested as planned?'],
            ['clause_reference' => '8.1', 'annex_a_reference' => 'A.5.24', 'soa_reference' => 'SoA A.5.24', 'question' => 'Are information security incidents recorded, assessed and followed up?'],
            ['clause_reference' => '9.2', 'annex_a_reference' => null, 'soa_reference' => null, 'question' => 'Is the internal audit programme planned, implemented and used to confirm ISMS conformity?'],
            ['clause_reference' => '10.2', 'annex_a_reference' => null, 'soa_reference' => null, 'question' => 'Are nonconformities recorded with correction, cause analysis and follow-up of effectiveness?'],
        ];
    }
}
