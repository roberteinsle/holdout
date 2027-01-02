# Development

## Stack

Laravel 13, Filament 5, PHP 8.5, PostgreSQL in production and development, in-memory SQLite in tests (CI also runs the tests against PostgreSQL). Frontend assets are built with Vite and Tailwind CSS 4.

The PHP version appears in exactly three places that change together: `Dockerfile` (`ARG PHP_VERSION`), `composer.json` and `.devcontainer/devcontainer.json`.

## Local setup

The devcontainer (GitHub Codespaces or VS Code) provides PHP, Composer, Node and Docker.

```bash
cp .env.example .env
docker compose up -d                        # app on http://localhost:8080 + PostgreSQL
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan db:seed --class=DemoSeeder
npm ci && npm run build
```

`DemoSeeder` creates a demo household with `owner@example.com` and `member@example.com`. With `MAIL_MAILER=log`, sign-in links appear in `storage/logs/laravel.log`.

## Tests and code style

```bash
vendor/bin/pint          # format
php artisan test         # feature tests, in-memory SQLite
```

CI runs Pint in test mode and the test suite on every push and pull request.

## Conventions

- Every input is validated on the server; use validated data only.
- Every route that calls an external API (e.g. Open Food Facts) or does expensive work has a rate limit.
- No API keys or secrets in the frontend; `VITE_*` variables are public.
- All UI text is translatable: English source strings with `__()`, translations in `lang/{de,es,pt,fr}.json`. English is the main language and the fallback. `tests/Feature/LocaleTest.php` fails when a string (or a category name) is missing in one of the languages.
- Laravel's own texts (validation messages etc.) come from [Laravel Lang](https://laravel-lang.com) (`laravel-lang/common`, dev dependency) and are committed in `lang/<locale>/`. Update them with `php artisan lang:update`; a new language with `php artisan lang:add <code>` plus an entry in `App\Support\Locales`.
- Forms: every field has a visible label. Filament pages warn about unsaved entries (`unsavedChangesAlerts()`; own pages with a form use `HasUnsavedDataChangesAlert` and call `rememberData()` after saving), and `resources/js/unsaved-changes.js` asks the same on links, because iPhones never show the browser's warning. Guest forms are sent once (`resources/js/submit-once.js`, the button's `data-busy` text).
- Waiting: see [Design](Design.md#waiting). `resources/js/page-loading.js` announces the next page through the browser's Navigation API (browsers without it just do not show the hint); a link that answers with a download needs `data-download`. Own submit buttons in a `wire:submit` form need `wire:target` for their spinner.
- No personal data of the maintainer in the repository (code, docs, commits, issues).

## Architecture notes

- **Modules and registries.** Features are split into modules in `app/Modules/<Name>/`, each with a service provider listed in `bootstrap/providers.php`. Modules register their parts in the registries in `app/Registries/`: `CategoryRegistry` (supply categories), `NavigationRegistry` (Filament resources and pages, read by the panel provider, and with `tab()` the places in the tab bar on phones, read by `App\Support\TabBar`) `ProductLookupRegistry` (product data sources by barcode, implementing `ProductLookup` and returning `ProductInfo`) `PhotoReaderRegistry` (reads product details from photos, implementing `PhotoReader` and returning `PhotoReading`) `StockRegistry` (stock per category, implementing `StockSource` and returning `StockAmount` with usable and expired amounts) `DashboardRegistry` (Filament widgets on the dashboard; order from each widget's `$sort`; core registers `SupplyStatusWidget` itself) and `PrintoutRegistry` (sections of the paper emergency copy, implementing `PrintSection`; core registers `SupplySection` itself). Core code and other modules only read from the registries and never use a module directly; `tests/Unit/ArchitectureTest.php` enforces this. A module keeps its models, policies, Filament resources and migrations in its own folder (migrations via `loadMigrationsFrom`); factories stay in `database/factories`. Further registries are added with their first use.
- **Modules so far.** `Supply`: food and water categories. `Inventory`: products, batches, locations, movements. `OpenFoodFacts`: barcode lookup with a local cache (`off_cache`), rate limit and offline fallback; tests fake the HTTP calls. `OpenRouter`: reads packages from photos with each person's own key (`openrouter_connections`, encrypted), registered as the `PhotoReader` in the `PhotoReaderRegistry`; the forms get a checked `PhotoReading` through Inventory's `ReadPhotosAction`. `Equipment`: non-food checklists (areas from the BBK guidance, suggestions in `Support/Suggestions`, status, check log), connected through the `NavigationRegistry` and the `PrintoutRegistry`.
- **Scanner.** `resources/js/scanner.js` (zxing, loaded only on the Scan page via `@vite`) exposes `window.holdoutScanner`; the page waits for it, because the module may load after Alpine. Module views are loaded with `loadViewsFrom` (`inventory::scan`); the Filament theme also scans `app/Modules/**` for Tailwind classes.
- **Files.** The `data` disk (`storage/app/data`, on the `app-storage` volume) is private and served only through signed temporary URLs at `/files` (Laravel's `serve` option). Product photos live in `product-images/`, Open Food Facts downloads in `off-images/`.
- **Barcodes** are normalized to 13 digits by `App\Support\Barcode`.
- **Targets.** `App\Support\SupplyTargets` calculates the target amount per category from the household size and target days, reading only the `CategoryRegistry`. `App\Support\SupplyStatus` sets it against the stock from the `StockRegistry` (`CategoryStatus`: percent, days, missing, `StockLevel`) and gives the days of supply (the smallest category).
- **Categories.** The supply module registers the food and water categories with the BLE values. `CategorySeeder` syncs them into the `categories` table; the container runs `migrate --seed` on every start, so `DatabaseSeeder` must stay idempotent and never create demo data (that is `DemoSeeder`).

- **Sign-in.** No passwords: passkeys (`laravel/passkeys`, `resources/js/passkeys.js`), email links (`LoginToken`, 15 minutes, single use, hashed) and an authenticator app (`App\Support\Totp`, encrypted secret, recovery codes). Changing sign-in methods needs a recent sign-in (`auth.password_confirmed_at`), which all three methods set. Invitations (`Invitation`, 7 days) let the owner add people.
- **Deployment** follows the GitHub → GHCR → Coolify standard: `deploy/docker-compose.coolify.yml` (app + queue worker), PostgreSQL as a separate Coolify resource on the external `coolify` network, environment from Coolify. The container runs migrations and `CategorySeeder` on every start (`migrate --seed`).

## Documentation workflow

- `handbuch/<Page>.md` holds all details and is the source of the wiki. Always English.
- `README.md` stays short: only updated for a new module or a changed quick start.
- The wiki is generated, never edited by hand. The workflow `.github/workflows/wiki.yml` rebuilds it with `scripts/build-wiki.py` whenever `handbuch/` changes on `main`; it can also be started by hand under **Actions → Wiki → Run workflow**.

## Landing page

On a [public installation](Installation.md#public-installation), visitors see the landing page at `/`. It introduces Holdout to new users and ends with two ways to start: an invitation (or an account, depending on who can register) and hosting it yourself.

- **App screenshots:** real screens with sample data, per language and colour scheme; see [Design](Design.md#app-screenshots-on-the-landing-page).
- **Files:** `resources/views/landing/page.blade.php`, `resources/js/landing.js`, texts in `lang/*.json`.
- **Navigation:** lies over the photo and gets a solid background once the page is scrolled. On small screens the sections are in a full-screen menu, a native popover that works without JavaScript.
- **Hero:** full-screen photo in `public/landing/`, a wide one and a tall one for phones and upright tablets, each as AVIF and WebP in two widths. The position of the flickering light is set in the coordinates of the photos; when a photo changes, adjust the two `hero-glow` circles in `page.blade.php`. The three facts (days, drinks, price) are part of the hero on every screen size; the tall photo ends 5rem above the bottom to make room for them.
- **Content:** benefits, three steps, the daily amounts per person from the `CategoryRegistry` and an FAQ. When a feature changes, update the page and `llms.blade.php` together with the handbook.
- **SEO and GEO:** one address per language with `hreflang`, Open Graph image (`public/og.png`), JSON-LD built from the visible FAQ and naming the operator (only the name, from the legal details in the admin area), `/robots.txt`, `/sitemap.xml` and `/llms.txt`, a plain-text summary for AI assistants with links to every language, the daily amounts and their sources (plus source code and handbook when `HOLDOUT_SOURCE_URL` is set). Private installations have no sitemap and no `llms.txt`.
