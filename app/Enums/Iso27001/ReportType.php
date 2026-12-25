<?php

namespace App\Enums\Iso27001;

enum ReportType: string
{
    case AssetInventory = 'asset-inventory';
    case RiskAssessment = 'risk-assessment';
    case StatementOfApplicability = 'statement-of-applicability';
    case AccessReviews = 'access-reviews';
    case Incidents = 'incidents';
    case BackupRecovery = 'backup-recovery';
    case AuditsCapa = 'audits-capa';

    public function title(): string
    {
        return match ($this) {
            self::AssetInventory => 'Information asset inventory',
            self::RiskAssessment => 'Risk assessments and treatment',
            self::StatementOfApplicability => 'Statement of Applicability',
            self::AccessReviews => 'Access reviews',
            self::Incidents => 'Security incidents',
            self::BackupRecovery => 'Backup and recovery tests',
            self::AuditsCapa => 'Internal audits and CAPA',
        };
    }

    public function titleHy(): string
    {
        return match ($this) {
            self::AssetInventory => 'Տեղեկատվական ակտիվների գույքագրում',
            self::RiskAssessment => 'Ռիսկերի գնահատում և մշակում',
            self::StatementOfApplicability => 'Կիրառելիության հայտարարություն',
            self::AccessReviews => 'Մուտքի իրավունքների վերանայում',
            self::Incidents => 'Անվտանգության միջադեպեր',
            self::BackupRecovery => 'Պահուստային պատճենում և վերականգնման փորձարկումներ',
            self::AuditsCapa => 'Ներքին աուդիտներ և անհամապատասխանություններ ու ուղղիչ գործողություններ',
        };
    }

    /**
     * @return list<string>
     */
    public function templateCodes(): array
    {
        return match ($this) {
            self::AssetInventory => ['ISMS-ASSET'],
            self::RiskAssessment => ['ISMS-RISK'],
            self::AccessReviews => ['ISMS-ACCESS'],
            self::Incidents => ['ISMS-INCIDENT'],
            self::BackupRecovery => ['ISMS-BACKUP'],
            default => [],
        };
    }
}
