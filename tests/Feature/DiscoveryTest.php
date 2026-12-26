<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_public_installation_can_be_found(): void
    {
        $this->seed(CategorySeeder::class);
        $this->openRegistration();

        $this->get('/robots.txt')->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8')
            ->assertSee('Sitemap: '.url('/sitemap.xml'));

        $sitemap = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $urls = array_map('strval', iterator_to_array(simplexml_load_string($sitemap->getContent())->url, false) ?: []);
        $this->assertCount(6, $urls);
        $sitemap->assertSee('<loc>'.url('/de').'</loc>', false);

        $llms = $this->get('/llms.txt')->assertOk()->assertSee('# Holdout', false)->assertSee(': 2 l', false);
        $this->assertStringNotContainsString('&', $llms->getContent());
    }

    public function test_a_private_installation_does_not_advertise_itself(): void
    {
        User::factory()->create();

        $this->get('/robots.txt')->assertOk()->assertDontSee('Sitemap');
        $this->get('/sitemap.xml')->assertNotFound();
        $this->get('/llms.txt')->assertNotFound();
    }
}
