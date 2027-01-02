# holdout

Mobile-first Laravel 13 + Filament 5 app for a family emergency food & water supply.

## Stack and conventions
- PHP 8.5 everywhere. The version lives in exactly three places, changed together:
  `Dockerfile` (`ARG PHP_VERSION`), `composer.json` (`"php": "^8.5"`), `.devcontainer/devcontainer.json`.
- Production: GitHub Actions builds the image (`.github/workflows/build.yml`) and pushes it to GHCR; Coolify
  only pulls (`deploy/docker-compose.coolify.yml`: app + queue worker for mail + scheduler for `holdout:cleanup`) and is triggered by the deploy
  webhook (POST) when `AUTO_DEPLOY=true`. PostgreSQL is a separate Coolify resource (never in the compose file),
  reached over the external `coolify` network. No secrets in the image; environment comes from Coolify. The
  container runs `migrate --seed` on every start. Product photos live on the `app-storage` volume. Proxies are
  trusted (`X-Forwarded-For`/`-Proto` only, never host or prefix) for HTTPS behind Coolify's proxy. Behind Cloudflare, `VisitorAddressBehindCloudflare` restores the visitor's IP for the rate limits.
- Local: `docker compose up -d` (app on :8080 + PostgreSQL), then
  `docker compose exec app composer install` and `docker compose exec app php artisan migrate --seed`.
- Tests use in-memory SQLite (`phpunit.xml`); CI also runs them against PostgreSQL. Before committing:
  `vendor/bin/pint` and `php artisan test`.
- Sign-in without passwords: passkeys (`laravel/passkeys`), magic link (15 min, single use, hashed tokens, same
  answer for unknown addresses), authenticator app (TOTP) as backup with recovery codes. Changing sign-in methods
  needs a recent sign-in (`auth.password_confirmed_at`); passkey, magic-link and code sign-ins all set it.
  One household per installation by default; `HOLDOUT_OPEN_REGISTRATION=true` (`App\Support\Registration`) makes it public
  (many households, landing page), but only with the operator's details (`App\Support\Operator`: saved on the admin page `LegalDetails` in the `settings` table, until then from the environment; own texts are Markdown without HTML; legal pages in `resources/views/legal/`:
  keep the privacy policy true when data handling changes, and the terms when features or conditions change). Registration and invitation show `partials/agreement` (terms, minimum age `Registration::MINIMUM_AGE`, privacy); no date of birth is asked. Guests then get the landing page at `/` (`ShowLandingPage`, `landing/page.blade.php`, `/de` etc.). Households are strictly separated: every new resource, page and query is scoped by `household_id`
  (`HouseholdSeparationTest` checks every panel resource; add new models to its `recordsOf()`). Never reveal whether an
  address has an account. Names that go into emails use the `PlainName` rule. The person who registers (with household size) becomes owner; others
  join by invitation (7 days). Roles owner/member via policies. Mail is queued (worker); links in emails come from `MailLink::to()` (`APP_URL`), never `route()`. Name, language and
  sign-in methods are on one page, `App\Filament\Pages\Profile` (`/profile`, user menu, not in the navigation).
