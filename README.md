# Achievement Battle

Symfony 8.2 and API Platform serve the two-player Steam and PlayStation dashboard. Vue 3 components live in `assets/components`. Vite compiles SCSS and writes versioned assets and an HTML entry point to `public/build`. Symfony serves that entry point on `/`, `/admin/` and `/notifications`.

## Upgrade an existing server safely

1. Stop the old refresh cron and PSN timer. Back up the entire old `var` directory **before clearing any cache**, retaining modification times. Also back up `.env`, `.env.console`, `config/config.php` and any custom assets outside the web root. Keep the previous release available for rollback.
2. Install a separate release using the instructions below. Start from the new `.env.example`. Transfer Steam and scoring values from the old environment. Keep PSN credentials in `.env.console`, readable only by the sync account. Preserve the two player keys. Copy any custom competition configuration and portraits.
3. Run database migrations. Then pass the **old var directory** to the offline command, before scheduling any sync.

```bash
php bin/console battle:import /srv/backups/achievement/var
php bin/console battle:import /srv/backups/achievement/var
```

The second pass should report zero new records. The importer skips existing keys, rolls back a failed batch, leaves source files intact and never contacts Steam. It handles battle snapshots, game names, achievement fingerprints, rarity data, failure and cooldown records, playtime samples and `import/console-achievements.json`. Period summaries are recomputed. The source documents live in `battle_record`. Each dated unlock has a separate row in `battle_unlock`. The game catalogue and subscriptions have their own tables. Keep `var/import` available to the Node importer, including the private PSN refresh token. It is not imported into SQL.

4. Compare both counters, recent entries, platforms and exclusions with the old site. New installations exclude Cookie Clicker. The importer restores the exclusion list from the old snapshot when available. Review it before the first live sync. Test the dashboard without Steam credentials if needed.
5. Switch the document root to the new release and start the new jobs. Retire `bin/refresh.php` and `public/api.php`. For rollback stop the new jobs, restore the previous release and preserved files and restart the old jobs. Never run both schedulers together.

## DDEV

Use a fresh checkout. For an existing installation preserve the old files first. The setup command creates `.env` only if absent. If reusing an existing `.env`, merge the new variables, set a random secret and specify the DDEV database URL first.

```bash
ddev start
ddev battle-setup
ddev battle security:hash-password
```

