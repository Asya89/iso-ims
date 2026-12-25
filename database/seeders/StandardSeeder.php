<?php

namespace Database\Seeders;

use App\Models\Standard;
use Illuminate\Database\Seeder;

class StandardSeeder extends Seeder
{
    public function run(): void
    {
        $standards = [
            [
                'code' => 'ISO_22000',
                'name' => 'ISO 22000',
                'title' => 'Food Safety Management System',
                'description' => 'Requirements for a food safety management system.',
            ],
            [
                'code' => 'ISO_IEC_27001',
                'name' => 'ISO/IEC 27001',
                'title' => 'Information Security Management System',
                'description' => 'Requirements for an information security management system.',
            ],
        ];

        foreach ($standards as $standard) {
            Standard::query()->updateOrCreate(
                ['code' => $standard['code']],
                $standard,
            );
        }
    }
}
