# Achievement Battle

A one-page PHP dashboard that compares the Steam achievements of Peter van Dam and Florian.

## What it includes

- Full-screen battle reveal with animated counters and progress bars.
- Tekken-style intro: both fighter portraits slide in from the sides and collide with an impact/shake effect.
- 2-second accelerating score reveal and winner confetti.
- A battle score that can start at a configured date or at a player's Steam account creation date.
- Lifetime achievement totals after exclusions for comparison/debugging.
- Perfect-game counts derived from the achievement data returned by Steam.
- Recently played games with Steam artwork and a local fallback image when Steam artwork is unavailable.
- Shared-game comparison focused on unfinished games both players actually played, sorted by recent activity.
- Rarest unlocked achievements when Steam returns global rarity data; the whole section disappears when it does not.
- Game exclusions and fighter portraits configured through `config/config.php` only.
- Disk caching plus conservative retry/backoff for Steam API rate limiting.
- DDEV configuration.

Cookie Clicker (Steam AppID `1454400`) is excluded by default.

## Requirements

- DDEV
- A Steam Web API key
- Both Steam profiles must expose their game details publicly enough for Steam's player/game APIs.

Create a Steam Web API key at:

https://steamcommunity.com/dev/apikey

Do not expose the key in JavaScript or commit it to Git.

## Local setup

```bash
cp .env.example .env
nano .env
```

Set:

```dotenv
STEAM_API_KEY=your_key_here
```

Then:

```bash
ddev start
ddev exec php bin/refresh.php
ddev launch
```

The first refresh is the heaviest one because Steam exposes player achievement details per game. Later refreshes reuse the cached result until a game's playtime or last-played timestamp changes.

## Achievement sync

The application deliberately uses `ISteamUserStats/GetPlayerAchievements` for the actual achievement data. `IPlayerService/GetAchievementsProgress` looks attractive because it is batched, but it requires Steam user authentication in situations where a normal Web API key receives an unauthorized response. Treating that response as an empty list was the cause of the earlier `0/0` snapshot.

The sync now behaves defensively:

- requests are sent with low concurrency and a delay between batches;
- network failures, HTTP 429 and server errors are retried with backoff;
- unchanged games are loaded from disk cache;
- when a changed game temporarily fails, its previous cached achievement data can be retained and is reported as stale;
- if Steam fails for a game for which no usable cache exists, the refresh fails and the previous battle snapshot remains untouched.

This is intentionally slower on the first run, but it prevents a partial Steam response from silently becoming a low or zero score.

## Competition start date

The default is the creation date of Florian's Steam account:

```php
'achievement_start' => [
    'mode' => 'player_created',
    'player_key' => 'florian',
    'date' => null,
],
```

To count everything:

```php
'achievement_start' => [
    'mode' => 'all_time',
    'player_key' => null,
    'date' => null,
],
```

To use a fixed date:

```php
'achievement_start' => [
    'mode' => 'date',
    'player_key' => null,
    'date' => '2024-01-01',
],
```

With a start date enabled, the main score counts only achievements whose Steam unlock timestamp is on or after that date. Lifetime totals after exclusions remain visible lower on the page.

## Excluding games

Edit `config/config.php`:

```php
'excluded_app_ids' => [
    1454400 => 'Cookie Clicker',
    123456 => 'Another game',
],
```

Then refresh:

```bash
ddev exec php bin/refresh.php
```

Excluded games are removed from battle/lifetime achievement totals, perfect-game counts, playtime, recent games, shared-game comparisons and rarity rankings.

## Fighter portraits

Portraits are also controlled from `config/config.php`:

```php
'fighter_image' => '/assets/fighters/peter.webp',
```

The default assets live in `public/assets/fighters/`.

## Shared games

By default the shared-games section:

- only includes games both players have actually played;
- hides a game when either player has already reached 100%;
- sorts by the most recent `last played` value from either player;
- is limited to 16 rows.

These settings are editable in `config/config.php`.

## Steam sync settings

`.env` contains conservative defaults:

```dotenv
STEAM_CONCURRENCY=2
STEAM_BATCH_DELAY_MS=350
STEAM_RETRY_COUNT=5
RARITY_CACHE_MAX_AGE_SECONDS=604800
```

The first refresh can therefore take noticeably longer than subsequent refreshes. That is intentional to avoid Steam rate limits.

## Refreshing data

Run manually:

```bash
ddev exec php bin/refresh.php
```

The CLI output prints both the battle score and the lifetime count after exclusions, together with cache/refresh statistics.

For production, run the same command from cron every 15-30 minutes. The website only serves the last successfully completed snapshot.

Example:

```cron
*/20 * * * * /usr/bin/php /var/www/achievement-battle/bin/refresh.php >/dev/null 2>&1
```

## Development checks

Install dev tools:

```bash
ddev composer install
```

Then:

```bash
ddev composer analyse
ddev composer phpcs
```

## Steam and PlayStation trophies

The dashboard shows **Steam + PlayStation** achievements by default. The top-right transparent pill uses white Steam and PlayStation icons and opens a blue dropdown with **All platforms**, **Steam** and **PlayStation**. Achievements unlocked on both platforms count twice. PSN trophies count once regardless of grade. The monthly score, monthly history, recent games and rarity rankings all follow the selection. **Steam** shows only PC achievements, while **PlayStation** shows only PSN trophies.

The Xbox integration has been removed. Older `var/import/console-achievements.json` files may still contain `xbox` entries: PHP ignores them and the next **successful** PSN import drops them. **Do not delete or regenerate your production import file.** The same Node script path, output path and systemd service/timer names remain supported.

### PlayStation authentication

