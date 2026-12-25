<?php

namespace App\Enums\Iso22000;

enum ReportType: string
{
    case HazardAnalysis = 'hazard-analysis';
    case CcpOprpMonitoring = 'ccp-oprp-monitoring';
    case PrpMonitoring = 'prp-monitoring';
    case PestCleaning = 'pest-cleaning';
    case Temperature = 'temperature';
    case Supplier = 'supplier';
    case Traceability = 'traceability';
    case AuditsCapa = 'audits-capa';

    public function title(): string
    {
        return match ($this) {
            self::HazardAnalysis => 'Food safety hazard analysis',
            self::CcpOprpMonitoring => 'CCP/OPRP monitoring',
            self::PrpMonitoring => 'PRP monitoring',
            self::PestCleaning => 'Pest control and cleaning records',
            self::Temperature => 'Temperature monitoring',
            self::Supplier => 'Supplier evaluations',
            self::Traceability => 'Traceability',
            self::AuditsCapa => 'Internal audits and CAPA',
        };
    }

    public function titleHy(): string
    {
        return match ($this) {
            self::HazardAnalysis => 'Սննդամթերքի անվտանգության վտանգների վերլուծություն',
            self::CcpOprpMonitoring => 'Հսկման կրիտիկական կետի (CCP) / գործառնական նախապայմանային ծրագրի (OPRP) մոնիթորինգ',
            self::PrpMonitoring => 'Նախապայմանային ծրագրի մոնիթորինգ',
            self::PestCleaning => 'Վնասատուների դեմ պայքար և մաքրման գրառումներ',
            self::Temperature => 'Ջերմաստիճանի մոնիթորինգ',
            self::Supplier => 'Մատակարարների գնահատում',
            self::Traceability => 'Հետագծելիություն',
            self::AuditsCapa => 'Ներքին աուդիտներ և անհամապատասխանություններ ու ուղղիչ գործողություններ',
        };
    }

    /**
     * @return list<string>
     */
    public function templateCodes(): array
    {
        return match ($this) {
            self::CcpOprpMonitoring => ['CCP-THERMAL'],
            self::PrpMonitoring => ['PRP-MAINT', 'PRP-WATER', 'PRP-TRAIN'],
            self::PestCleaning => ['PRP-03-01', 'PRP-CLEAN'],
            self::Temperature => ['PRP-STORAGE'],
            self::Supplier => ['PRP-SUPPLIER'],
            self::Traceability => ['PRP-TRACE'],
            default => [],
        };
    }
}
