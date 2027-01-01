{{-- Plain text for AI assistants, always English. No user input in here, so nothing is escaped. --}}
# Holdout

> Free web app to build and maintain a family emergency food and water supply. Scan barcodes with the phone camera, track best-before dates, and see how many days the supply lasts for the household and which category runs out first. Mobile first, sign-in without passwords, interface in English, German, Spanish, Portuguese and French. In an emergency it works without a server through a paper printout and an offline copy on every phone.

- Website: {!! url('/') !!}
@if (\App\Support\Registration::isOpenToEveryone())
- Access: anyone can create an account at {!! route('register') !!}
@elseif (\App\Support\Registration::takesRequests())
- Access: request an invitation at {!! route('invitation-request') !!}, or host it yourself
@else
- Access: no new accounts at the moment
@endif
- Terms of use (minimum age {{ \App\Support\Registration::MINIMUM_AGE }}): {!! route('legal.terms') !!}
- Privacy policy: {!! route('legal.privacy') !!}
@if ($source)
- Source code (AGPL-3.0), can be self-hosted: {!! $source !!}
- Handbook: {!! $source !!}/tree/main/handbuch
- Installation guide: {!! $source !!}/blob/main/handbuch/Installation.md
@endif

## Website by language

@foreach ($languages as $code => $language)
- [{!! $language !!}]({!! route('landing', $code) !!})
@endforeach

## Features

- Dashboard: days of supply, the category that runs out first, what to eat soon, recent activity, quick scan
- Household: number of adults and children, target days (default 14; the German BBK recommends 10), "eat soon" window, stock against target per category
- Target amounts: (adults × need per adult + children × need per child) × target days, with the daily values per person from the stock calculator of the German Federal Office for Agriculture and Food (BLE)
- Products and scanning: barcode lookup via Open Food Facts, product photos, package sizes in g/kg/ml/l
@if (config('services.openrouter.enabled'))
- Filling in from photos (optional): an AI model reads name, size, category and best-before date from photos of the package; each person connects their own OpenRouter account and pays it directly
@endif
- Batches: number of packages and best-before date; expired food is shown but never counted
- Storage locations, and a history of what was added, eaten, thrown away or corrected, and by whom
- Shopping list: what is missing per category to reach the target, to share or copy
- Equipment: checklists for home pharmacy, power outage, hygiene, documents, cash, grab bag, fire safety and staying informed (BBK guidance), with expiry dates, check intervals and a check log
- Printout: A4 paper emergency copy in black and white with need per day, what to eat first and stock by location
- Offline copy: every phone keeps the printout content and opens it automatically when the server cannot be reached
- Family: invitations by email, owner and member roles; every household is kept separate from all others
- Your data: download everything as a file, delete account and household at any time
- Price: free, no ads

## Daily amounts per person

Children up to 12 years count like adults for food and need less to drink. Drinks include 0.5 l per person for cooking.

@foreach ($categories as $category)
- {!! $category->name !!}: {!! $category->perAdultDay !!} {!! $category->unit !!} per adult, {!! $category->perChild() !!} {!! $category->unit !!} per child
@endforeach

## Sources

- [BLE stock calculator, daily amounts](https://www.ernaehrungsvorsorge.de/private-vorsorge/notvorrat/vorratskalkulator/) (German)
- [BBK, stocking up for emergencies](https://www.bbk.bund.de/DE/Warnung-Vorsorge/Vorsorge/So-koennen-Sie-sich-vorbereiten/Bevorraten/bevorraten_node.html) (German)