The importer uses the unofficial [psn-api](https://github.com/achievements-app/psn-api) integration, which can require an NPSSO cookie from your own PlayStation account. Only import profiles with permission. Treat `PSN_NPSSO` and the refresh token as passwords. Never place either in `public/`, Git, an issue or a chat.

From the project directory:

```bash
npm install --prefix tools/console-importer
mkdir -p var/import
```

Configure `PSN_PETER_ONLINE_ID` / `PSN_FLORIAN_ONLINE_ID`, or `PSN_PETER_ACCOUNT_ID` / `PSN_FLORIAN_ACCOUNT_ID` (numeric IDs or `me` for the authenticated account). Set `PSN_NPSSO` for the initial authentication. A successful import saves a refresh token at `var/import/psn-tokens.json` with mode 0600.

For new installations, store PlayStation credentials in a private `.env.console` (see `.env.console.example`), and keep Steam settings in `.env`. For production installations that have **not yet migrated**, PlayStation settings in the existing `.env` still work. You can move them later. The optional `.env.console` overrides matching values from `.env`.

Run manually, compatible with both configurations (Node.js >= 20.6):

```bash
if [ -f .env.console ]; then
    node --env-file=.env --env-file=.env.console tools/console-importer/sync.mjs
else
    node --env-file=.env tools/console-importer/sync.mjs
fi
```

The importer fetches and caches trophy details, then atomically writes `var/import/console-achievements.json`. A failed authentication/import leaves the previous successful file untouched. It records `_sync.playstation.peter` and `_sync.playstation.florian` as UTC ISO timestamps for successfully imported accounts.

### Sync status in the dropdown

When **any imported PSN account** has not successfully refreshed for more than 24 hours, a small warning icon appears beside **PlayStation**. Hovering over it (or focusing the menu option) shows a tooltip explaining that synchronisation might have stopped, possibly due to an expired PSN token. This is a freshness warning, **not proof** that the token expired. Missing PSN accounts are identified separately in the menu.

For older production imports **without** `_sync` metadata, the API uses the import file's modification time as a fallback. Once the updated importer completes successfully, exact per-player success times become available. An absent import continues to show Steam results and does not fabricate a PlayStation score.

### File permissions on Ubuntu

The Node importer and PHP worker typically run as different Unix users. The PlayStation credentials and refresh token must remain private to the importer, while the aggregated trophy JSON must be group-readable by PHP. Example for importer user `peter` and PHP user `www-data` (verify the actual worker user):

```bash
cd /home/peter/domains/achievement
sudo chgrp www-data var/import
chmod 2750 var/import
sudo chgrp www-data var/import/console-achievements.json
chmod 640 var/import/console-achievements.json
```

New imports use mode 0640, refresh tokens remain 0600. Setgid on the directory preserves the group across atomic replacements. If an old `.env` is unreadable by PHP, migrate PSN secrets into owner-only `.env.console` first, then make the Steam-only `.env` group-readable (`sudo chgrp www-data .env && chmod 640 .env`). Do not grant the PHP user access to `.env.console` or `psn-tokens.json`.

### Scheduled import on Ubuntu

The existing `deploy/achievement-console-import.service` and timer names are preserved. The updated unit reads `.env` and optionally `.env.console`, so an older deployment requires no new environment file. Adjust the username/path/Node executable to your server.

```bash
sudo cp deploy/achievement-console-import.service /etc/systemd/system/
sudo cp deploy/achievement-console-import.timer /etc/systemd/system/
sudo systemctl daemon-reload
sudo systemctl enable --now achievement-console-import.timer
sudo systemctl start achievement-console-import.service
sudo journalctl -u achievement-console-import.service -n 80 --no-pager
```

The timer runs twice daily. The existing Steam refresh does not change. The web API reads the import on each request; no additional PHP refresh is required.

### Validation

```bash
node --test tools/console-importer/sync.test.mjs
php tests/ConsoleAchievementServiceSmokeTest.php
composer analyse
composer phpcs
```

Manual imports still use the schema from `examples/console-achievements.example.json`. Games have an ID, name, optional HTTPS artwork, total and earned trophy records. A timezone-aware `unlocked_at` supports monthly totals; optional `rarity_percentage` supports rarity display. A trophy without an unlock timestamp can count toward all-time totals, but not a specific month.

The two white platform logos are from [Simple Icons](https://simpleicons.org/) (CC0); the icons are stored locally under `public/assets/platforms/`.

### Achievement score and lifetime history

For a game with **N** achievements and a global unlock percentage **p** (0–100), each eligible unlock earns:

```text
10 × min(1, (30 / N)^1.5) × (1 + log10(100 / max(0.1, p)))
```

A missing percentage gives a rarity multiplier of 1. Completing the game adds 25% to its eligible points. Fractions are retained until the combined player score is displayed. The score follows the battle start and exclusions. With equal rarity and a 100% global unlock rate, completing an 18-achievement game earns 225 points and a 300-achievement game earns about 119. Game size is a proxy for farming, so large legitimate achievement lists receive the same adjustment.

The gold counter shows all known lifetime unlocks at or below 10% global rarity, including those outside the displayed top ten. The chart accumulates dated unlocks by UTC day over the past twelve months by default, including earlier unlocks in each player's opening balance. This week counts only unlocks since Monday and shows the axis through Sunday. All time starts at the earliest dated unlock across both players. Undated unlocks can earn points but cannot be placed on the chart. The platform selector applies to all three features. Steam uses the latest locally cached global percentages. PlayStation uses the trophy import. Neither requires additional API requests. Hidden status is absent from the Steam unlock cache and carries no bonus.

Copy the score settings from `.env.example` into `.env` to tune the battle. The examples above use the defaults. Changes apply to the next page load using the local caches. The next scheduled refresh stores the recalculated Steam score.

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
