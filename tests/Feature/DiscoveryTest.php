<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Locales;
use App\Support\Operator;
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
        $llms->assertSee('Drinks: 2 l per adult, 1.5 l per child', false)
            ->assertSee('[Deutsch]('.url('/de').')', false)
            ->assertDontSee('Source code');
        $this->assertStringNotContainsString('&', $llms->getContent());

        config(['holdout.source_url' => 'https://git.example.com/holdout/']);
        $this->get('/llms.txt')->assertSee('https://git.example.com/holdout/tree/main/handbuch', false);
    }

    public function test_the_structured_data_is_valid_in_every_language(): void
    {
        $this->openRegistration();

        foreach (Locales::codes() as $locale) {
            $html = (string) $this->get('/'.$locale)->assertOk()->getContent();
            $this->assertSame(1, preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match));

            $data = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame(['@context', '@graph'], array_keys($data));
            $this->assertSame('https://schema.org', $data['@context']);
            $this->assertSame(['WebApplication', 'FAQPage'], array_column($data['@graph'], '@type'));

            // Of the operator, only the name.
            $this->assertSame(['@type' => ['Person', 'Organization'], 'name' => Operator::get('name')], $data['@graph'][0]['provider']);
            $this->assertStringNotContainsString('operator@example.com', $match[1]);
        }
    }

    public function test_a_private_installation_does_not_advertise_itself(): void
    {
        User::factory()->create();

        $this->get('/robots.txt')->assertOk()->assertDontSee('Sitemap');
        $this->get('/sitemap.xml')->assertNotFound();
        $this->get('/llms.txt')->assertNotFound();
    }
}
