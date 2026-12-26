@php
    use App\Support\Locales;
    use Illuminate\Support\Number;

    $amount = fn (float $value, string $unit): string => Number::format($value, maxPrecision: $value < 0.1 ? 3 : 2, locale: app()->getLocale()).' '.$unit;
    $button = 'button-md inline-flex min-h-11 items-center justify-center rounded-lg px-3 py-2 transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';
    $primary = $button.' bg-primary text-on-primary hover:bg-primary-hover';
    $link = 'text-primary underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';
    $source = config('holdout.source_url');

    $benefits = [
        ['barcode', __('Scan instead of typing'), __('Point your phone at the barcode. Open Food Facts fills in name, package size and photo.')],
        ['scales', __('Amounts that fit your household'), __('Enter adults, children and target days. Holdout works out how much you need per category.')],
        ['clock-countdown', __('Eat it before it expires'), __('The list of what to eat soon shows what to use next. Expired food never counts towards your days.')],
        ['users-three', __('The whole family joins in'), __('Invite your family by email. Everyone sees the same supply and what was taken out.')],
    ];
    $steps = [
        [__('Create your household'), __('Enter a name and who lives with you. You sign in with a link by email, without a password.')],
        [__('Scan what you have'), __('Add the number of packages, the best before date and where they are stored.')],
        [__('Fill the gaps'), __('The shopping list shows what is still missing for your target days.')],
    ];
    $questions = [
        [__('What does Holdout cost?'), __('Nothing. Holdout is free software without ads, and you never enter payment details.')],
        [__('Who can see our supply?'), __('In the app, only the people in your household. Every household is kept separate from all others.')],
        [__('Does it work without power or internet?'), __('The printout and the offline copy on your phone do. To change your supply you need a connection.')],
        [__('How many days should the supply last?'), __('The German civil protection office (BBK) recommends ten days if possible and says that three days already help a lot. You set your own target.')],
        [__('Can I take my data with me or delete it?'), __('Yes. On your profile page you download everything as a file or delete your account and household right away.')],
        [__('Can I run Holdout on my own server?'), __('Yes. The source code is open under the AGPL 3.0 license.')],
    ];
    $title = __('Holdout: the emergency supply app for your family');
    $description = __('Plan your family emergency supply: scan food, keep an eye on best before dates and see how many days it lasts. Free, with a printout for power cuts.');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical }}">
    @foreach (Locales::codes() as $code)
        <link rel="alternate" hreflang="{{ $code }}" href="{{ route('landing', $code) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Holdout">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ asset('og.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'WebApplication', 'name' => 'Holdout', 'url' => url('/'), 'description' => $description, 'applicationCategory' => 'LifestyleApplication', 'operatingSystem' => 'Web', 'inLanguage' => Locales::codes(), 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR']],
            ['@type' => 'FAQPage', 'mainEntity' => array_map(fn (array $q): array => ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]], $questions)],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @include('partials.head-icons')
    @vite(['resources/css/app.css', 'resources/js/landing.js'])