Put the generated hash in `ADMIN_PASSWORD_HASH` in single quotes. Sign in as `admin` at `/admin/`. Supply a [Steam API key](https://steamcommunity.com/dev/apikey) there. Both Steam profiles must expose game details. For an upgrade run `ddev battle battle:import /var/www/html/legacy/var` with the backup mounted at that location before syncing.

```bash
ddev battle battle:sync steam
ddev battle battle:thumbnails
ddev quality
ddev npm run watch
```

DDEV uses PHP 8.6, MariaDB 10.11 and Node 24. Its URL is `mysql://db:db@db:3306/db?serverVersion=10.11.0-MariaDB&charset=utf8mb4`. The scripts also expose `ddev phpstan` and `ddev battle list battle`.

## Production installation

Use PHP 8.6 or newer with FPM and CLI, Composer 2, Node 24 and npm. Enable curl, GD with WebP, sodium, OpenSSL, mbstring, intl, XML and the appropriate PDO extension. Set PHP `upload_max_filesize` to at least 5M and `post_max_size` above 10M. Configure a dedicated database and account. Use a fresh release directory with a persistent `public/uploads` and `var/import`. Keep `var/cache` release-local. Allow the web process to write uploads and Symfony cache, and the sync account to write the import directory. Keep secrets out of `public`.

```bash
umask 027
cp -n .env.example .env
openssl rand -hex 32
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs
npm ci --include=dev
npm run build
npm ci --prefix tools/console-importer
```

Store the generated secret in `APP_SECRET` and back it up. It protects the Steam key in SQL. Keep it stable. Use `APP_ENV=prod`, `APP_DEBUG=0` and set `DATABASE_URL`. For MariaDB use `mysql://USER:PASSWORD@127.0.0.1:3306/battle?serverVersion=10.11.0-MariaDB&charset=utf8mb4` with URL-encoded credentials and the actual server version. The example defaults to local SQLite for small installations. If using SQLite, keep the database outside disposable releases and allow both processes to write its directory.

```bash
php bin/console security:hash-password
```

Set `ADMIN_PASSWORD_HASH='…'` with the command output before allowing traffic. Use a long unique password. Restrict read access to `.env` to the deployment and PHP accounts.

```bash
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console cache:clear
php bin/console lint:container
```

Serve only `public/` over HTTPS. On Apache with PHP-FPM use `DirectoryIndex index.php`, `Options -Indexes` and `FallbackResource /index.php` inside the public directory. Disable script execution in uploads. For nginx, adapt the socket and root in this server block fragment.

```nginx
root /srv/battle/current/public;
index index.php;
client_max_body_size 12m;
location / { try_files $uri /index.php$is_args$args; }
location = /index.php {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $realpath_root/index.php;
    fastcgi_pass unix:/run/php/php8.6-fpm.sock;
}
location ~ \.php$ { return 404; }
```

Ensure the proxy passes HTTPS information correctly, keep HTML uncached and cache hashed `/build/assets/` files. Back up SQL, uploaded files, the application secret and PSN state together. Use Doctrine migrations for schema changes. The ORM manages `game` and the remaining DBAL tables are maintained by explicit migrations.

## Operation

- `php bin/console battle:sync steam` refreshes the Steam snapshot incrementally. Run every five minutes. Each run resumes pending work, respects rate limits and uses the existing fingerprints. Old or changed games can still require API calls.
- `php bin/console battle:thumbnails` checks unverified Steam headers. Schedule nightly and use `--all` for rechecks. A 404 or 410 marks a missing cover. Temporary failures stay unconfirmed. The missing filter refers to Steam, even after uploading a replacement.
- `php bin/console battle:sync playstation` invokes the Node importer then updates SQL. Copy `.env.console.example` to `.env.console`, chmod 600, and configure the two account IDs or online IDs and initial NPSSO. Preserve `var/import/psn-tokens.json` with mode 0600. The sample systemd units under `deploy/` need the correct account, path and Node 24 on PATH. Use `--offline` to load a manually supplied `var/import/console-achievements.json`. See `examples/`.
- Only one sync or legacy import runs at a time on the same host. Stagger timers. A failed PSN fetch keeps the last successful SQL import. A stale warning appears after 24 hours.
- In `/admin/` the Steam and score fields override environment defaults. Leave the key blank to retain it. Portraits and covers are re-encoded as WebP. Run Steam sync through completion after changing exclusions. Filter games by name, ignored state or missing cover. `GET /api/admin/games` uses API Platform pagination and filters. `GET /api/battle` returns the public dashboard DTO.
- Keep infrastructure secrets, admin hash, Mercure publisher credentials, VAPID private key and PSN tokens out of the admin UI.

Example crontab for the sync user, with the appropriate path and CLI version.

```cron
*/5 * * * * cd /srv/battle/current && /usr/bin/php bin/console battle:sync steam
17 2 * * * cd /srv/battle/current && /usr/bin/php bin/console battle:thumbnails
```

## Notifications

The dashboard remains usable with both transports disabled. The initial Steam record per player and game, first console import and legacy migration are silent. Subsequent new dated unlocks are deduplicated by platform, player, game and achievement ID. Notifications are best effort. Delivery failures are logged and do not roll back a completed unlock.

1. For in-page toasts run a Mercure hub with anonymous subscribers on the public topic `urn:battle:achievements`. Allow the dashboard origin, turn off proxy buffering for SSE and expose the hub over HTTPS. Set `MERCURE_URL` to the server endpoint and `MERCURE_PUBLIC_URL` to the browser endpoint, both including `/.well-known/mercure`. Set `MERCURE_JWT` to a signed publisher JWT with the claim `{"mercure":{"publish":["urn:battle:achievements"]}}`. Rotate the token before expiry. Only the public URL reaches the browser.
2. For background Web Push generate a key pair once on the server and keep the private key confidential.

```bash
php -r 'require "vendor/autoload.php"; print_r(Minishlink\WebPush\VAPID::createVapidKeys());'
```

Set `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` and `VAPID_SUBJECT=mailto:admin@example.org` using a real contact address. Open `/notifications` over HTTPS on each device and opt in. On iOS add the site to the Home Screen first. Return to this page to unsubscribe. Test with one newly earned achievement and a sync. Verify the player, achievement and game in the toast and on a subscribed device. Expired subscriptions are removed on delivery.

## Tests

```bash
composer install
composer validate --strict
composer phpcs
composer analyse -- --memory-limit=512M
composer test
php tests/PlaytimeHistorySmokeTest.php
php tests/ConsoleAchievementServiceSmokeTest.php
npm test --prefix tools/console-importer
npm run build
```

GitHub Actions runs on pull requests and pushes to main. Chromium integration tests change settings and upload a cover. Run them in a disposable checkout with a separate database as shown in `.github/workflows/quality.yml`. Never import test fixtures into production.

## Players and competition start date

Update the two `PlayerConfig` instances in `config/config.php`. Preserve each existing `key` during upgrades. Steam history, notifications and PlayStation imports use these identifiers. Change `displayName` and `shortName` freely. The first entry appears on the left and the second on the right. When migrating an old array configuration, copy the individual values into the new objects before importing your records.

The default `BattleConfig` mode is `all_time`. To start at a player's Steam registration, supply `mode: 'player_created'` and `playerKey: 'left'`, replacing `left` with the configured key. For a fixed date use `date: '2024-01-01'` and `mode: 'date'`. The optional showdown below the main score is configured separately under `/admin/#showdown`.

- Hide the showdown or choose a calendar week, month or year. The expandable history has its own interval and starts with the current period. The default is a calendar year with monthly history. Amsterdam midnight on Monday, the first of the month or 1 January starts a new period. API timestamps are in seconds with an exclusive end.
- Choose **Yearly showdown + game showdown** to show the current calendar year above the selected Steam game. The history interval follows the period settings.
- For a single Steam game, search by title and select the correct AppID. If there are no local matches, the admin searches the Steam Store. You can also search the store directly. Games without a confirmed achievement total and ignored games cannot be selected.
- Each player’s bar shows all synced Steam unlocks divided by the same game total. Without a local player record the bar starts at zero. Normal Steam sync updates the scores. The game is hidden in PlayStation-only mode.
- The dashboard API now uses `period_competition`, `period_achievement_count`, `period_history` and `platform_period_histories` in place of their monthly equivalents. Deploy the backend and rebuilt frontend together.

With a start date enabled, the main score counts only achievements whose Steam unlock timestamp is on or after that date. Lifetime totals after exclusions remain visible lower on the page.

## Shared games

The shared-games section uses these defaults.

- only includes games both players have actually played.
- hides a game when either player has already reached 100%.
- sorts by the most recent `last played` value from either player.
- is limited to 16 rows.

These settings are editable in `config/config.php`.

### Achievement score and lifetime history

For a game with **N** achievements and a global unlock percentage **p** (0–100), each eligible unlock earns:

```text
10 × min(1, (30 / N)^1.5) × (1 + log10(100 / max(0.1, p)))
```

A missing percentage gives a rarity multiplier of 1. Completing the game adds 25% to its eligible points. Fractions are retained until the combined player score is displayed. The score follows the battle start and exclusions. With equal rarity and a 100% global unlock rate, completing an 18-achievement game earns 225 points and a 300-achievement game earns about 119. Game size is a proxy for farming, so large legitimate achievement lists receive the same adjustment.

The gold counter shows all known lifetime unlocks at or below 10% global rarity, including those outside the displayed top ten. This week counts dated unlocks from Monday 00:00 up to the following Monday 00:00 in Europe/Amsterdam, starting at zero. Past year (default) and All time show the cumulative battle score using UTC days, including earlier and undated eligible achievements in the opening balance. The platform selector applies to all three features. Steam uses the latest locally cached global percentages. PlayStation uses the trophy import. Neither requires additional API requests. Hidden status is absent from the Steam unlock cache and carries no bonus.

| Setting | Default | Effect |
|---|---:|---|
| SCORE_BASE_POINTS | 10 | Base points per unlock |
| SCORE_SIZE_THRESHOLD | 30 | Game size where the penalty starts |
| SCORE_SIZE_EXPONENT | 1.5 | Strength of the size penalty. Zero disables it |
| SCORE_RARITY_WEIGHT | 1 | Bonus per tenfold decrease in unlock rate. Zero disables it |
| SCORE_RARITY_FLOOR_PERCENT | 0.1 | Lowest percentage used when calculating rarity |
| SCORE_COMPLETION_BONUS_PERCENT | 25 | Extra percentage for completing a game |
| SCORE_RARE_THRESHOLD_PERCENT | 10 | Inclusive cutoff for the gold counter |

Run `ddev composer install` to install development dependencies, then `ddev phpstan` to analyse the project at level 10. Extra arguments are forwarded, for example `ddev phpstan --no-progress`.

## Interface language

The primary browser language selects German for `de` and its regional variants. Other languages default to English. The language selector beside the platform switch updates the page immediately and saves an explicit choice in the `battle_language` cookie for one year. Clear that cookie to follow the browser again. The same choice applies to administration, login and notification preferences. Web Push remembers the choice on the device. Source game titles and achievement descriptions retain the imported language. The Steam language field controls future Steam requests independently.

Edit `assets/locales/en.json` and `assets/locales/de.json` together. Dates and numbers follow the interface language. The competition calendar remains in Europe/Amsterdam.

## API structure

Each domain declares API Platform operations in `Dto`. Request DTOs are deserialized by API Platform, including multipart forms via the Symfony decoder. Providers read data, processors handle writes and mappers build response objects or apply changes. The dashboard reads a typed snapshot from the same database record format as the import command.

- `GET /api/battle` returns the scoreboard and public notification configuration.
- `GET /api/admin/settings` supplies field limits, portraits and CSRF tokens. The stored Steam key is never returned.
- `GET /api/admin/games?missing=true&ignored=false&page=1` filters original Steam thumbnails independently of overrides. Add `name` for a partial title match.
- `POST /api/admin/settings` and `POST /api/admin/games/{id}` require the admin session, multipart data and the `X-CSRF-Token` header.
- `POST /api/subscriptions` and `DELETE /api/subscriptions` accept a JSON push subscription with endpoint and keys.

## Dashboard cache and Web Push tests

Before the first request or job, give PHP-FPM and the sync user access to the shared locks and cache. On a single Ubuntu host run the following as the deployment and sync user, replacing `www-data` if needed.

```bash
mkdir -p var/lock var/cache
sudo setfacl -Rm "u:$(id -un):rwX,u:www-data:rwX" var/lock var/cache
sudo setfacl -dRm "u:$(id -un):rwX,u:www-data:rwX" var/lock var/cache
php bin/console doctrine:migrations:migrate -n
php bin/console cache:clear
php bin/console cache:pool:clear cache.app
```

Steam and PlayStation sync replace the serialized dashboard in the shared Symfony cache.app pool. The first request after import, an admin change or eviction rebuilds it. Run a Steam sync after changing exclusions. Clear the app pool when deploying changes to the response format, public keys or configuration. Cache expiry is bounded by the next Amsterdam midnight, the PlayStation stale threshold and one hour. All processes must share the same production cache directory and environment. Each visit fetches the latest completed server snapshot with browser caching disabled. Visible tabs revalidate the in-memory ETag on return, reconnection, real Web Push or Mercure events, and every minute as a fallback. During sync, X-Battle-Sync signals a two-second retry even on a 304. Steam and PlayStation publish unlocks only after the new dashboard has been saved.

Enable notifications from the dashboard, then open Admin → Notifications in the same browser. The test uses the saved subscription for that browser only. Acceptance by the push service does not confirm delivery by the device.
