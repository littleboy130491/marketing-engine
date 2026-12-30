# Install and operate

One installation serves one company. For several clients, install the app once per client, each with its own address, database and `APP_KEY`. That keeps their data apart.

## Requirements

- PHP 8.4 or newer (tested with 8.5) with the SQLite, cURL, OpenSSL and mbstring extensions
- Composer 2
- A domain with HTTPS. Google and web versions of AI clients need it
- Cron, and a process manager such as Supervisor or systemd
- Outgoing HTTPS to `googleapis.com`, `graph.facebook.com` and the search provider

ChatGPT and Claude on the web reach the app from the internet. Claude Code, Codex and Antigravity can also use an address inside your network.

## Install

```sh
git clone REPOSITORY marketing-engine && cd marketing-engine
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan sunrice:install
php artisan optimize
```

Set these in `.env` before the last command:

| Setting | Value |
| --- | --- |
| `APP_ENV`, `APP_DEBUG` | `production`, `false` |
| `APP_URL` | The public address, with `https` and without a slash at the end |
| `TAVILY_API_KEY` or `FIRECRAWL_API_KEY` | For Discover. Optional |
| `GOOGLE_*` | See [Connect Google](connect-google.md). Optional |
| `META_API_VERSION` | Only to override the default. The Meta token is entered in the panel |
| `MARKETING_LIVE_SEND` | Leave `false` until e-mail is set up, see [Marketing setup](../MARKETING.md#connections) |

Point the web server at the `public` folder. Everything else, above all `.env` and `database`, must not be reachable from the web.

## Two processes that must run

**The scheduler**, every minute, as the user that owns the files:

```
* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1
```

**A queue worker**, kept alive by the process manager:

```
php /path/to/artisan queue:work database --sleep=3 --tries=1 --max-time=3600 --memory=256
```

Keep `--tries=1`: a campaign e-mail must never be sent twice. Without the worker nothing is synced or sent.

## Update

```sh
php artisan down
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan up
```

Back up the database first. The JavaScript in `public/` is already built.

## Back up

Back up three things, and keep them private:

- **The database.** It runs in WAL mode, so copying the file alone can miss recent changes. Use `sqlite3 database/database.sqlite ".backup 'copy.sqlite'"`.
- **`.env`.** Without its `APP_KEY` the stored Google and Meta tokens can't be read. Then connect again. The figures are not encrypted.
- **The Google service account key**, if used.

## Check that it works

| Check | Good when |
| --- | --- |
| `curl -I https://YOUR-DOMAIN/up` | 200 |
| `curl -I https://YOUR-DOMAIN/.env` | 403 or 404, never 200 |
| `php artisan schedule:list` | `marketing:performance-sync` is listed |
| `php artisan queue:failed` | No failed jobs |
| Marketing → Performance → **Sync now**, then reload after a minute | No message in red |

Problems are written to `storage/logs/laravel.log`. Tokens are never logged there.

## When something fails

| Symptom | Likely cause |
| --- | --- |
| "The first figures are on their way" for more than ten minutes | The queue worker isn't running |
| Figures stop at the same day | The scheduler isn't running, or the page shows a problem |
| Changes in `.env` have no effect | Run `php artisan config:cache` and `php artisan queue:restart` |
| An AI client can't find the sign-in | The web server blocks `/.well-known/oauth-*`. Allow it |
| Google or Meta refuses | See the tables in [Connect Google](connect-google.md#problems) and [Connect Meta](connect-meta.md#problems) |

## Develop

```sh
composer install
npm install
npm run build:marketing
php artisan test
```

The tests never contact Google or Meta. To add a source: list it in `App\Models\PerformanceSource`, read it in a client such as `App\Services\Meta`, name its figures in `App\Services\Performance`, and describe it in [Performance](performance.md).
