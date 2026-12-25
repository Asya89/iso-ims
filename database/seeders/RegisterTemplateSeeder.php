<?php

namespace Database\Seeders;

use App\Models\RegisterTemplate;
use App\Models\RegisterTemplateVersion;
use App\Models\Standard;
use App\Support\RegisterTemplateCatalog;
use Illuminate\Database\Seeder;

class RegisterTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RegisterTemplateCatalog::templates() as $definition) {
            $standard = Standard::query()->where('code', $definition['standard_code'])->firstOrFail();

            $template = RegisterTemplate::query()->updateOrCreate(
                [
                    'standard_id' => $standard->id,
                    'code' => $definition['code'],
                ],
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

            RegisterTemplateVersion::query()->updateOrCreate(
                [
                    'register_template_id' => $template->id,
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
