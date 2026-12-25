<?php

namespace Database\Seeders;

use App\Models\Iso22000RegisterTemplate;
use App\Models\Iso22000RegisterTemplateVersion;
use App\Support\Iso22000RegisterTemplateCatalog;
use Illuminate\Database\Seeder;

class Iso22000RegisterTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Iso22000RegisterTemplateCatalog::templates() as $definition) {
            $template = Iso22000RegisterTemplate::query()->updateOrCreate(
                ['code' => $definition['code']],
                [
                    'name' => $definition['name'],
                    'name_hy' => $definition['name_hy'],
                    'description' => $definition['description'],
                    'description_hy' => $definition['description_hy'],
                    'status' => $definition['status'],
                    'is_mandatory' => false,
                    'current_version' => 1,
                ],
            );

            Iso22000RegisterTemplateVersion::query()->updateOrCreate(
                [
                    'iso22000_register_template_id' => $template->id,
                    'version_number' => 1,
                ],
                [
                    'schema' => $definition['schema'],
                    'published_at' => now(),
                ],
            );
        }
    }
}
