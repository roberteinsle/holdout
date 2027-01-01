<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_see_the_landing_page_in_their_language(): void
    {
        $this->openRegistration();

        $this->get('/', ['Accept-Language' => 'de-DE'])->assertOk()
            ->assertSee('Kostenloses Konto anlegen')
            ->assertSee(route('register'))->assertSee(route('login'))
            ->assertSee(route('legal.notice'))->assertSee(route('legal.terms'))->assertSee(route('legal.privacy'))
            ->assertSee('55 l')
            ->assertSee('hreflang="fr"', false);
        $this->get('/fr', ['Accept-Language' => 'de-DE'])->assertOk()->assertSee('Créer un compte gratuit');
        $this->get('/it')->assertNotFound();
    }

    public function test_by_invitation_the_page_offers_a_request_and_hosting_it_yourself(): void
    {
        $this->makePublic();
        config(['holdout.admin_emails' => ['admin@example.com'], 'holdout.source_url' => 'https://git.example.com/holdout']);

        $this->get('/de')->assertOk()
            ->assertSee('href="'.route('invitation-request').'"', false)->assertSee('Einladung anfragen')->assertSee('Wie bekomme ich ein Konto?')
            ->assertSee('Selbst hosten')->assertSee('href="https://git.example.com/holdout/blob/main/handbuch/Installation.md"', false)
            ->assertDontSee('Kostenloses Konto anlegen')->assertDontSee('href="'.route('register').'"', false);
        $this->get('/login')->assertRedirect('/register');
        $this->get('/llms.txt')->assertSee('request an invitation at '.route('invitation-request'), false);
        $this->get('/privacy')->assertSee('Request for an invitation')->assertSee('declined requests after 30 days');
    }

    public function test_the_navigation_leads_to_sections_that_exist(): void
    {
        $this->openRegistration();

        $html = (string) $this->get('/en')->assertOk()->getContent();
        preg_match_all('/href="#([a-z]+)"/', $html, $links);

        $this->assertContains('features', $links[1]);
        foreach (array_unique($links[1]) as $anchor) {
            $this->assertStringContainsString('id="'.$anchor.'"', $html);
        }

        preg_match_all('#/(landing/shelf-[a-z0-9-]+\.(?:avif|webp))#', $html, $photos);
        $this->assertCount(8, array_unique($photos[1]));
        foreach ($photos[1] as $photo) {
            $this->assertFileExists(public_path($photo));
        }
    }

    public function test_signed_in_people_get_their_dashboard(): void
    {
        $this->openRegistration();

        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertDontSee('Create a free account');
    }

    public function test_a_private_installation_has_no_landing_page(): void
    {
        User::factory()->create();

        $this->get('/')->assertRedirect('/login');
        $this->get('/de')->assertRedirect('/');
        $this->get('/privacy')->assertNotFound();
        $this->get('/terms')->assertNotFound();
        $this->get('/login')->assertDontSee('/privacy')->assertDontSee('/terms');
    }

    public function test_registration_stays_closed_without_the_operators_details(): void
    {
        foreach (['name', 'address', 'email', 'hosting', 'mail_provider'] as $key) {
            $this->openRegistration();
            $this->assertTrue(Registration::isOpenToEveryone());

            config(["holdout.operator.{$key}" => '']);
            $this->assertFalse(Registration::isOpenToEveryone(), "Open without {$key}.");
        }
    }

    public function test_legal_pages_show_the_operator_in_german_or_english(): void
    {
        $this->openRegistration();

        foreach (['/legal-notice' => ['Impressum', 'Legal notice'], '/terms' => ['Nutzungsbedingungen', 'Terms of use'], '/privacy' => ['Datenschutzerklärung', 'Privacy policy']] as $url => [$german, $english]) {
            $this->get($url, ['Accept-Language' => 'de'])->assertOk()->assertSee($german)->assertSee('12345 Example Town')->assertSee('operator@example.com');
            $this->get($url, ['Accept-Language' => 'es'])->assertOk()->assertSee($english);
        }

        $this->get('/privacy')->assertSee('Example Hosting, Germany')->assertSee('Example Mail, Germany')->assertSee('Art. 28');
        $this->get('/terms')->assertSee('at least 16 years old');
        $this->get('/register')->assertSee(route('legal.privacy'))->assertSee(route('legal.terms'))->assertSee('at least 16 years old');
        $this->actingAs(User::factory()->create())->get('/profile')->assertSee(route('legal.privacy'))->assertSee(route('legal.terms'));
    }
}