</head>
<body class="bg-page text-fg antialiased">
    <a href="#main" class="button-md sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-20 focus:rounded-lg focus:bg-card focus:px-3 focus:py-2">{{ __('Skip to content') }}</a>

    <header class="sticky top-2 z-10 mx-auto mt-2 w-fit max-w-full px-4">
        <div class="flex items-center gap-4 rounded-2xl border border-line bg-page/80 p-2 backdrop-blur-lg sm:gap-8">
            <a href="{{ url('/') }}" aria-label="Holdout" class="pl-2">
                <picture>
                    <source srcset="{{ asset('logo-dark.svg') }}" media="(prefers-color-scheme: dark)">
                    <img src="{{ asset('logo.svg') }}" alt="Holdout" class="h-8 w-auto">
                </picture>
            </a>
            <a href="{{ route('login') }}" class="{{ $button }} text-primary hover:bg-surface/40">{{ __('Sign in') }}</a>
        </div>
    </header>

    <main id="main">
        <section class="mx-auto grid max-w-6xl items-center gap-12 px-4 pt-12 pb-16 md:pt-20 md:pb-24 lg:grid-cols-[1fr_20rem]">
            <div class="max-w-[680px]">
                <h1 class="heading-1 text-balance">{{ __('Your family emergency supply.') }} <span class="block text-primary">{{ __('Know how many days it lasts.') }}</span></h1>
                <p class="title-2 mt-6 text-pretty text-fg-muted">{{ __('Scan what is on your shelf, enter the best before date and see what runs out first. For families who want to be prepared without a spreadsheet.') }}</p>
                <div class="mt-8">
                    @if ($canRegister)
                        <a href="{{ route('register') }}" class="{{ $primary }}">{{ __('Create a free account') }}</a>
                    @else
                        <p class="body-2">{{ __('New accounts are paused at the moment. Please try again later.') }}</p>
                    @endif
                </div>
                <p class="body-6 mt-4 text-pretty text-fg-muted">{{ __('Calculated with the daily amounts of the German food agency (BLE).') }}</p>
            </div>

            <div role="img" aria-label="{{ __('Example: the supply lasts 9 of 14 days, and drinks run out first.') }}" class="mx-auto w-full max-w-xs rounded-3xl border border-line bg-surface/40 p-3">
                <div aria-hidden="true" class="rounded-xl bg-card p-4">
                    <p class="caption-4 text-fg-muted">{{ __('Example') }}</p>
                    <p class="heading-6 mt-2 flex gap-2"><x-landing-icon name="warning" class="mt-1 size-5 shrink-0" /> {{ __('Your supply lasts :days of :target days.', ['days' => 9, 'target' => 14]) }}</p>
                    <p class="body-6 mt-2 text-fg-muted">{{ __('Runs out first: :category', ['category' => __('Drinks')]) }}</p>
                    @foreach ($categories->take(5) as $category)
                        @php($percent = [64, 100, 86, 71, 100][$loop->index])
                        <div class="body-6 mt-4 flex justify-between gap-4"><span>{{ __($category->name) }}</span><span class="flex shrink-0 items-center gap-1 whitespace-nowrap">@if ($percent < 80)<x-landing-icon name="warning" class="size-4" />@endif{{ $percent }} %</span></div>
                        <div class="mt-1 h-2 rounded-full bg-surface/60"><div class="h-2 rounded-full {{ $percent < 80 ? 'bg-warn' : 'bg-ok' }}" style="width: {{ $percent }}%"></div></div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="bg-surface/30">
            <div class="mx-auto max-w-6xl px-4 py-16 md:py-24" data-reveal>
                <h2 class="heading-3 max-w-[680px] text-balance">{{ __('A supply that stays fresh instead of forgotten') }}</h2>
                <div class="mt-10 grid gap-10 sm:grid-cols-2">
                    @foreach ($benefits as [$icon, $heading, $text])
                        <div class="flex gap-4">
                            <x-landing-icon :name="$icon" class="size-8 shrink-0 text-primary" />
                            <div>
                                <h3 class="title-2">{{ $heading }}</h3>
                                <p class="body-3 mt-1 max-w-prose text-pretty text-fg-muted">{{ $text }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-4 py-16 md:py-24" data-reveal>
            <h2 class="heading-3 text-balance">{{ __('Ready in three steps') }}</h2>
            <ol class="mt-10 grid gap-8 md:grid-cols-3">
                @foreach ($steps as [$heading, $text])
                    <li>
                        <span class="heading-3 text-primary" aria-hidden="true">{{ $loop->iteration }}</span>
                        <h3 class="title-2 mt-2">{{ $heading }}</h3>
                        <p class="body-3 mt-1 text-pretty text-fg-muted">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="bg-primary text-on-primary">
            <div class="mx-auto max-w-6xl px-4 py-16 md:py-24">
                @php($tagline = __('In a power cut, no app will help you. A sheet of paper will.'))
                <h2 class="heading-1 max-w-[680px] text-balance">@foreach (explode(' ', $tagline) as $word)<span data-word>{{ $word }}</span> @endforeach</h2>
                <p class="title-2 mt-6 max-w-[680px] text-pretty">{{ __('That is why Holdout keeps two copies that need no server.') }}</p>
                <ul class="mt-8 grid gap-6 sm:grid-cols-2">
                    <li class="flex gap-4"><x-landing-icon name="printer" class="size-8 shrink-0" /><span class="body-3 text-pretty">{{ __('A printout for your emergency folder: how long the supply lasts, what to eat first and where everything is.') }}</span></li>
                    <li class="flex gap-4"><x-landing-icon name="device-mobile" class="size-8 shrink-0" /><span class="body-3 text-pretty">{{ __('An offline copy on every phone that opens on its own when the server cannot be reached.') }}</span></li>
                </ul>
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-4 py-16 md:py-24" data-reveal>
            <h2 class="heading-3 max-w-[680px] text-balance">{{ __('How much food and water do we need?') }}</h2>
            <div class="mt-10 overflow-x-auto rounded-2xl border border-line">
                <table class="body-6 w-full md:text-base text-left">
                    <thead>
                        <tr class="bg-surface/30">
                            <th scope="col" class="p-2 md:p-3 font-semibold">{{ __('Category') }}</th>
                            <th scope="col" class="p-2 md:p-3 text-right font-semibold">{{ __('Per adult and day') }}</th>
                            <th scope="col" class="p-2 md:p-3 text-right font-semibold">{{ __('2 adults and 1 child, 10 days') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr class="border-t border-line/50">
                                <td class="p-2 md:p-3">{{ __($category->name) }}</td>
                                <td class="p-2 md:p-3 text-right whitespace-nowrap tabular-nums">{{ $amount($category->perAdultDay, $category->unit) }}</td>
                                <td class="p-2 md:p-3 text-right whitespace-nowrap tabular-nums">{{ $amount(round((2 * $category->perAdultDay + $category->perChild()) * 10, 1), $category->unit) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="body-6 mt-4 text-pretty text-fg-muted">
                {{ __('Children up to 12 years count like adults for food. Drinks include 0.5 l per person for cooking.') }}
                {{ __('Sources:') }}
                <a class="{{ $link }}" href="https://www.ernaehrungsvorsorge.de/private-vorsorge/notvorrat/vorratskalkulator/">BLE</a>,
                <a class="{{ $link }}" href="https://www.bbk.bund.de/DE/Warnung-Vorsorge/Vorsorge/So-koennen-Sie-sich-vorbereiten/Bevorraten/bevorraten_node.html">BBK</a>
            </p>
        </section>

        <section class="bg-surface/30">
            <div class="mx-auto max-w-3xl px-4 py-16 md:py-24" data-reveal>
                <h2 class="heading-3 text-balance">{{ __('Frequently asked questions') }}</h2>
                <div class="mt-10 space-y-3">
                    @foreach ($questions as [$question, $answer])
                        <details class="rounded-2xl border border-line bg-card p-4" @if ($loop->first) open @endif>
                            <summary class="title-2 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">{{ $question }}</summary>
                            <p class="body-3 mt-2 text-pretty text-fg-muted">{{ $answer }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-3xl px-4 py-16 text-center md:py-24" data-reveal>
            <h2 class="heading-3 text-balance">{{ __('Start with what is already in your kitchen') }}</h2>
            <p class="title-2 mt-4 text-pretty text-fg-muted">{{ __('Free of charge, and you can delete everything at any time.') }}</p>
            @if ($canRegister)
                <a href="{{ route('register') }}" class="{{ $primary }} mt-8">{{ __('Create a free account') }}</a>
            @endif
        </section>
    </main>

    <footer class="border-t border-line">
        <div class="body-6 mx-auto flex max-w-6xl flex-col gap-6 px-4 py-8 text-fg-muted md:flex-row md:justify-between">
            <nav class="flex flex-wrap gap-x-6 gap-y-3" aria-label="{{ __('Legal') }}">
                <a class="underline" href="{{ route('legal.notice') }}">{{ __('Legal notice') }}</a>
                <a class="underline" href="{{ route('legal.privacy') }}">{{ __('Privacy policy') }}</a>
                @if ($source)
                    <a class="underline" href="{{ $source }}">{{ __('Source code') }}</a>
                @endif
            </nav>
            <nav class="flex flex-wrap gap-x-6 gap-y-3" aria-label="{{ __('Language') }}">
                @foreach (Locales::SUPPORTED as $code => $name)
                    <a href="{{ route('landing', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}" @class(['underline' => $code !== app()->getLocale(), 'font-semibold text-fg' => $code === app()->getLocale()]) @if ($code === app()->getLocale()) aria-current="true" @endif>{{ $name }}</a>
                @endforeach
            </nav>
        </div>
    </footer>
</body>
</html>
