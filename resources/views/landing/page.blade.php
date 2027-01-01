@php
    use App\Support\Locales;
    use App\Support\Operator;
    use Illuminate\Support\Number;

    $amount = fn (float $value, string $unit): string => Number::format($value, maxPrecision: $value < 0.1 ? 3 : 2, locale: app()->getLocale()).' '.$unit;
    $button = 'button-md inline-flex min-h-11 items-center justify-center rounded-full px-6 py-2 transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';
    $primary = $button.' bg-primary text-on-primary hover:bg-primary-hover';
    // The hero and the navigation lie on a dark photo in both colour schemes, so they use fixed colours.
    $focusOnPhoto = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sand';
    $primaryOnPhoto = 'button-md inline-flex items-center justify-center gap-2 rounded-full bg-sand text-ink transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-white active:scale-[0.98] '.$focusOnPhoto;
    $link = 'text-primary underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';
    $source = rtrim((string) config('holdout.source_url'), '/');
    // The one thing a visitor can do here, as chosen in the admin area; null while nobody new can join.
    $join = match (true) {
        $canRegister => ['url' => route('register'), 'label' => __('Create a free account')],
        $canRequest => ['url' => route('invitation-request'), 'label' => __('Request an invitation')],
        default => null,
    };

    $sections = [
        '#features' => __('Features'),
        '#steps' => __('How it works'),
        '#amounts' => __('Amounts per person'),
        '#questions' => __('Questions'),
    ];
    $drinks = $categories->first(fn ($category): bool => $category->unit === 'l');
    $facts = [
        [trans_choice(':count day|:count days', 10), __('is what the German civil protection office (BBK) recommends')],
        [$amount($drinks->perAdultDay, $drinks->unit), __('of drinks per adult and day, cooking included')],
        [Number::currency(0, 'EUR', app()->getLocale(), 0), __('without ads and without payment details')],
    ];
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
        ...($canRequest ? [[__('How do I get an account?'), __('Request an invitation with the short form. You then get a link by email to create your account. Or run Holdout on your own server.')]] : []),
        [__('What does Holdout cost?'), __('Nothing. Holdout is free software without ads, and you never enter payment details.')],
        [__('Who can see our supply?'), __('In the app, only the people in your household. Every household is kept separate from all others.')],
        [__('Does it work without power or internet?'), __('The printout and the offline copy on your phone do. To change your supply you need a connection.')],
        [__('How many days should the supply last?'), __('The German civil protection office (BBK) recommends ten days if possible and says that three days already help a lot. You set your own target.')],
        [__('Can I take my data with me or delete it?'), __('Yes. On your profile page you download everything as a file or delete your account and household right away.')],
        [__('Can I run Holdout on my own server?'), __('Yes. The source code is open under the AGPL 3.0 license.')],
    ];
    $title = __('Emergency supply app for families | Holdout');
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
    {{-- @@ because @context is a Blade directive. The operator can be a person or an organization; only the name belongs in here. --}}
    <script type="application/ld+json">{!! json_encode([
        '@@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'WebApplication', 'name' => 'Holdout', 'url' => url('/'), 'description' => $description, 'applicationCategory' => 'LifestyleApplication', 'operatingSystem' => 'Web', 'inLanguage' => Locales::codes(), 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'], 'provider' => ['@type' => ['Person', 'Organization'], 'name' => Operator::get('name')]],
            ['@type' => 'FAQPage', 'mainEntity' => array_map(fn (array $q): array => ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]], $questions)],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @include('partials.head-icons')
    @vite(['resources/css/app.css', 'resources/js/landing.js'])
