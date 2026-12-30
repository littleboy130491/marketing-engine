# Marketing Engine

A Laravel workspace for AI-assisted prospect research, strategy and outreach. Agents submit proposed changes through MCP. A person can edit, approve or return the work before it changes a record. Approving a campaign saves a draft.

## Local installation

Use PHP 8.5, Composer 2 and SQLite. The application uses standalone Sunrice Admin. The marketing interface is prebuilt.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan sunrice:install
php artisan serve
```

Create an administrator when prompted and open [the local dashboard](http://localhost:8000). For a different host, update APP_URL. Keep credentials and database files outside version control.

## Documentation

Everything is listed in [docs](docs/README.md): [Performance figures](docs/performance.md), [Connect Google](docs/connect-google.md), [Connect Meta](docs/connect-meta.md), and [Install and operate](docs/operations.md) for servers.

## Workflows

- [Marketing setup](MARKETING.md) covers the business profile, qualification, targeting, and campaign results.
- [Insights and Content Ideas](MARKETING.md#insights-and-content-ideas) connect research to editorial briefs. Agents can retrieve the workflow with `marketing_docs` or `marketing://docs/guide`.
- [MCP setup](MCP.md) covers local and HTTP connections, agent permissions, and review workflows.
- Firecrawl or Tavily credentials enable web research. Manual research works without a provider.
- Live email is disabled by default. Configure SMTP and a queue worker before enabling it.

Run `php artisan test` to test the application. To rebuild the marketing interface after editing JSX, run `npm install` and `npm run build:marketing`.
