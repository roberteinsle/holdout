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
            ->assertSee(route('legal.notice'))->assertSee(route('legal.privacy'))
            ->assertSee('55 l')
            ->assertSee('hreflang="fr"', false);
        $this->get('/fr', ['Accept-Language' => 'de-DE'])->assertOk()->assertSee('Créer un compte gratuit');
        $this->get('/it')->assertNotFound();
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
        $this->get('/login')->assertDontSee('/privacy');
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

        foreach (['/legal-notice' => ['Impressum', 'Legal notice'], '/privacy' => ['Datenschutzerklärung', 'Privacy policy']] as $url => [$german, $english]) {
            $this->get($url, ['Accept-Language' => 'de'])->assertOk()->assertSee($german)->assertSee('12345 Example Town')->assertSee('operator@example.com');
            $this->get($url, ['Accept-Language' => 'es'])->assertOk()->assertSee($english);
        }

        $this->get('/privacy')->assertSee('Example Hosting, Germany')->assertSee('Example Mail, Germany')->assertSee('Art. 28');
        $this->get('/register')->assertSee(route('legal.privacy'));
        $this->actingAs(User::factory()->create())->get('/profile')->assertSee(route('legal.privacy'));
    }
}