</head>
<body class="bg-page text-fg antialiased">
    <a href="#main" class="button-md sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-20 focus:rounded-lg focus:bg-card focus:px-3 focus:py-2">{{ __('Skip to content') }}</a>

    {{-- Marks the top of the page: once it is out of view, the navigation gets a solid background (landing.js). --}}
    <div data-top class="absolute top-0 h-8 w-px" aria-hidden="true"></div>

    <header class="site-header fixed inset-x-0 top-0 z-10 text-white">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-2 px-4 md:h-20 md:gap-6 md:px-8">
            <a href="{{ url('/') }}" aria-label="Holdout" class="shrink-0 rounded-lg {{ $focusOnPhoto }}">
                <img src="{{ asset('logo-dark.svg') }}" alt="Holdout" class="h-9 w-auto">
            </a>
            <nav class="hidden items-center gap-8 lg:flex" aria-label="{{ __('Main navigation') }}">
                @foreach ($sections as $anchor => $label)
                    <a href="{{ $anchor }}" class="nav-link title-3 rounded-sm py-2 text-white/80 transition-colors duration-300 hover:text-white {{ $focusOnPhoto }}">{{ $label }}</a>
                @endforeach
            </nav>
            <div class="flex items-center gap-2 md:gap-4">
                <a href="{{ route('login') }}" class="button-md inline-flex min-h-11 items-center rounded-full px-3 whitespace-nowrap transition-colors duration-300 hover:text-sand {{ $focusOnPhoto }}">{{ __('Sign in') }}</a>
                @if ($join)
                    <a href="{{ $join['url'] }}" class="{{ $primaryOnPhoto }} min-h-11 px-5 whitespace-nowrap max-md:hidden">{{ $canRegister ? __('Get started') : $join['label'] }}</a>
                @endif
                <button type="button" popovertarget="menu" aria-label="{{ __('Open menu') }}" class="menu-toggle lg:hidden {{ $focusOnPhoto }}"><span></span><span></span></button>
            </div>
        </div>
    </header>

    {{-- A native popover: opens, closes and reacts to Escape without JavaScript. --}}
    <div id="menu" popover class="site-menu text-white">
        <div class="flex h-16 items-center justify-between px-4 md:h-20 md:px-8">
            <img src="{{ asset('logo-dark.svg') }}" alt="Holdout" class="h-9 w-auto">
            <button type="button" popovertarget="menu" popovertargetaction="hide" aria-label="{{ __('Close menu') }}" class="menu-toggle is-open {{ $focusOnPhoto }}"><span></span><span></span></button>
        </div>
        <nav class="flex flex-col px-4 pt-8 pb-12 md:px-8" aria-label="{{ __('Main navigation') }}">
            @foreach ($sections as $anchor => $label)
                <a href="{{ $anchor }}" class="heading-3 border-b border-white/15 py-4 {{ $focusOnPhoto }}">{{ $label }}</a>
            @endforeach
            @if ($join)
                <a href="{{ $join['url'] }}" class="{{ $primaryOnPhoto }} mt-8 min-h-12 px-6">{{ $join['label'] }}</a>
            @endif
        </nav>
    </div>

    <main id="main">
        <section class="hero relative isolate flex min-h-svh flex-col overflow-hidden bg-ink text-white">
            <picture>
                @foreach (['avif', 'webp'] as $format)
                    <source media="(max-width: 767px), (orientation: portrait)" type="image/{{ $format }}" srcset="{{ asset("landing/shelf-tall-800.{$format}") }} 800w, {{ asset("landing/shelf-tall-1200.{$format}") }} 1200w" sizes="100vw">
                    <source type="image/{{ $format }}" srcset="{{ asset("landing/shelf-wide-1280.{$format}") }} 1280w, {{ asset("landing/shelf-wide-2560.{$format}") }} 2560w" sizes="100vw">
                @endforeach
                <img src="{{ asset('landing/shelf-wide-1280.webp') }}" alt="{{ __('Pantry shelf with tins, preserving jars and water bottles, lit by a lantern') }}" width="2560" height="1440" fetchpriority="high" class="absolute inset-0 -z-10 size-full object-cover object-right tall:h-[calc(100%-5rem)] tall:object-bottom">
            </picture>
            {{-- Flickering light, placed on the lantern in the coordinates of the two photos. --}}
            <svg aria-hidden="true" class="hero-glow tall:hidden" viewBox="0 0 2560 1440" preserveAspectRatio="xMaxYMid slice"><circle cx="1952" cy="770" r="620" fill="url(#glow)"/><defs><radialGradient id="glow"><stop stop-color="#ffb35c" stop-opacity=".55"/><stop offset=".35" stop-color="#ff9a3c" stop-opacity=".18"/><stop offset="1" stop-color="#ff9a3c" stop-opacity="0"/></radialGradient></defs></svg>
            <svg aria-hidden="true" class="hero-glow hidden tall:block" viewBox="0 0 1200 2000" preserveAspectRatio="xMidYMax slice"><circle cx="600" cy="1540" r="620" fill="url(#glow)"/></svg>
            <div class="hero-shade" aria-hidden="true"></div>

            <div class="mx-auto flex w-full max-w-7xl flex-1 flex-col justify-center px-4 pt-24 pb-10 md:px-8 md:pt-28 tall:justify-start tall:md:pt-40">
                <div class="hero-text max-w-[680px]">
                    <h1 class="display-1">{{ __('Power out.') }} <span class="block text-sand">{{ __('Pantry full.') }}</span></h1>
                    <p class="title-2 mt-6 max-w-[34rem] text-pretty text-white/90 md:text-xl">{{ __('Holdout shows your family how many days your emergency supply lasts, what expires soon and what is still missing.') }}</p>
                    <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">
                        @if ($join)
                            <a href="{{ $join['url'] }}" class="{{ $primaryOnPhoto }} min-h-12 px-6 md:min-h-14 md:px-8">{{ $join['label'] }} <x-landing-icon name="arrow-right" class="size-5" /></a>
                        @else
                            <p class="body-2">{{ __('New accounts are paused at the moment. Please try again later.') }}</p>
                        @endif
                        <a href="#features" class="button-md inline-flex min-h-11 items-center gap-2 rounded-full transition-colors duration-300 hover:text-sand {{ $focusOnPhoto }}">{{ __('See what it does') }} <x-landing-icon name="arrow-down" class="size-5" /></a>
                    </div>
                </div>
            </div>
            <dl class="hero-facts mx-auto grid w-full max-w-7xl grid-cols-3 gap-4 px-4 pb-6 md:gap-8 md:px-8 md:pb-10">
                @foreach ($facts as [$figure, $meaning])
                    <div class="flex flex-col-reverse justify-end border-t border-white/30 pt-3 md:pt-4">
                        <dt class="mt-1 max-w-64 text-xs hyphens-auto md:hyphens-none text-pretty [hyphenate-limit-chars:12_4_4] text-white/80 md:text-sm">{{ $meaning }}</dt>
                        <dd class="text-xl font-semibold md:text-2xl">{{ $figure }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section id="features" class="scroll-mt-16 bg-surface/30">
            <div class="mx-auto max-w-7xl px-4 py-16 md:px-8 md:py-24" data-reveal>
                <h2 class="heading-2 max-w-[680px] text-balance">{{ __('A supply that stays fresh instead of forgotten') }}</h2>
                <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-[1.2fr_1fr_1fr]">
                <div class="flex flex-col justify-center rounded-3xl bg-olive p-6 md:p-10 sm:col-span-2 lg:col-span-1 lg:row-span-2 lg:p-6">
                    <figure class="mx-auto w-full max-w-xs">
                        <picture>
                            <source srcset="{{ asset('landing/app-'.app()->getLocale().'-dark.webp') }}" media="(prefers-color-scheme: dark)">
                            <img src="{{ asset('landing/app-'.app()->getLocale().'-light.webp') }}" alt="{{ __('Example: the supply lasts 9 of 14 days, and drinks run out first.') }}" width="780" height="1688" loading="lazy" class="h-auto w-full rounded-2xl">
                        </picture>
                        <figcaption class="body-6 mt-3 text-center text-white">{{ __('The app on a phone, with sample data') }}</figcaption>
                    </figure>
                </div>
                    @foreach ($benefits as [$icon, $heading, $text])
                        <div class="flex flex-col rounded-3xl border border-line bg-card p-6">
                            <x-landing-icon :name="$icon" class="size-10 text-primary" />
                            <h3 class="heading-6 mt-6 lg:mt-12">{{ $heading }}</h3>
                            <p class="body-3 mt-2 text-pretty text-fg-muted">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="steps" class="mx-auto max-w-7xl scroll-mt-16 px-4 py-16 md:px-8 md:py-24" data-reveal>
            <h2 class="heading-2 text-balance">{{ __('Ready in three steps') }}</h2>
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

        <section class="bg-olive text-white">
            <div class="mx-auto max-w-7xl px-4 md:px-8 py-16 md:py-24">
                @php($tagline = __('In a power cut, no app will help you. A sheet of paper will.'))
                <h2 class="heading-1 max-w-[680px] text-balance">@foreach (explode(' ', $tagline) as $word)<span data-word>{{ $word }}</span> @endforeach</h2>
                <p class="title-2 mt-6 max-w-[680px] text-pretty">{{ __('That is why Holdout keeps two copies that need no server.') }}</p>
                <ul class="mt-8 grid gap-6 sm:grid-cols-2">
                    <li class="flex gap-4"><x-landing-icon name="printer" class="size-8 shrink-0" /><span class="body-3 text-pretty">{{ __('A printout for your emergency folder: how long the supply lasts, what to eat first and where everything is.') }}</span></li>
                    <li class="flex gap-4"><x-landing-icon name="device-mobile" class="size-8 shrink-0" /><span class="body-3 text-pretty">{{ __('An offline copy on every phone that opens on its own when the server cannot be reached.') }}</span></li>
                </ul>
            </div>
        </section>

        <section id="amounts" class="mx-auto max-w-7xl scroll-mt-16 px-4 py-16 md:px-8 md:py-24" data-reveal>
            <h2 class="heading-2 max-w-[680px] text-balance">{{ __('How much food and water do we need?') }}</h2>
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

        <section id="questions" class="scroll-mt-16 bg-surface/30">
            <div class="mx-auto max-w-3xl px-4 py-16 md:py-24" data-reveal>
                <h2 class="heading-2 text-balance">{{ __('Frequently asked questions') }}</h2>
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

        <section id="start" class="mx-auto max-w-5xl scroll-mt-16 px-4 py-16 md:px-8 md:py-24" data-reveal>
            <h2 class="heading-2 text-center text-balance">{{ __('Start with what is already in your kitchen') }}</h2>
            <p class="title-2 mt-4 text-center text-pretty text-fg-muted">{{ __('Free of charge, and you can delete everything at any time.') }}</p>
            <div @class(['mx-auto mt-10 grid gap-4', 'md:grid-cols-2' => $join && $source, 'max-w-xl' => ! $join || ! $source])>
                @if ($join)
                    <div class="flex flex-col items-start rounded-3xl border border-line bg-card p-6 md:p-8">
                        <h3 class="heading-6">{{ __('Use Holdout here') }}</h3>
                        <p class="body-3 mt-2 mb-6 text-pretty text-fg-muted">{{ $canRegister ? __('Create your account and your household in a minute.') : __('Fill in the short form. You get the invitation by email and then create your household.') }}</p>
                        <a href="{{ $join['url'] }}" class="{{ $primary }} mt-auto">{{ $join['label'] }}</a>
                    </div>
                @endif
                @if ($source)
                    <div class="flex flex-col items-start rounded-3xl border border-line bg-card p-6 md:p-8">
                        <h3 class="heading-6">{{ __('Host it yourself') }}</h3>
                        <p class="body-3 mt-2 mb-6 text-pretty text-fg-muted">{{ __('Holdout is free software. Run it on your own server, for your household or for others.') }}</p>
                        <div class="mt-auto flex flex-wrap items-center gap-x-6 gap-y-2">
                            <a href="{{ $source }}/blob/main/handbuch/Installation.md" class="{{ $button }} border-2 border-primary text-primary hover:bg-primary/10">{{ __('Installation guide') }}</a>
                            @if (Operator::get('server_guide_url'))
                                <a href="{{ Operator::get('server_guide_url') }}" class="{{ $link }} inline-flex min-h-11 items-center">{{ __('Set up a server') }}</a>
                            @endif
                            <a href="{{ $source }}" class="{{ $link }} inline-flex min-h-11 items-center">{{ __('Source code') }}</a>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </main>

    <footer class="border-t border-line">
        <div class="body-6 mx-auto flex max-w-7xl flex-col gap-6 px-4 py-8 text-fg-muted md:px-8 md:flex-row md:justify-between">
            <nav class="flex flex-wrap gap-x-6 gap-y-3" aria-label="{{ __('Legal') }}">
                <a class="underline" href="{{ route('legal.notice') }}">{{ __('Legal notice') }}</a>
                <a class="underline" href="{{ route('legal.terms') }}">{{ __('Terms of use') }}</a>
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
