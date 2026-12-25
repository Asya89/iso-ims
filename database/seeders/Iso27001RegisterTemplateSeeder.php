<?php

namespace Database\Seeders;

use App\Models\Iso27001RegisterTemplate;
use App\Models\Iso27001RegisterTemplateVersion;
use App\Support\Iso27001RegisterTemplateCatalog;
use Illuminate\Database\Seeder;

class Iso27001RegisterTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Iso27001RegisterTemplateCatalog::templates() as $definition) {
            $template = Iso27001RegisterTemplate::query()->updateOrCreate(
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

            Iso27001RegisterTemplateVersion::query()->updateOrCreate(
                [
                    'iso27001_register_template_id' => $template->id,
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
