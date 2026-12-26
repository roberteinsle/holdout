<?php

namespace App\Http\Controllers;

use App\Registries\CategoryDefinition;
use App\Registries\CategoryRegistry;
use App\Support\Locales;
use App\Support\Registration;
use Illuminate\Http\Response;

/** For search engines and AI assistants: robots.txt, sitemap.xml and llms.txt describe the landing page. */
class DiscoveryController extends Controller
{
    public function robots(): Response
    {
        $lines = ['User-agent: *', 'Disallow:'];

        if (Registration::isPublic()) {
            array_push($lines, '', 'Sitemap: '.url('/sitemap.xml'));
        }

        return $this->text(implode("\n", $lines)."\n");
    }

    public function sitemap(): Response
    {
        abort_unless(Registration::isPublic(), 404);

        $xml = view('landing.sitemap', [
            'urls' => [url('/'), ...array_map(fn (string $code): string => route('landing', $code), Locales::codes())],
        ])->render();

        // The XML declaration is added here: in a Blade file, PHP could take it for its own opening tag.
        return response('<?xml version="1.0" encoding="UTF-8"?>'."\n".$xml)
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }

    public function llms(CategoryRegistry $categories): Response
    {
        abort_unless(Registration::isPublic(), 404);

        return $this->text(view('landing.llms', [
            'categories' => $categories->all()->filter(fn (CategoryDefinition $category): bool => $category->hasTarget()),
            'languages' => Locales::SUPPORTED,
            'source' => rtrim((string) config('holdout.source_url'), '/'),
        ])->render());
    }

    private function text(string $content): Response
    {
        return response($content)->header('Content-Type', 'text/plain; charset=utf-8');
    }
}
