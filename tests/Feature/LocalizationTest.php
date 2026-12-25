<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\Iso22000Hazard;
use App\Models\Iso22000RegisterTemplate;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\TranslationCatalog;
use Database\Seeders\Iso22000RegisterTemplateSeeder;
use Database\Seeders\Iso27001RegisterTemplateSeeder;
use Database\Seeders\StandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StandardSeeder::class);
        $this->seed(Iso22000RegisterTemplateSeeder::class);
        $this->seed(Iso27001RegisterTemplateSeeder::class);
    }

    public function test_default_locale_is_armenian_and_translations_are_shared(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Home')
                ->where('locale', 'hy')
                ->where('translations.ui.nav.login', 'Մուտք')
                ->where('translations.iso22000.hazards.title', 'ISO 22000 վտանգների վերլուծություն')
                ->where('translations.iso27001.risks.title', 'ISO/IEC 27001 ռիսկերի կառավարում')
            );
    }

    public function test_guest_can_switch_language_without_losing_the_current_page(): void
    {
        $this->from('/login')
            ->post('/locale', ['locale' => 'en'])
            ->assertRedirect('/login');

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Auth/Login')
                ->where('locale', 'en')
                ->where('translations.ui.auth.login', 'Log in')
            );
    }

    public function test_authenticated_language_preference_is_saved_on_the_user(): void
    {
        [$owner, $organization] = $this->member();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->from('/dashboard')
            ->post('/locale', ['locale' => 'en'])
            ->assertRedirect('/dashboard');

        $this->assertSame('en', $owner->fresh()->locale);

        $this->actingAs($owner->fresh())
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('locale', 'en')
                ->where('translations.ui.nav.dashboard', 'Dashboard')
            );
    }

    public function test_validation_messages_follow_the_active_language(): void
    {
        $this->from('/login')
            ->post('/locale', ['locale' => 'hy']);

        $this->from('/login')
            ->post('/login', [])
            ->assertSessionHasErrors('email');

        $this->assertSame('Էլ. փոստ դաշտը պարտադիր է։', session('errors')->first('email'));
        $this->assertStringContainsString('պարտադիր', session('errors')->first('email'));

        $this->from('/login')
            ->post('/locale', ['locale' => 'en']);

        $this->from('/login')
            ->post('/login', [])
            ->assertSessionHasErrors('email');

        $this->assertSame('The email field is required.', session('errors')->first('email'));
    }

    public function test_register_field_labels_follow_locale_without_changing_stored_schema(): void
    {
        [$owner, $organization] = $this->activateIso22000();
        $template = Iso22000RegisterTemplate::query()->where('code', 'CCP-THERMAL')->firstOrFail();
        $stored = $template->currentVersion()?->schema;
        $storedLabel = collect($stored['fields'] ?? [])->firstWhere('key', 'critical_limits')['label_hy'] ?? null;

        $hyFields = $this->actingAs($owner)
            ->withSession([
                CurrentOrganization::SESSION_KEY => $organization->id,
                'locale' => 'hy',
            ])
            ->get('/iso-22000/registers/templates/'.$template->id)
            ->assertOk()
            ->inertiaProps('template.schema.fields');

        $hyCritical = collect($hyFields)->firstWhere('key', 'critical_limits');
        $this->assertSame('Կրիտիկական սահմաններ', $hyCritical['label'] ?? null);
        $hyCcp = collect($hyFields)->firstWhere('key', 'ccp_number_name');
        $this->assertSame('Հսկման կրիտիկական կետի (CCP) համար և անվանում', $hyCcp['label'] ?? null);

        $owner->forceFill(['locale' => 'en'])->save();

        $enFields = $this->actingAs($owner->fresh())
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/registers/templates/'.$template->id)
            ->assertOk()
            ->inertiaProps('template.schema.fields');

        $enCritical = collect($enFields)->firstWhere('key', 'critical_limits');
        $this->assertSame('Critical limits', $enCritical['label'] ?? null);
        $this->assertSame('Կրիտիկական սահմաններ', $enCritical['label_hy'] ?? null);

        $this->assertSame($storedLabel, collect($template->fresh()->currentVersion()?->schema['fields'] ?? [])->firstWhere('key', 'critical_limits')['label_hy'] ?? null);
        $this->assertSame('Կրիտիկական սահմաններ', $storedLabel);
        $this->assertSame('Ջերմային մշակման հսկման կրիտիկական կետի (CCP) մոնիթորինգի գրանցամատյան', $template->fresh()->name_hy);

        $template->forceFill(['name_hy' => 'Ջերմային մշակման ԿԿԿ մոնիթորինգի գրանցամատյան'])->save();
        $owner->forceFill(['locale' => 'hy'])->save();

        $this->actingAs($owner->fresh())
            ->withSession([
                CurrentOrganization::SESSION_KEY => $organization->id,
                'locale' => 'hy',
            ])
            ->get('/iso-22000/registers/templates/'.$template->id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('template.name_hy', 'Ջերմային մշակման հսկման կրիտիկական կետի (CCP) մոնիթորինգի գրանցամատյան')
            );

        $this->assertSame('Ջերմային մշակման ԿԿԿ մոնիթորինգի գրանցամատյան', $template->fresh()->name_hy);
    }

    public function test_reviewed_glossary_terms_are_used_in_armenian_dictionaries_and_exports(): void
    {
        $this->assertSame('Հսկման կրիտիկական կետ (CCP)', trans('ui.status.ccp', [], 'hy'));
        $this->assertStringContainsString('Վտանգի վերլուծության և հսկման կրիտիկական կետերի համակարգի (ՎՎՀԿԿ)', trans('iso22000.audits.intro', [], 'hy'));
        $this->assertSame('Գործառնական նախապայմանային ծրագիր', trans('ui.status.oprp', [], 'hy'));
        $this->assertSame('Նախապայմանային ծրագիր', trans('ui.status.prp', [], 'hy'));
        $this->assertSame('Անհամապատասխանություններ և ուղղիչ գործողություններ', trans('ui.dashboard.capa', [], 'hy'));
        $this->assertSame('Կիրառելիության հայտարարություն', trans('iso27001.reports.statement-of-applicability', [], 'hy'));
        $this->assertSame('Հավելված Ա', trans('ui.common.annex_a', [], 'hy'));
        $this->assertSame('Գաղտնիության, ամբողջականության և հասանելիության ազդեցության սանդղակ', trans('iso27001.risks.cia_scale', [], 'hy'));
        $this->assertSame('Սննդամթերքի անվտանգության կառավարման համակարգ', trans('ui.common.iso_22000_title', [], 'hy'));
        $this->assertSame('Food Safety Management System', trans('ui.common.iso_22000_official', [], 'hy'));
        $this->assertSame('ISO 22000', trans('ui.common.iso_22000', [], 'hy'));

        foreach (['ui', 'iso22000', 'iso27001'] as $group) {
            $flat = TranslationCatalog::flatten(trans($group, [], 'hy'));
            foreach ($flat as $value) {
                $this->assertStringNotContainsString('ԿԿԿ', $value);
                $this->assertStringNotContainsString('ՕՊԿՊ', $value);
                $this->assertStringNotContainsString('ՊՆԾ', $value);
                $this->assertStringNotContainsString('ԳԱՀ', $value);
            }
        }

        [$owner, $organization] = $this->activateIso22000();
        $owner->forceFill(['locale' => 'hy'])->save();

        $excel = $this->actingAs($owner->fresh())
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/reports/ccp-oprp-monitoring/export/xlsx');
        $excel->assertOk();
        $text = $this->xlsxText($excel->streamedContent());
        $this->assertStringContainsString('Հսկման կրիտիկական կետի (CCP) / գործառնական նախապայմանային ծրագրի (OPRP) մոնիթորինգ', $text);
        $this->assertStringNotContainsString('ԿԿԿ', $text);
    }

    public function test_default_hazard_scale_labels_follow_locale_without_rewriting_stored_criteria(): void
    {
        [$owner, $organization] = $this->activateIso22000();

        $this->actingAs($owner)
            ->withSession([
                CurrentOrganization::SESSION_KEY => $organization->id,
                'locale' => 'hy',
            ])
            ->get('/iso-22000/hazards/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('options.severity_scale.0.label', 'Աննշան')
                ->where('options.likelihood_scale.0.label', 'Հազվադեպ')
            );

        $stored = $organization->fresh()->iso22000HazardCriterion()->firstOrFail();
        $this->assertSame('Negligible', $stored->severity_scale[0]['label']);
        $this->assertSame('Rare', $stored->likelihood_scale[0]['label']);

        $owner->forceFill(['locale' => 'en'])->save();

        $this->actingAs($owner->fresh())
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/hazards/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('options.severity_scale.0.label', 'Negligible')
                ->where('options.likelihood_scale.0.label', 'Rare')
            );

        $this->assertSame('Negligible', $stored->fresh()->severity_scale[0]['label']);
    }

    public function test_switching_language_does_not_change_organization_records(): void
    {
        [$owner, $organization] = $this->activateIso22000();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->post('/iso-22000/hazards', [
                'process_step' => 'Cooking',
                'product' => 'Ready meal',
                'hazard_type' => 'biological',
                'hazard_name' => 'Salmonella',
                'responsible_user_id' => $owner->id,
                'status' => 'draft',
                'control_decision' => 'undecided',
            ])
            ->assertRedirect();

        $hazard = Iso22000Hazard::query()->firstOrFail();

        $this->actingAs($owner)
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->from('/iso-22000/hazards/'.$hazard->id)
            ->post('/locale', ['locale' => 'en'])
            ->assertRedirect('/iso-22000/hazards/'.$hazard->id);

        $this->assertSame('Salmonella', $hazard->fresh()->hazard_name);
        $this->assertSame('Cooking', $hazard->fresh()->process_step);
        $this->assertSame('Ready meal', $hazard->fresh()->product);
        $this->assertSame(1, Iso22000Hazard::query()->count());
    }

    public function test_pdf_and_excel_exports_follow_the_active_language(): void
    {
        [$owner, $organization] = $this->activateIso22000();

        $owner->forceFill(['locale' => 'hy'])->save();
        $hyExcel = $this->actingAs($owner->fresh())
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/reports/hazard-analysis/export/xlsx');
        $hyExcel->assertOk();
        $this->assertStringContainsString('Կազմակերպություն', $this->xlsxText($hyExcel->streamedContent()));
        $this->assertStringContainsString('Սննդամթերքի անվտանգության վտանգների վերլուծություն', $this->xlsxText($hyExcel->streamedContent()));

        $hyPdf = $this->actingAs($owner->fresh())
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/reports/hazard-analysis/export/pdf');
        $hyPdf->assertOk();
        $this->assertStringStartsWith('%PDF', $hyPdf->streamedContent());

        $owner->forceFill(['locale' => 'en'])->save();
        $enExcel = $this->actingAs($owner->fresh())
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-22000/reports/hazard-analysis/export/xlsx');
        $enExcel->assertOk();
        $this->assertStringContainsString('Organization', $this->xlsxText($enExcel->streamedContent()));
        $this->assertStringContainsString('Food safety hazard analysis', $this->xlsxText($enExcel->streamedContent()));
        $this->assertStringNotContainsString('Կազմակերպություն', $this->xlsxText($enExcel->streamedContent()));
    }

    public function test_forbidden_error_page_follows_the_active_language(): void
    {
        [$owner, $organization] = $this->member();

        $this->actingAs($owner)
            ->withSession([
                CurrentOrganization::SESSION_KEY => $organization->id,
                'locale' => 'hy',
            ])
            ->get('/iso-27001/risks')
            ->assertForbidden()
            ->assertSee('Դուք այս գործողությունը կատարելու թույլտվություն չունեք։', false);

        $owner->forceFill(['locale' => 'en'])->save();

        $this->actingAs($owner->fresh())
            ->withSession([CurrentOrganization::SESSION_KEY => $organization->id])
            ->get('/iso-27001/risks')
            ->assertForbidden()
            ->assertSee('You do not have permission to perform this action.', false);
    }

    public function test_translation_catalogs_have_no_missing_keys(): void
    {
        $this->assertSame([], TranslationCatalog::missingKeys());
    }

    /**
     * @return array{0: User, 1: Organization}
     */
    private function member(): array
    {
        $user = User::factory()->create(['locale' => 'hy']);
        $organization = Organization::factory()->create();

        OrganizationMembership::query()->create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'role' => MembershipRole::Owner,
            'status' => MembershipStatus::Active,
        ]);

        return [$user, $organization];
    }

    /**
     * @return array{0: User, 1: Organization}
     */
    private function activateIso22000(): array
    {
        [$user, $organization] = $this->member();
        $organization->activateStandard(Standard::query()->where('code', 'ISO_22000')->firstOrFail());

        return [$user, $organization];
    }

    private function xlsxText(string $binary): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($tmp, $binary);
        $zip = new ZipArchive;
        $zip->open($tmp);
        $xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);

        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
