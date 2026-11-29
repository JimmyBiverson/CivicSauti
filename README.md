# CivicSauti

CivicSauti is a citizen reporting and civic engagement project with a Laravel web
application and a Flutter mobile client. Both clients use the Laravel REST API.

## Current implementation

- Laravel web authentication and a responsive dashboard.
- Anonymous and account-linked public-interest reports, private evidence uploads,
  status moderation, and reference-plus-access-code report tracking.
- Moderated country-based public discussions.
- Versioned API endpoints used by the Flutter app for authentication, reports,
  evidence submission, and tracking.
- Flutter sign-in, report submission, report history, and tracking screens.

## Product scope

The target product also includes real-time direct and group messaging, community
membership, public polls, push notifications, expanded moderation and analytics,
and multilingual interfaces. These are future implementation work and are not
represented as complete by the current application.

## Use the existing database

Keep the existing `web/.env` configuration and set its `DB_*` values to the
CivicSauti database that is already provisioned in your environment. Do not
replace it with a new database or commit local database contents. The root
`.gitignore` excludes local SQLite database files, and `web/.gitignore` excludes
environment files. Tests use an isolated in-memory SQLite database.

From `web`, install dependencies and start Laravel:

```powershell
composer install
npm ci
php artisan serve
```

Only run database migrations after checking the existing schema and taking a
backup. Avoid destructive commands such as `migrate:fresh` against the existing
database.

From `app`, install and run the Flutter client:

```powershell
flutter pub get
flutter run
```

The mobile API URL can be overridden with
`--dart-define=CIVICSAUTI_API_URL=https://your-api-host/api/v1`.

## Validation

From `web`:

```powershell
php artisan test
npm run build
```

From `app`:

```powershell
flutter analyze
flutter test
```
