<?php

namespace App\Support;

use App\Registries\CategoryDefinition;
use App\Registries\CategoryRegistry;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The public page for visitors. "/" follows the browser's language, "/de" etc. are fixed (for links and search engines). */
class LandingPage
{
    public static function response(Request $request, ?string $locale = null): Response
    {
        if ($locale !== null) {
            app()->setLocale($locale);
        }

        return response()
            ->view('landing.page', [
                'canRegister' => Registration::isOpenToEveryone(),
                'canRequest' => Registration::takesRequests(),
                'canonical' => $locale === null ? url('/') : url('/'.$locale),
                'categories' => app(CategoryRegistry::class)->all()->filter(fn (CategoryDefinition $category): bool => $category->hasTarget())->values(),
            ])
            ->header('Vary', 'Accept-Language, Cookie');
    }
}
