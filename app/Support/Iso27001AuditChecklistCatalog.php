<?php

namespace App\Support;

class Iso27001AuditChecklistCatalog
{
    /**
     * Default unanswered ISO/IEC 27001 questions. Results stay pending.
     *
     * @return list<array{key: string, clause_reference: string, annex_a_reference: string|null, soa_reference: string|null, question: string, question_hy: string}>
     */
    public static function questions(): array
    {
        return [
            ['key' => 'scope', 'clause_reference' => '4.3', 'annex_a_reference' => null, 'soa_reference' => null, 'question' => 'Is the ISMS scope defined, documented and consistent with internal and external issues?', 'question_hy' => 'ՏԱԿՀ շրջանակը սահմանվա՞ծ, փաստաթղթավորվա՞ծ և համահո՞ւնչ է ներքին և արտաքին հարցերին։'],
            ['key' => 'risk_assessment', 'clause_reference' => '6.1.2', 'annex_a_reference' => null, 'soa_reference' => 'SoA', 'question' => 'Is the information security risk assessment performed according to the defined methodology?', 'question_hy' => 'Տեղեկատվական անվտանգության ռիսկերի գնահատումը իրականացվո՞ւմ է սահմանված մեթոդաբանության համաձայն։'],
            ['key' => 'soa', 'clause_reference' => '6.1.3', 'annex_a_reference' => 'A.5.1', 'soa_reference' => 'SoA', 'question' => 'Does the Statement of Applicability justify inclusion or exclusion of Annex A controls?', 'question_hy' => 'Կիրառելիության հայտարարությունը հիմնավորո՞ւմ է Հավելված Ա վերահսկիչ միջոցների ներառումը կամ բացառումը։'],
            ['key' => 'access', 'clause_reference' => '8.1', 'annex_a_reference' => 'A.5.15', 'soa_reference' => 'SoA A.5.15', 'question' => 'Are access rights provisioned, reviewed and removed according to the access control rules?', 'question_hy' => 'Մուտքի իրավունքները տրամադրվո՞ւմ, վերանայվո՞ւմ և հանվո՞ւմ են մուտքի վերահսկման կանոնների համաձայն։'],
            ['key' => 'backup', 'clause_reference' => '8.1', 'annex_a_reference' => 'A.8.13', 'soa_reference' => 'SoA A.8.13', 'question' => 'Are backups performed, protected and restoration-tested as planned?', 'question_hy' => 'Պահուստային պատճենումները կատարվո՞ւմ, պաշտպանվո՞ւմ և վերականգնման փորձարկման են ենթարկվո՞ւմ պլանավորված կերպով։'],
            ['key' => 'incidents', 'clause_reference' => '8.1', 'annex_a_reference' => 'A.5.24', 'soa_reference' => 'SoA A.5.24', 'question' => 'Are information security incidents recorded, assessed and followed up?', 'question_hy' => 'Տեղեկատվական անվտանգության միջադեպերը գրանցվո՞ւմ, գնահատվո՞ւմ և հետագա գործողության են ենթարկվո՞ւմ։'],
            ['key' => 'audit_programme', 'clause_reference' => '9.2', 'annex_a_reference' => null, 'soa_reference' => null, 'question' => 'Is the internal audit programme planned, implemented and used to confirm ISMS conformity?', 'question_hy' => 'Ներքին աուդիտի ծրագիրը պլանավորվա՞ծ, իրականացվա՞ծ և օգտագործվո՞ւմ է ՏԱԿՀ համապատասխանությունը հաստատելու համար։'],
            ['key' => 'nonconformity', 'clause_reference' => '10.2', 'annex_a_reference' => null, 'soa_reference' => null, 'question' => 'Are nonconformities recorded with correction, cause analysis and follow-up of effectiveness?', 'question_hy' => 'Անհամապատասխանությունները գրանցվո՞ւմ են ուղղմամբ, պատճառի վերլուծությամբ և արդյունավետության հետագա ստուգմամբ։'],
        ];
    }
}
