<?php

namespace Tests\Feature;

use App\Filament\Admin\Pages\LegalDetails;
use App\Models\User;
use App\Support\Operator;
use App\Support\PasskeyProof;
use App\Support\Registration;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class LegalDetailsTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, mixed> $changes */
    private function save(array $changes): Testable
    {
        config(['holdout.admin_emails' => ['admin@example.com']]);
        $admin = User::query()->where('email', 'admin@example.com')->first()
            ?? User::factory()->owner()->create(['email' => 'admin@example.com']);
        $this->actingAs($admin);
        PasskeyProof::give($admin);
        Filament::setCurrentPanel('admin');

        $page = Livewire::test(LegalDetails::class);

        // Filling in nothing would empty the form.
        return ($changes === [] ? $page : $page->fillForm($changes))->call('save');
    }

    private function asGuest(): void
    {
        auth()->logout();
        session()->flush();
    }

    public function test_the_form_starts_with_the_details_from_the_environment(): void
    {
        $this->openRegistration();

        $this->save([])->assertHasNoFormErrors();

        $this->assertSame('Example Operator', Operator::get('name'));
        $this->assertSame(['Example Street 1', '12345 Example Town'], Operator::addressLines());
        $this->assertSame('30', Operator::get('backup_days'));
    }

    public function test_saved_details_replace_the_environment(): void
    {
        $this->openRegistration();

        $this->save([
            'name' => 'New Operator',
            'address' => "New Street 2\n54321 New Town",
            'hosting' => "New Hosting Ltd,\nHost Street 3",
            'backup_days' => 12,
        ])->assertHasNoFormErrors();
        $this->asGuest();

        $this->get('/legal-notice')->assertOk()->assertSee('New Operator')->assertSee('54321 New Town')->assertDontSee('Example Operator');
        $this->get('/privacy')->assertOk()->assertSee('New Hosting Ltd, Host Street 3')->assertSee('12 days');
    }

    public function test_details_saved_here_are_enough_to_open_registration(): void
    {
        config(['holdout.open_registration' => true]);
        $this->assertFalse(Registration::isPublic());

        $this->save([
            'name' => 'Operator', 'address' => 'Street 1', 'email' => 'operator@example.com',
            'hosting' => 'Host', 'mail_provider' => 'Mail',
        ])->assertHasNoFormErrors();

        $this->assertTrue(Registration::isPublic());
    }

    public function test_required_details_cannot_be_removed(): void
    {
        $this->openRegistration();

        $this->save(array_fill_keys(Operator::REQUIRED, ''))->assertHasFormErrors(Operator::REQUIRED);

        $this->assertTrue(Registration::isPublic());
    }

    public function test_cloudflare_appears_in_the_privacy_policy_only_when_switched_on(): void
    {
        $this->openRegistration();
        $this->get('/privacy')->assertDontSee('Cloudflare');

        $this->save(['cloudflare' => true])->assertHasNoFormErrors();
        $this->asGuest();

        $this->get('/privacy')->assertSee('Cloudflare, Inc.');
        $this->get('/privacy', ['Accept-Language' => 'de'])->assertSee('Alle Zugriffe laufen über das Netz von Cloudflare');
    }

    public function test_the_landing_page_links_the_operators_server_guide(): void
    {
        $this->openRegistration();
        config(['holdout.source_url' => 'https://git.example.com/holdout']);
        $this->get('/en')->assertDontSee('Set up a server');

        $this->save(['server_guide_url' => 'javascript:alert(1)'])->assertHasFormErrors(['server_guide_url']);
        $this->save(['server_guide_url' => 'https://guide.example.com/server'])->assertHasNoFormErrors();
        $this->asGuest();

        $this->get('/en')->assertSee('href="https://guide.example.com/server"', false)->assertSee('Set up a server');
    }

    public function test_the_terms_take_the_operators_own_text_too(): void
    {
        $this->openRegistration();

        $this->save(['terms_extra_en' => 'One more rule'])->assertHasNoFormErrors();
        $this->asGuest();

        $this->get('/terms', ['Accept-Language' => 'en'])->assertOk()->assertSeeInOrder(['Example Operator', 'One more rule']);
    }

    public function test_own_texts_surround_the_standard_text_without_html(): void
    {
        $this->openRegistration();

        $this->save([
            'notice_intro_de' => '**Hallo** aus dem Norden',
            'notice_extra_de' => "## Zum Schluss\n\n<script>alert(1)</script>\n\n[Link](javascript:alert(1))",
            'notice_extra_en' => 'Finally',
        ])->assertHasNoFormErrors();
        $this->asGuest();

        $this->get('/legal-notice', ['Accept-Language' => 'de'])
            ->assertSeeInOrder(['<strong>Hallo</strong>', '§ 5 DDG', '<h2>Zum Schluss</h2>'], false)
            ->assertDontSee('<script>alert', false)->assertDontSee('javascript:', false);

        // No English intro: the German one is shown rather than nothing.
        $this->get('/legal-notice', ['Accept-Language' => 'en'])
            ->assertSee('<div lang="de"><p><strong>Hallo</strong>', false)->assertSee('Finally')->assertDontSee('Zum Schluss');
    }
}
