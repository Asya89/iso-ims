<?php

namespace App\Support;

class Iso22000AuditChecklistCatalog
{
    /**
     * Default unanswered questions copied onto a new audit. Results stay pending.
     *
     * @return list<array{area: string, process_name: string, question: string}>
     */
    public static function questions(): array
    {
        return [
            ['area' => 'process', 'process_name' => 'Receiving', 'question' => 'Are incoming materials identified, inspected and recorded against the defined process controls?'],
            ['area' => 'process', 'process_name' => 'Production', 'question' => 'Is the process flow followed as planned, with responsibilities and records available?'],
            ['area' => 'haccp', 'process_name' => 'HACCP plan', 'question' => 'Is the HACCP plan current, and are hazard analysis records available for the audited processes?'],
            ['area' => 'haccp', 'process_name' => 'HACCP verification', 'question' => 'Are HACCP verification activities planned, performed and recorded?'],
            ['area' => 'prp', 'process_name' => 'PRP', 'question' => 'Are prerequisite programmes implemented and monitored for the audited area?'],
            ['area' => 'prp', 'process_name' => 'Hygiene', 'question' => 'Are hygiene, cleaning and personnel practices controlled according to the PRP?'],
            ['area' => 'ccp', 'process_name' => 'CCP monitoring', 'question' => 'Are CCP critical limits monitored at the planned frequency, with records available?'],
            ['area' => 'ccp', 'process_name' => 'CCP correction', 'question' => 'When a CCP deviation occurs, are corrections and product disposition recorded?'],
            ['area' => 'oprp', 'process_name' => 'OPRP monitoring', 'question' => 'Are OPRP action criteria monitored and recorded as defined by the organization?'],
            ['area' => 'oprp', 'process_name' => 'OPRP correction', 'question' => 'Are OPRP failures corrected and reviewed without treating the OPRP as an automatic CCP?'],
        ];
    }
}