- Admin area: second Filament panel `admin` at `/verwaltung` (`app/Filament/Admin/`), for accounts named in `HOLDOUT_ADMIN_EMAIL`
  (`User::isAdmin()`, confirmed address needed; unrelated to the household role) with a passkey used in this
  session (`RequirePasskey`, `PasskeyProof`, 3 h; the app itself stays signed in). Shows households and accounts across the installation, never
  their supply: modules must not register anything there. Blocking = `blocked_at` on households/users, enforced on every request by
  `SignOutBlocked` (web group and both panels). Who can register on a public installation is chosen there (`RegistrationMode` in the `settings` table: open, invitation = default, closed): `Registration::isPublic()` = public
  installation (landing page, cleanup), `isOpenToEveryone()`, `takesRequests()` (by invitation, needs an admin address). By invitation: `/invitation-request` stores an `InvitationRequest` (separate from a
  household's `Invitation`), the person confirms their address (`confirmed_at`; hidden from the admin until then, 7 days), the admin sends or declines at `/verwaltung/requests`, `/register/{token}` creates the household and deletes the request. No other way may create an account. The email to the admin carries only the name.
- Deleting: accounts and households on the Profile page (recent sign-in needed); `DeleteHousehold` goes through the
  `HouseholdDataRegistry`, `User::deleted` ends sessions. Sign out before deleting the own account (logout saves the user).
- In an emergency only offline processes count (printout, offline copy on phones); the live app is for managing
  the supply in normal times.
- Household size lives in `members` (type adult/child + count, per the roadmap), separate from the people
  who use the app; target days and the "eat soon" window are on `households` (no language there).
- Modules live in `app/Modules/<Name>/` (service provider in `bootstrap/providers.php`) and register into the
  registries in `app/Registries/` (`CategoryRegistry`, `NavigationRegistry` for Filament resources/pages,
  `ProductLookupRegistry` for barcode data sources, `PhotoReaderRegistry` for reading photos, `StockRegistry` for stock per category, `DashboardRegistry` for dashboard widgets: core `SupplyStatusWidget`,
  Inventory quick actions / eat soon / recently; all full width, order by `$sort`; `HouseholdDataRegistry` for the data export (`/export`) and files to delete with a household: every module that stores data registers a `HouseholdData`; `PrintoutRegistry` for printout sections (`PrintSection`): core supply, Inventory eat first / stock by location). Core and other modules only read registries;
  `tests/Unit/ArchitectureTest.php` enforces it. A module owns its models, policies (`Gate::policy`), Filament
  resources and migrations (`loadMigrationsFrom`); factories stay in `database/factories`.
- Phones: tab bar (`App\Support\TabBar`, `partials/tab-bar`) with Start page, tabs from `NavigationRegistry::tab()` (Inventory: Supply, Scan; core: Shopping) and More (opens the sidebar); at most five in total.
  Status is always written out, list actions carry a word (`hd-stacked-btn`), delete dialogs say what is lost. Landing page shows real app screenshots (`public/landing/app-*.webp`, handbuch/Design.md): retake them when the dashboard changes.
- Scan page (Inventory, `inventory::scan` view, `resources/js/scanner.js` with zxing; camera needs HTTPS, manual input
  always works): product in stock -> shown on the page (`productId`) with its batches, `takeOutAction` per batch (a batch
  gone meanwhile throws `ActionNotResolvableException`, which closes the dialog); known without stock -> BatchResource
  create `?product=`; unknown -> ProductResource create `?barcode=` (fills and looks it up, switches on `add_batch`:
  CreateProduct saves product and first batch in one transaction). The theme's `@source` includes `app/Modules/**`.
- Modules: `Supply` (categories), `Inventory` (products; batches = packages + best-before date, status from `eat_soon_days`; locations per household, optional on a batch, `nullOnDelete`; movements = history: `BatchObserver` records added/corrected via `StockLedger`, take-out goes through `StockLedger::takeOut()` (saves quietly, deletes empty batches), read-only, `user_id`/`batch_id` `nullOnDelete`), `OpenFoodFacts`
  (lookup via the registry; local cache 30 days / not found 7 days, stale cache when offline, 30 req/min, generic
  User-Agent without contact data, `HOLDOUT_SOURCE_URL` optional; downloads the front photo once, https on
  openfoodfacts.org only, real images ≤ 2 MB, 15 s timeout). Files: private `data` disk = `storage/app/data` (app-storage volume), signed
  temporary URLs at `/files`; products keep their own photo copy in `product-images/` (+ `image_credit`). Barcodes: 13 digits (`App\Support\Barcode`). Package units
  g/kg/ml/l, converted to kg or l with 1 l = 1 kg. Lists are mobile first (details in the name column).
- OpenRouter module (fill in from photos): every person connects their own OpenRouter key and picks a model (`PhotoAssistant`, `/photo-assistant`, linked from the
  Profile page; `openrouter_connections`, key encrypted, never shown, logged or exported). Never add a key for the whole installation. It registers a `PhotoReader` in the
  `PhotoReaderRegistry`; Inventory's `ReadPhotosAction` (create product, create batch) re-encodes the photos (`PackagePhoto`, no metadata), asks the reader and fills only
  empty fields, saving stays with the person. The answer is untrusted: `OpenRouterPhotoReader` checks every value. Requests demand `zdr` and `data_collection: deny`, which the
  privacy policy promises; first connection needs consent (`consented_at`).
- Equipment module (non-food): `EquipmentItem` per household with area (BBK: pharmacy, power, hygiene, documents,
  cash, grab bag, fire, information, other), available, quantity, location, expiry, check interval (`next_check_on`
  computed on save), `attention`; status = most urgent of Missing/Expired/NeedsAttention/CheckDue/ExpiresSoon (60 d)/OK,
  `scopeWithStatus` must match `status()` (tested). Checks via `recordCheck()` into `equipment_checks` (log, read-only,
  `user_id` nullOnDelete). `Support/Suggestions` = BBK items (English names, translated on add, `suggestion_key`
  unique per household; names are checked by LocaleTest). Printout section `EquipmentSection` (sort 40).
- Categories: the Supply module registers BLE values per person/day (children only differ for drinks), plus
  `other` without a daily need (`CategoryDefinition::hasTarget()` false: no target, never counted in days of supply).
  `CategorySeeder` syncs them on every start (`migrate --seed`); `DatabaseSeeder` must stay idempotent, demo
  data is `DemoSeeder`. Category names are English source strings; keep them in `lang/de.json`.
- Targets: `App\Support\SupplyTargets` = (adults × per adult + children × per child) × target days, from the
  `CategoryRegistry` only. `App\Support\SupplyStatus` compares them with the `StockRegistry` (Inventory's
  `InventoryStock`: non-expired batches in kg/l; expired shown, not counted); days of supply = smallest category.
  Shown on the Household page. `App\Support\ShoppingList` (core page `/shopping-list`) = what is missing per category
  from `SupplyStatus`, rounded up to 0.1, with a share/copy text. Plurals use `trans_choice` with `|` keys in the JSON files (LocaleTest checks them too).
- Emergency fallbacks matter more than the live app: printout (#13) and the PWA offline copy (#14).
  Printout = route `printout` outside the panel (`auth` + `SetLocale`), inline styles only, A4 black and white, status
  written out; the menu page "Emergency copy" is `App\Filament\Pages\Printout` (`/print`). Offline copy = `public/sw.js`
  (registered in `partials/head-icons` when signed in, HTTPS/localhost only): caches only `/printout` (header
  `X-Holdout-Printout`), network first for pages, serves the copy with its banner when the server is unreachable.
- Landing page: `resources/views/landing/` in the app, only on a public installation. Hero = own rendered photo (`public/landing/`, wide + tall via the `tall:` variant), fixed colours `sand`/`ink` in both colour schemes. SEO/GEO: JSON-LD (FAQPage comes
  from the visible FAQ), `/robots.txt`, `/sitemap.xml` and `/llms.txt` (`DiscoveryController`).
- Forms: own Filament pages with a form use `HasUnsavedDataChangesAlert` and call `rememberData()` after saving; `unsaved-changes.js` asks the same on links (iPhones ignore `beforeunload`). Guest forms: `submit-once.js`, busy text in `data-busy`. Waiting (handbuch/Design.md): `page-loading.js` shows "Loading …" on slow page changes; links to downloads need `data-download`, own `wire:submit` buttons `wire:target`.
- Validate every input server-side, use `$request->validated()`, give every external call a rate limit,
  and never put API keys in the frontend (no secrets in `VITE_*`).
- Languages: English (main, fallback), German, Spanish, Portuguese, French (`App\Support\Locales`). Every
  person picks theirs on the Profile page (`users.locale`); otherwise the browser decides. UI strings are English
  `__()` sources translated in `lang/{de,es,pt,fr}.json`; add every new string to all four (LocaleTest checks).
  Laravel's own texts come from laravel-lang (dev dependency, committed in `lang/<locale>/`).
- Colours: `app/Support/Palette.php` and `handbuch/Design.md`; never white text on signal orange.

## Rules
- No personal data of the maintainer in the repository: code, docs, `handbuch/`, wiki, commit messages,
  issues. Derive owner/repo names from the git remote or configuration, never hardcode them.
- For every new feature or module, check how it interacts with the existing modules, and connect it
  only through the registries, never through direct access between modules.
- Update documentation where affected (always English):
  - `handbuch/<Page>.md`: all details; source of the wiki.
  - `README.md`: only for a new module or a changed quick start; keep it short.
  - `CLAUDE.md`: on changes to architecture, rules or workflows.
  - Landing page (`resources/views/landing/`, with `llms.blade.php`): an overview of the features, with SEO and GEO in mind; update it
    with the handbook when features change.
  - Wiki: `.github/workflows/wiki.yml` rebuilds it from `handbuch/` (`scripts/build-wiki.py`) after every change on
    `main`. Nothing to push; never edit the wiki by hand.
- Commit and push to `main` when done.
