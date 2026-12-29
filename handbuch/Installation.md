# Installation

Holdout runs as a Docker image on a server. GitHub Actions builds the image and pushes it to the GitHub Container Registry (GHCR); the server only pulls finished images. The reference setup is [Coolify](https://coolify.io) with a separate PostgreSQL database, but any Docker Compose host works.

> **In an emergency, Holdout works offline.** The live app is for managing the supply in normal times. When the power or the internet is gone, the [paper printout](Printout.md) in your emergency folder and the [offline copy](Offline.md) on every phone are what count. Keep both up to date.

## Requirements

- A PostgreSQL database (in Coolify: a separate PostgreSQL resource)
- An SMTP account for sending email (sign-in links and invitations)
- A domain with HTTPS. Passkeys, the camera scanner and the offline copy only work over HTTPS, on the exact domain set in `APP_URL`.

## Services

`deploy/docker-compose.coolify.yml` defines three containers from the same image:

| Service | Purpose |
|---|---|
| `app` | Web server (Nginx + PHP-FPM) on port 8080. Runs database migrations and syncs the categories on every start. |
| `worker` | Queue worker. Sends emails (sign-in links, invitations) in the background. |
| `scheduler` | Runs the daily [cleanup](Sign-in-and-security.md#automatic-cleanup). |

Product photos are stored on the `app-storage` volume. The database is not part of the compose file; all containers reach it over the external `coolify` network.

## Environment variables

| Variable | Required | Description |
|---|---|---|
| `APP_IMAGE` | yes | Image to run, e.g. `ghcr.io/<github-owner>/holdout` |
| `APP_TAG` | no | Image tag; empty means `latest`. Set to `sha-…` or a version to roll back. |
| `APP_KEY` | yes | Encryption key. Create with `php artisan key:generate --show`. Never change it after the first start: it encrypts the authenticator-app secrets. |
| `APP_URL` | yes | Public URL with `https://`, exactly as users open it |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | yes | PostgreSQL connection. In Coolify, `DB_HOST` is the internal hostname of the database resource. |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | yes | SMTP account. Without working email nobody can sign in for the first time. |
| `HOLDOUT_OPEN_REGISTRATION` | no | `true` lets anyone register and create their own household (default `false`), see [Open registration](#open-registration) |
| `HOLDOUT_ADMIN_EMAIL` | no | Email address of the account that may open the [admin area](Administration.md); several separated by commas |
| `HOLDOUT_SOURCE_URL` | no | Link to your copy of the source code; shown on the landing page and added to the identification Holdout sends to Open Food Facts |

Optional setting for [filling in from photos](Photo-assistant.md): `OPENROUTER_ENABLED=false` turns it off for everyone. The installation needs no key; every person uses their own.

Optional settings for the barcode lookup: `OPENFOODFACTS_ENABLED=false` turns it off; `OPENFOODFACTS_TIMEOUT` (default 5) and `OPENFOODFACTS_IMAGE_TIMEOUT` (default 15) are the waiting times in seconds.

## Setup in Coolify

1. Create a **PostgreSQL** resource and note its internal hostname and credentials. Turn on its scheduled backups.
2. Create a new resource of type **Docker Compose (Empty)** and paste `deploy/docker-compose.coolify.yml`.
3. Fill in the environment variables above.
4. On the `app` service, set the domain (`https://…`) and port `8080`. Coolify's proxy takes care of the certificate.
5. Deploy. `https://<your-domain>/up` must return HTTP 200.
6. Open the domain right away and create your household (see below).

Keep the resource's network setting so that the external `coolify` network stays attached; otherwise the app cannot reach the database.

## First start

On a fresh installation, every page leads to **Set up your household**: household name, your name, your email address and how many adults and children live in the household. You become the household's owner and receive a sign-in link by email; registration closes afterwards. Everyone else joins by invitation (see [Family](Family.md)).

Register immediately after the first deploy: until then, anyone who opens the URL could create the household.

## Open registration

By default, registration closes after the first household. With `HOLDOUT_OPEN_REGISTRATION=true`, anyone who opens the URL can create their own household, on an installation you run for others. Households never see each other's data.

- The address must be confirmed through the emailed link before anyone gets in.
- Registration is limited to 5 attempts per minute and 20 per day per IP address, 5 per hour and 10 per day per email address and 100 per hour in total. A hidden form field catches simple bots.
- The limits rely on the visitor's IP address. Cloudflare's proxy is recognised automatically. If any other proxy or CDN sits in front of Coolify's proxy, make sure it passes on the real address.

- Visitors see a landing page at `/` instead of the sign-in page. It follows the browser's language; `/de`, `/en`, `/es`, `/pt` and `/fr` are fixed.

Running a service for others comes with legal duties. Holdout therefore only opens registration when it knows who runs it. Enter these details in the [admin area](Administration.md#legal) or set the variables below; what is saved in the admin area wins. They fill the legal notice (`/legal-notice`), the terms of use (`/terms`) and the privacy policy (`/privacy`), which are linked on every page:

| Variable | Description |
|---|---|
| `HOLDOUT_OPERATOR_NAME` | Your name or organisation |
| `HOLDOUT_OPERATOR_ADDRESS` | Postal address, lines separated by a vertical bar |
| `HOLDOUT_OPERATOR_EMAIL` | Contact address |
| `HOLDOUT_OPERATOR_PHONE` | Optional |
| `HOLDOUT_HOSTING_PROVIDER` | Name and location of the hosting provider |
| `HOLDOUT_MAIL_PROVIDER` | Name and location of the provider that sends the emails |
| `HOLDOUT_BACKUP_DAYS` | How long you keep database backups (default 30); must match your backup settings |

The legal texts (German and English, `resources/views/legal/`) are templates for operators in Germany, not legal advice. Check that they match your setup before you open registration. In particular, they say that:

- the hosting and mail providers process data on your behalf: conclude a data processing agreement (Art. 28 GDPR) with both.
- data leaves the EU only with an adequacy decision or standard contractual clauses: check this for both providers.
- visits are not logged with IP addresses: nginx in the image writes no access log. Keep the access log of your reverse proxy off, too (in Coolify it is off unless you enable it).
- error logs have a maximum size: limit Docker's logs (`max-size`, `max-file`; Coolify's installer sets this up).
- the service is free of charge, German law applies, and you announce a shutdown by email at least 30 days ahead (terms of use).
- people must be at least 16 years old. The age is `Registration::MINIMUM_AGE` in the code. The registration and invitation pages state it above the button; Holdout does not ask for a date of birth.

To pause registration for a while without touching the environment, use the [admin area](Administration.md). To have your own account ready before anyone else can register, deploy with `HOLDOUT_OPEN_REGISTRATION=false`, create your household, then set it to `true` and deploy again.

## Scheduled tasks

The `scheduler` service in `deploy/docker-compose.coolify.yml` runs the daily [cleanup](Sign-in-and-security.md#automatic-cleanup) (`php artisan holdout:cleanup`). If your installation was set up before this service existed, paste the current file into Coolify again.

## Updates and rollback

Every push to `main` builds a new `latest` image; a weekly rebuild picks up PHP security patches. With automatic deploys enabled (repository variable `AUTO_DEPLOY=true`, secrets `COOLIFY_WEBHOOK` and `COOLIFY_TOKEN`), GitHub Actions triggers the Coolify deploy webhook (HTTP `POST`) after each build.

To roll back, set `APP_TAG` to an older `sha-…` tag and deploy again. Database migrations are not rolled back automatically; restore a database backup if a rollback crosses a migration.

## Moving to another domain

1. Set up the new installation as described above, with the new address in `APP_URL`. To keep existing data, restore a database backup, copy the `app-storage` volume and use the **same `APP_KEY`**; otherwise authenticator apps have to be set up again.
2. Point the DNS record of the new domain to the new server. If the domain served something else before, remove it there first.
3. For automatic deploys, change the repository secrets `COOLIFY_WEBHOOK` and `COOLIFY_TOKEN` to the new Coolify resource.
4. Sign in with an email link and add your passkeys again: they are bound to the domain.
5. On every phone, remove the old app from the home screen and add the new one. The offline copy belongs to the domain, too.
6. When everything works, delete the old installation.

## Backups

- **Database:** use Coolify's scheduled backups of the PostgreSQL resource, ideally to S3 or another off-site target.
- **Product photos:** the `app-storage` volume, covered by the server backup.
- **Paper:** keep the printout in your emergency folder current; it is the backup that needs no server at all.
