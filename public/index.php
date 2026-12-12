<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title>Achievement Battle</title>
    <link rel="icon" type="image/svg+xml" sizes="any" href="/assets/favicon.svg">
    <link rel="preconnect" href="https://cdn.akamai.steamstatic.com">
    <link rel="preconnect" href="https://avatars.fastly.steamstatic.com">
    <link rel="stylesheet" href="/assets/app.css?v=<?= hash_file('sha256', __DIR__ . '/assets/app.css') ?>">
    <link rel="stylesheet" href="/assets/monthly-battle.css?v=<?= hash_file('sha256', __DIR__ . '/assets/monthly-battle.css') ?>">
</head>
<body>
    <main>
        <section class="hero" id="battle-hero" aria-labelledby="battle-title">
            <div class="platform-switch" id="platform-switch">
                <button class="platform-switch-toggle" id="platform-toggle" type="button" aria-label="Select platform: All platforms" aria-haspopup="menu" aria-expanded="false" aria-controls="platform-menu">
                    <span class="platform-switch-icons" id="platform-switch-icons" aria-hidden="true"><img src="/assets/platforms/steam.svg" alt="" aria-hidden="true"><img src="/assets/platforms/playstation.svg" alt="" aria-hidden="true"></span>
                    <svg class="platform-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="platform-menu" id="platform-menu" role="menu" aria-label="Choose platform" hidden>
                    <button class="platform-option" type="button" role="menuitemradio" aria-checked="true" data-platform="all">
                        <span class="platform-option-icons" aria-hidden="true"><img src="/assets/platforms/steam.svg" alt="" aria-hidden="true"><img src="/assets/platforms/playstation.svg" alt="" aria-hidden="true"></span>
                        <span>All platforms</span>
                    </button>
                    <button class="platform-option" type="button" role="menuitemradio" aria-checked="false" data-platform="pc">
                        <span class="platform-option-icons" aria-hidden="true"><img src="/assets/platforms/steam.svg" alt=""></span>
                        <span>Steam</span>
                    </button>
                    <button class="platform-option" id="playstation-option" type="button" role="menuitemradio" aria-checked="false" data-platform="playstation">
                        <span class="platform-option-icons" aria-hidden="true"><img src="/assets/platforms/playstation.svg" alt=""></span>
                        <span>PlayStation</span>
                        <span class="platform-warning" id="playstation-warning" hidden>
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="m12 3 10 18H2L12 3Z"/><path d="M12 9v5"/><path d="M12 18h.01"/></svg>
                            <span class="platform-warning-tooltip" role="tooltip" id="playstation-warning-tooltip"></span>
                        </span>
                    </button>
                    <p class="platform-menu-note" id="platform-menu-note" hidden></p>
                </div>
            </div>
            <div class="versus-portraits" aria-hidden="true">
                <div class="portrait-panel portrait-panel-left">
                    <img id="left-portrait" src="/assets/fighters/peter.webp" alt="">
                </div>
                <div class="portrait-panel portrait-panel-right">
                    <img id="right-portrait" src="/assets/fighters/florian.webp" alt="">
                </div>
                <div class="impact-burst"></div>
            </div>
            <div class="hero-backdrop"></div>
            <div class="hero-content">
                <p class="eyebrow">Achievement Battle</p>
                <h1 id="battle-title">Peter vs Florian</h1>
                <p class="hero-intro">One scoreboard. Every counted achievement. No mercy.</p>
                <p class="competition-note" id="competition-note"></p>

                <div class="battle-grid" id="battle-grid" aria-live="polite">
                    <article class="fighter fighter-loading">
                        <div class="fighter-skeleton"></div>
                    </article>
                    <div class="versus">VS</div>
                    <article class="fighter fighter-loading">
                        <div class="fighter-skeleton"></div>
                    </article>
                </div>

                <section class="monthly-battle" id="monthly-battle" aria-labelledby="monthly-title" hidden>
                    <div class="monthly-battle-heading">
                        <div>
                            <span class="monthly-kicker">Monthly showdown</span>
                            <h2 id="monthly-title">Achievements this month</h2>
                        </div>
                        <span class="monthly-range" id="monthly-range"></span>
                    </div>

                    <div class="monthly-battle-row">
                        <div class="monthly-score monthly-score-left">
                            <span class="monthly-player" id="monthly-left-name">Peter</span>
                            <strong id="monthly-left-count">0</strong>
                        </div>

                        <button type="button" class="monthly-track period-history-toggle" id="monthly-history-toggle" aria-label="Show previous months" aria-controls="monthly-history" aria-expanded="false">
                            <div class="monthly-fill monthly-fill-left" id="monthly-left-fill"></div>
                            <div class="monthly-fill monthly-fill-right" id="monthly-right-fill"></div>
                            <div class="monthly-clash">
                                <span>VS</span>
                            </div>
                        </button>

                        <div class="monthly-score monthly-score-right">
                            <span class="monthly-player" id="monthly-right-name">Florian</span>
                            <strong id="monthly-right-count">0</strong>
                        </div>
                    </div>

                    <p class="monthly-result" id="monthly-result"></p>
                    <div class="period-history" id="monthly-history" hidden></div>
                </section>

                <div class="winner-banner" id="winner-banner" hidden></div>
                <p class="snapshot-time" id="snapshot-time"></p>
                <a class="scroll-cue" href="#comparison">Scroll for the damage report <span>↓</span></a>
            </div>
            <div class="confetti" id="confetti" aria-hidden="true"></div>
        </section>

        <section class="section" id="comparison">
            <div class="section-heading">
                <p class="eyebrow">Head to head</p>
                <h2>Battle statistics</h2>
            </div>
            <div class="stats-grid" id="stats-grid"></div>
            <article class="stat-card history-card" hidden id="achievement-history">
                <div class="history-heading">
                    <h3 class="panel-title">Lifetime achievement history</h3>
                    <div class="history-period" role="group" aria-label="History period">
                        <button type="button" value="week" aria-pressed="false">This week</button>
                        <button type="button" value="year" aria-pressed="true">Past year</button>
                        <button type="button" value="all" aria-pressed="false">All time</button>
                    </div>
                </div>
                <div id="history-plot"></div>
            </article>
        </section>

        <section class="section">
            <div class="section-heading">
                <p class="eyebrow">Recently played</p>
                <h2>What they have been playing</h2>
            </div>
            <div class="recent-columns" id="recent-games"></div>
        </section>

        <section class="section" aria-labelledby="latest-achievements-title">
            <div class="section-heading">
                <p class="eyebrow">Recently unlocked</p>
                <h2 id="latest-achievements-title">Latest achievements</h2>
            </div>
            <div class="rarity-columns" id="latest-achievements"></div>
        </section>

        <section class="section" id="shared-games-section">
            <div class="section-heading">
                <p class="eyebrow">Recent shared games</p>
                <h2>Unfinished games both players have played</h2>
                <p>Sorted by the most recent activity. Games where either player already reached 100% are hidden.</p>
            </div>
            <div class="shared-games" id="shared-games"></div>
        </section>

        <section class="section" id="rarity-section">
            <div class="section-heading">
                <p class="eyebrow">Bragging rights</p>
                <h2>Rarest unlocked achievements</h2>
            </div>
            <div class="rarity-columns" id="rare-achievements"></div>
        </section>

        <section class="section score-section" id="achievement-score" hidden aria-labelledby="score-title">
            <div class="monthly-battle">
                <div class="monthly-battle-heading"><h2 id="score-title">Achievement score</h2></div>
                <div class="monthly-battle-row" id="points-row"></div>
                <p class="monthly-result" id="score-explanation"></p>
            </div>
        </section>

        <section class="section section-compact">
            <div class="config-note" id="excluded-games"></div>
        </section>
    </main>

    <script src="/assets/app.js?v=<?= hash_file('sha256', __DIR__ . '/assets/app.js') ?>" defer></script>
</body>
</html>
