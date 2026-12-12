'use strict';

const battleHero = document.getElementById('battle-hero');
const battleGrid = document.getElementById('battle-grid');
const winnerBanner = document.getElementById('winner-banner');
const snapshotTime = document.getElementById('snapshot-time');
const competitionNote = document.getElementById('competition-note');
const syncDetails = document.getElementById('sync-details');
const statsGrid = document.getElementById('stats-grid');
const recentGames = document.getElementById('recent-games');
const latestAchievements = document.getElementById('latest-achievements');
const sharedGames = document.getElementById('shared-games');
const raritySection = document.getElementById('rarity-section');
const rareAchievements = document.getElementById('rare-achievements');
const excludedGames = document.getElementById('excluded-games');
const confetti = document.getElementById('confetti');
const leftPortrait = document.getElementById('left-portrait');
const rightPortrait = document.getElementById('right-portrait');
const gameFallbackImage = '/assets/game-fallback.svg';
const platformSwitch = document.getElementById('platform-switch');
const platformToggle = document.getElementById('platform-toggle');
const platformMenu = document.getElementById('platform-menu');
const platformSwitchIcons = document.getElementById('platform-switch-icons');
const platformWarning = document.getElementById('playstation-warning');
const platformWarningTooltip = document.getElementById('playstation-warning-tooltip');
const platformMenuNote = document.getElementById('platform-menu-note');
const sharedGamesSection = document.getElementById('shared-games-section');
let currentPlatform = 'all';
let battleData = null;
let historyObserver;
let renderId = 0;

const numberFormatter = new Intl.NumberFormat('nl-NL');
const wholeNumber = new Intl.NumberFormat('nl-NL', { maximumFractionDigits: 0 });
const dateFormatter = new Intl.DateTimeFormat('nl-NL', {
    dateStyle: 'medium',
    timeStyle: 'short',
});
const dayFormatter = new Intl.DateTimeFormat('nl-NL', {
    dateStyle: 'medium',
});
const unlockDayFormatter = new Intl.DateTimeFormat('nl-NL', {
    dateStyle: 'medium',
    timeZone: 'Europe/Amsterdam',
});
const historyMonthFormatter = new Intl.DateTimeFormat('nl-NL', {
    month: 'long',
    year: 'numeric',
    timeZone: 'Europe/Amsterdam',
});
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

triggerVersusIntro();

fetch('/api.php', { cache: 'no-store' })
    .then(async (response) => {
        const body = await response.text();
        let data;

        try {
            data = JSON.parse(body);
        } catch {
            throw new Error('The API returned invalid JSON. Check the PHP error logs.');
        }

        if (!response.ok) {
            throw new Error(data.hint ? `${data.error} ${data.hint}` : data.error);
        }

        return data;
    })
    .then((data) => {
        battleData = data;
        renderBattle(data);
    })
    .catch((error) => {
        battleGrid.innerHTML = `<div class="error-card"><strong>Battle data is not ready.</strong><p>${escapeHtml(error.message)}</p></div>`;
    });

platformToggle?.addEventListener('click', () => {
    const opening = platformMenu.hidden;
    platformMenu.hidden = !opening;
    platformToggle.setAttribute('aria-expanded', String(opening));

    if (opening) {
        platformMenu.querySelector('[aria-checked="true"]')?.focus();
    }
});

platformMenu?.addEventListener('click', (event) => {
    const option = event.target instanceof Element ? event.target.closest('[data-platform]') : null;

    if (!option || !['all', 'pc', 'playstation'].includes(option.dataset.platform)) {
        return;
    }

    currentPlatform = option.dataset.platform;
    platformMenu.hidden = true;
    platformToggle.setAttribute('aria-expanded', 'false');
    platformToggle.focus();

    if (battleData !== null) {
        renderBattle(battleData, true);
    }
});

platformMenu?.addEventListener('keydown', (event) => {
    const options = [...platformMenu.querySelectorAll('[data-platform]')];
    const index = options.indexOf(document.activeElement);

    if (event.key === 'Escape') {
        event.preventDefault();
        platformMenu.hidden = true;
        platformToggle.setAttribute('aria-expanded', 'false');
        platformToggle.focus();
    } else if (['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
        event.preventDefault();
        const next = event.key === 'Home' ? 0
            : event.key === 'End' ? options.length - 1
                : (index + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length;
        options[next]?.focus();
    }
});

document.addEventListener('click', (event) => {
    if (platformSwitch && !platformSwitch.contains(event.target) && platformMenu && !platformMenu.hidden) {
        platformMenu.hidden = true;
        platformToggle.setAttribute('aria-expanded', 'false');
    }
});

function triggerVersusIntro() {
    if (reducedMotion || battleHero === null) {
        return;
    }

    window.setTimeout(() => {
        battleHero.classList.add('impact');
    }, 1050);

    window.setTimeout(() => {
        battleHero.classList.remove('impact');
    }, 1550);
}

function renderBattle(data, skipAnimations = false) {
    const players = displayPlayers(data.players ?? []);
    const generation = ++renderId;
    const competition = data.competition ?? {};

    if (players.length !== 2) {
        throw new Error('Expected exactly two players.');
    }

    if (leftPortrait !== null && players[0].fighter_image) {
        leftPortrait.src = players[0].fighter_image;
    }

    if (rightPortrait !== null && players[1].fighter_image) {
        rightPortrait.src = players[1].fighter_image;
    }

    renderPlatformMenu(data.players ?? [], data.playstation_sync ?? {});
    renderCompetitionNote(players, competition);
    renderHero(players, competition, data.sync ?? {}, skipAnimations, generation);
    renderMonthlyBattle(players, data.monthly_competition ?? {}, data.sync ?? {}, skipAnimations, generation);
    renderMonthlyHistory(filteredMonthlyHistory(data), players);
    renderStats(players, competition);
    renderAchievementHistory(players);
    renderAchievementScore(players, data.score_settings);
    renderRecent(players);
    renderLatestAchievements(players);
    if (sharedGamesSection !== null) {
        sharedGamesSection.hidden = currentPlatform === 'playstation';
    }

    if (sharedGamesSection === null || !sharedGamesSection.hidden) {
        renderShared(players, data.shared_games ?? []);
    }
    renderRare(players, data.score_settings.rare_percent);
    renderExcluded(data.excluded_games ?? []);

    if (data.generated_at) {
        snapshotTime.textContent = `Data refreshed: ${dateFormatter.format(new Date(data.generated_at))}`;
    }
}


function displayPlayers(players) {
    return players.map((player) => {
        const sources = player.platform_scores ?? {pc: player};

        const keys = currentPlatform === 'all' ? ['pc', 'playstation'] : [currentPlatform];
        const selected = keys.map((key) => sources[key]).filter(Boolean);
        const sum = (field) => selected.reduce((total, source) => total + Number(source[field] ?? 0), 0);
        const rare = selected.flatMap((source) => source.rare_achievements ?? []);
        const recent = selected.flatMap((source) => source.recent_games ?? []);

        rare.sort((a, b) => Number(a.percentage) - Number(b.percentage));
        recent.sort((a, b) => Number(b.last_played ?? 0) - Number(a.last_played ?? 0));

        return {
            ...player,
            achievement_count: sum('achievement_count'),
            lifetime_achievement_count: sum('lifetime_achievement_count'),
            completed_games: sum('completed_games'),
            lifetime_completed_games: sum('lifetime_completed_games'),
            games_with_achievements: sum('games_with_achievements'),
            monthly_achievement_count: sum('monthly_achievement_count'),
            hours_played: currentPlatform !== 'playstation'
                ? Number(sources.pc?.hours_played ?? 0)
                : 0,
            steam_achievements_per_hour: steamAchievementsPerHour(sources.pc),
            weekly_achievements_per_hour: sources.pc?.weekly_achievements_per_hour ?? null,
            battle_points: Math.round(sum('battle_points')),
            rare_count: sum('rare_count'),
            unlock_days: selected.map((source) => source.unlock_days ?? {}),
            week_days: selected.map((source) => source.week_days ?? {}),
            recent_achievements: selected.flatMap((source) => source.recent_achievements ?? [])
                .sort((a, b) => b.unlock_time - a.unlock_time).slice(0, 10),
            rare_achievements: rare.slice(0, 10),
            recent_games: recent.slice(0, 4),
        };
    });
}

function filteredMonthlyHistory(data) {
    const history = data.platform_monthly_histories ?? {};
    const pc = history.pc ?? data.monthly_history ?? [];
    const playstation = history.playstation ?? [];

    if (currentPlatform === 'playstation') {
        return playstation;
    }

    if (currentPlatform === 'pc') {
        return pc;
    }

    return pc.map((row, index) => {
        const players = { ...row.players };

        for (const key of Object.keys(players)) {
            players[key] += Number(playstation[index]?.players?.[key] ?? 0);
        }

        return { ...row, players };
    });
}

function renderPlatformMenu(players, sync) {
    if (platformMenu === null || platformSwitchIcons === null) {
        return;
    }

    platformSwitchIcons.innerHTML = currentPlatform === 'all'
        ? '<img src="/assets/platforms/steam.svg" alt=""><img src="/assets/platforms/playstation.svg" alt="">'
        : currentPlatform === 'pc'
            ? '<img src="/assets/platforms/steam.svg" alt="">'
            : '<img src="/assets/platforms/playstation.svg" alt="">';
    const platformLabel = currentPlatform === 'all' ? 'All platforms'
        : currentPlatform === 'pc' ? 'Steam' : 'PlayStation';
    platformToggle.setAttribute('aria-label', `Select platform: ${platformLabel}`);

    platformMenu.querySelectorAll('[data-platform]').forEach((option) => {
        option.setAttribute('aria-checked', String(option.dataset.platform === currentPlatform));
    });

    if (platformWarning !== null && platformWarningTooltip !== null) {
        platformWarning.hidden = sync.stale !== true;

        if (sync.stale === true) {
            const lastSuccess = sync.last_success_at
                ? dateFormatter.format(new Date(sync.last_success_at))
                : 'unknown';
            platformWarningTooltip.textContent = `PlayStation data may be out of date (last recorded import: ${lastSuccess}). Check the sync service and PSN token if it has been over 24 hours.`;
            document.getElementById('playstation-option')?.setAttribute('aria-describedby', 'playstation-warning-tooltip');
        } else {
            document.getElementById('playstation-option')?.removeAttribute('aria-describedby');
        }
    }

    if (platformMenuNote !== null) {
        const missing = players.filter((player) => player.platform_scores?.playstation?.imported !== true);
        platformMenuNote.hidden = missing.length === 0;
        platformMenuNote.textContent = missing.length > 0
            ? `No PlayStation import for: ${missing.map((player) => player.name).join(', ')}.`
            : '';
    }
}

function sourceBadge(platform) {
    const source = platform === 'playstation' ? 'playstation' : 'steam';
    const name = source === 'playstation' ? 'PlayStation' : 'Steam';

    return `<span class="source-badge" title="${name}" aria-label="${name}"><img src="/assets/platforms/${source}.svg" alt="" aria-hidden="true"></span>`;
}

function renderCompetitionNote(players, competition) {
    if (!competition.starts_at) {
        competitionNote.textContent = 'Battle score counts all unlocked achievements.';
        return;
    }

    const startDate = dayFormatter.format(new Date(competition.starts_at));
    const source = players.find((player) => player.key === competition.source_player);
    competitionNote.textContent = source
        ? `Battle score counts achievements unlocked since ${startDate}, when ${source.name}'s Steam account was created.`
        : `Battle score counts achievements unlocked since ${startDate}.`;
}

function renderHero(players, competition, sync, skipAnimations = false, generation = renderId) {
    const maxAchievements = Math.max(...players.map((player) => player.achievement_count), 1);
    const counterLabel = competition.starts_at ? 'achievements since battle start' : 'counted achievements';
    const completedLabel = competition.starts_at ? 'perfect games since start' : 'perfect games';

    battleGrid.innerHTML = players.map((player, index) => `
        ${index === 1 ? '<div class="versus">VS</div>' : ''}
        <article class="fighter" data-player="${escapeHtml(player.key)}">
            <div class="fighter-top">
                <img class="avatar" src="${escapeAttribute(player.avatar)}" alt="${escapeAttribute(player.name)}">
                <div>
                    <h2 class="fighter-name">${escapeHtml(player.name)}</h2>
                    <p class="steam-name">Steam: ${escapeHtml(player.steam_name)}</p>
                </div>
            </div>
            <div class="counter-wrap">
                <span class="counter" data-target="${player.achievement_count}">0</span>
                <div class="counter-label">${counterLabel}</div>
            </div>
            <div class="progress-track" aria-hidden="true">
                <div class="progress-fill" data-width="${(player.achievement_count / maxAchievements) * 100}"></div>
            </div>
            <div class="mini-stats">
                <div class="mini-stat">
                    <strong>${numberFormatter.format(player.completed_games)}</strong>
                    <span>${completedLabel}</span>
                </div>
                <div class="mini-stat">
                    <strong>${currentPlatform === 'playstation' ? '—' : `${wholeNumber.format(player.hours_played)}h`}</strong>
                    <span>${currentPlatform === 'playstation' ? 'playtime not imported' : 'Steam playtime'}</span>
                </div>
            </div>
        </article>
    `).join('');

    installImageFallbacks(battleGrid);

    const duration = reducedMotion || skipAnimations ? 50 : 2000;
    const delay = reducedMotion || skipAnimations ? 0 : 700;
    const counters = [...document.querySelectorAll('.counter')];
    const fills = [...document.querySelectorAll('.progress-fill')];

    window.setTimeout(() => {
        if (generation !== renderId) {
            return;
        }

        fills.forEach((fill) => {
            fill.animate(
                [{ width: '0%' }, { width: `${fill.dataset.width}%` }],
                { duration, easing: 'cubic-bezier(.42,0,.85,1)', fill: 'forwards' },
            );
        });

        const startedAt = performance.now();

        function tick(now) {
            if (generation !== renderId) {
                return;
            }

            const rawProgress = Math.min((now - startedAt) / duration, 1);
            const acceleratedProgress = rawProgress * rawProgress * rawProgress;

            counters.forEach((counter) => {
                const target = Number(counter.dataset.target);
                counter.textContent = numberFormatter.format(Math.round(target * acceleratedProgress));
            });

            if (rawProgress < 1) {
                requestAnimationFrame(tick);
                return;
            }

            if (sync.initial_complete === false) {
                winnerBanner.hidden = true;
                return;
            }

            revealWinner(players, !skipAnimations);
        }

        requestAnimationFrame(tick);
    }, delay);
}

function renderMonthlyBattle(players, competition, sync, skipAnimations = false, generation = renderId) {
    const battle = document.getElementById('monthly-battle');
    const range = document.getElementById('monthly-range');
    const leftName = document.getElementById('monthly-left-name');
    const rightName = document.getElementById('monthly-right-name');
    const leftCount = document.getElementById('monthly-left-count');
    const rightCount = document.getElementById('monthly-right-count');
    const leftFill = document.getElementById('monthly-left-fill');
    const rightFill = document.getElementById('monthly-right-fill');
    const result = document.getElementById('monthly-result');

    if (
        battle === null
        || range === null
        || leftName === null
        || rightName === null
        || leftCount === null
        || rightCount === null
        || leftFill === null
        || rightFill === null
        || result === null
    ) {
        return;
    }

    if (sync.initial_complete === false) {
        battle.hidden = true;
        return;
    }

    const [left, right] = players;
    const leftTarget = Number(left.monthly_achievement_count ?? 0);
    const rightTarget = Number(right.monthly_achievement_count ?? 0);
    const leftTargetPercent = battleLeftPercentage(leftTarget, rightTarget);

    leftName.textContent = left.name;
    rightName.textContent = right.name;
    leftCount.textContent = '0';
    rightCount.textContent = '0';
    leftFill.style.width = '50%';
    rightFill.style.width = '50%';
    result.textContent = '';

    const resetTime = 'the 1st of the month at 00:00 NL';

    if (competition.starts_at && competition.ends_at) {
        range.textContent = `${dayFormatter.format(new Date(competition.starts_at))} – ${dayFormatter.format(new Date(competition.ends_at))}`;
    } else {
        range.textContent = `Resets ${resetTime}`;
    }

    battle.hidden = false;

    const delay = reducedMotion || skipAnimations ? 0 : 700;
    const duration = reducedMotion || skipAnimations ? 50 : 2000;

    window.setTimeout(() => {
        if (generation !== renderId) {
            return;
        }

        const startedAt = performance.now();

        function tick(now) {
            if (generation !== renderId) {
                return;
            }

            const rawProgress = Math.min((now - startedAt) / duration, 1);
            const progress = rawProgress * rawProgress * rawProgress;
            const currentLeftPercent = 50 + ((leftTargetPercent - 50) * progress);

            leftCount.textContent = numberFormatter.format(Math.round(leftTarget * progress));
            rightCount.textContent = numberFormatter.format(Math.round(rightTarget * progress));
            leftFill.style.width = `${currentLeftPercent}%`;
            rightFill.style.width = `${100 - currentLeftPercent}%`;

            if (rawProgress < 1) {
                requestAnimationFrame(tick);
                return;
            }

            result.textContent = monthlyResultText(left, right, leftTarget, rightTarget);
        }

        requestAnimationFrame(tick);
    }, delay);
}

function battleLeftPercentage(leftScore, rightScore) {
    if (leftScore === rightScore || leftScore + rightScore === 0) {
        return 50;
    }

    const proportional = (leftScore / (leftScore + rightScore)) * 100;

    return Math.min(85, Math.max(15, proportional));
}

function monthlyResultText(left, right, leftScore, rightScore) {
    const resetTime = 'the 1st of the month at 00:00 NL';

    if (leftScore === 0 && rightScore === 0) {
        return `No achievements unlocked yet this month · resets ${resetTime}`;
    }

    if (leftScore === rightScore) {
        return `Monthly battle is tied at ${numberFormatter.format(leftScore)} · resets ${resetTime}`;
    }

    const winner = leftScore > rightScore ? left : right;
    const lead = Math.abs(leftScore - rightScore);

    return `${winner.name} leads this month by ${numberFormatter.format(lead)} achievement${lead === 1 ? '' : 's'} · resets ${resetTime}`;
}

function renderMonthlyHistory(rows, players) {
    const toggle = document.getElementById('monthly-history-toggle');
    const container = document.getElementById('monthly-history');

    if (toggle === null || container === null || players.length !== 2) {
        return;
    }

    const [left, right] = players;
    const history = Array.isArray(rows) ? rows : [];
    const validRows = history.filter((row) => (
        row !== null
        && typeof row === 'object'
        && typeof row.starts_at === 'string'
        && typeof row.ends_at === 'string'
        && row.players !== null
        && typeof row.players === 'object'
    ));

    container.innerHTML = `
        <div class="period-history-heading">
            <strong>Previous months</strong>
            <span>${escapeHtml(left.name)} / ${escapeHtml(right.name)}</span>
        </div>
        <div class="period-history-list">
            ${validRows.map((row) => {
                const start = new Date(row.starts_at);
                const end = new Date(row.ends_at);
                const leftScore = Math.max(0, Number(row.players[left.key] ?? 0));
                const rightScore = Math.max(0, Number(row.players[right.key] ?? 0));

                if (!Number.isFinite(start.getTime()) || !Number.isFinite(end.getTime())) {
                    return '';
                }

                const label = historyMonthFormatter.format(start);
                const leftPercent = battleLeftPercentage(leftScore, rightScore);

                return `
                    <div class="period-history-row">
                        <span class="period-history-date">${escapeHtml(label)}</span>
                        <div class="period-history-scores" aria-label="${escapeAttribute(`${left.name}: ${leftScore}, ${right.name}: ${rightScore}`)}">
                            <strong class="period-history-peter">${numberFormatter.format(leftScore)}</strong>
                            <span class="period-history-meter" aria-hidden="true">
                                <span class="period-history-meter-left" style="width: ${leftPercent}%"></span>
                                <span class="period-history-meter-right" style="width: ${100 - leftPercent}%"></span>
                            </span>
                            <strong class="period-history-florian">${numberFormatter.format(rightScore)}</strong>
                        </div>
                    </div>
                `;
            }).join('') || '<p class="period-history-empty">No previous months available yet.</p>'}
        </div>
    `;

    container.hidden = true;
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-label', 'Show previous months');

    toggle.onclick = () => {
        const expanded = toggle.getAttribute('aria-expanded') === 'true';
        container.hidden = expanded;
        toggle.setAttribute('aria-expanded', String(!expanded));
        toggle.setAttribute('aria-label', `${expanded ? 'Show' : 'Hide'} previous months`);
    };
}

function revealWinner(players, showConfetti = true) {
    const [left, right] = players;

    if (left.achievement_count === right.achievement_count) {
        winnerBanner.textContent = `Dead heat: both have ${numberFormatter.format(left.achievement_count)} counted achievements.`;
        winnerBanner.hidden = false;
        return;
    }

    const winner = left.achievement_count > right.achievement_count ? left : right;
    const loser = winner === left ? right : left;
    const lead = winner.achievement_count - loser.achievement_count;

    winnerBanner.textContent = `${winner.name} leads by ${numberFormatter.format(lead)} achievements.`;
    winnerBanner.hidden = false;

    if (!reducedMotion && showConfetti) {
        launchConfetti(winner.key);
    }
}

function launchConfetti(winnerKey) {
    const colors = winnerKey === 'peter'
        ? ['#4bbcff', '#93dcff', '#ffd166', '#ffffff']
        : ['#ff6b9a', '#ffb0ca', '#ffd166', '#ffffff'];

    for (let index = 0; index < 110; index++) {
        const piece = document.createElement('span');
        piece.className = 'confetti-piece';
        piece.style.left = `${Math.random() * 100}%`;
        piece.style.background = colors[index % colors.length];
        piece.style.setProperty('--delay', `${Math.random() * 0.8}s`);
        piece.style.setProperty('--duration', `${2.7 + Math.random() * 1.3}s`);
        piece.style.setProperty('--drift', `${-120 + Math.random() * 240}px`);
        piece.style.setProperty('--rotation', `${360 + Math.random() * 720}deg`);
        confetti.appendChild(piece);
    }

    window.setTimeout(() => {
        confetti.replaceChildren();
    }, 5200);
}

function steamAchievementsPerHour(score) {
    const hours = score?.playtime_minutes != null ? score.playtime_minutes / 60 : score?.hours_played;
    return hours > 0 ? score.lifetime_achievement_count / hours : null;
}

function formatAchievementRate(value) {
    return Number.isFinite(value)
        ? new Intl.NumberFormat('nl-NL', {minimumFractionDigits: 2, maximumFractionDigits: 2}).format(value)
        : '—';
}

function renderStats(players, competition) {
    const [left, right] = players;
    const metrics = [
        [competition.starts_at ? 'Achievements since start' : 'Achievements', 'achievement_count', formatNumber],
    ];

    if (currentPlatform !== 'playstation') {
        metrics.push(['Included playtime', 'hours_played', (value) => `${wholeNumber.format(value)}h`]);
    }

    if (competition.starts_at) {
        metrics.push(
            ['Lifetime achievements after exclusions', 'lifetime_achievement_count', formatNumber],
            ['Lifetime perfect games', 'lifetime_completed_games', formatNumber],
        );
    }

    metrics.push(
        [competition.starts_at ? 'Perfect games since start' : 'Perfect games', 'completed_games', formatNumber],
        ['Games with achievements', 'games_with_achievements', formatNumber],
    );

    if (currentPlatform !== 'playstation') {
        metrics.push([
            currentPlatform === 'all' ? 'Steam achievements per hour' : 'Achievements per hour',
            'steam_achievements_per_hour',
            formatAchievementRate,
        ]);
    }

    statsGrid.innerHTML = metrics.map(([label, field, format]) => {
        const leftScore = format(left[field]);
        const rightScore = format(right[field]);
        const comparable = Number.isFinite(left[field]) && Number.isFinite(right[field]) && leftScore !== rightScore;
        const leftClass = comparable && left[field] > right[field] ? 'stat-winner' : '';
        const rightClass = comparable && right[field] > left[field] ? 'stat-winner' : '';

        return `
            <article class="stat-card">
                <div class="stat-title">${label}</div>
                <div class="stat-comparison">
                    <strong class="${leftClass}">${leftScore}</strong>
                    <span>VS</span>
                    <strong class="${rightClass}">${rightScore}</strong>
                </div>
                <div class="stat-names">
                    <span class="${leftClass}">${escapeHtml(left.name)}</span>
                    <span class="${rightClass}">${escapeHtml(right.name)}</span>
                </div>
                ${field === 'steam_achievements_per_hour' ? `
                    <div class="stat-names" title="Approximate rate over the last seven days; requires seven days of playtime history.">
                        <span>Last week: ${formatAchievementRate(left.weekly_achievements_per_hour)}</span>
                        <span>Last week: ${formatAchievementRate(right.weekly_achievements_per_hour)}</span>
                    </div>
                ` : ''}
            </article>
        `;
    }).join('');
}

function renderRecent(players) {
    recentGames.innerHTML = players.map((player) => `
        <article class="player-recent">
            <h3 class="panel-title">${escapeHtml(player.name)}</h3>
            <div class="game-cards">
                ${(player.recent_games ?? []).map((game) => `
                    <div class="game-card">
                        <img src="${escapeAttribute(game.image)}" data-fallback="${escapeAttribute(game.icon)}" data-final-fallback="${gameFallbackImage}" alt="" loading="lazy">
                        <div class="game-card-body">
                            <strong>${sourceBadge(game.platform ?? 'pc')} ${escapeHtml(game.name)}</strong>
                            <span>${game.hours === null
                                ? 'Last achievement: ' + dateFormatter.format(new Date(Number(game.last_played) * 1000))
                                : wholeNumber.format(game.hours) + ' hours total'}</span>
                        </div>
                    </div>
                `).join('') || '<p>No recent games available.</p>'}
            </div>
        </article>
    `).join('');

    installImageFallbacks(recentGames);
}

function renderLatestAchievements(players) {
    latestAchievements.innerHTML = players.map((player) => `
        <article class="rare-column">
            <h3 class="panel-title">${escapeHtml(player.name)}</h3>
            <div class="rare-list">
                ${player.recent_achievements.map((achievement) => `
                    <div class="rare-item latest-achievement">
                        <img src="${escapeAttribute(achievement.game_image || gameFallbackImage)}" data-final-fallback="${gameFallbackImage}" alt="" loading="lazy">
                        <div>
                            <strong>${escapeHtml(achievement.name)}</strong>
                            <span>${escapeHtml(achievement.game_name || 'Unknown game')} | ${escapeHtml(achievement.description || 'No description available.')}</span>
                            <span>${unlockDayFormatter.format(new Date(achievement.unlock_time * 1000))}</span>
                        </div>
                        ${sourceBadge(achievement.platform)}
                    </div>
                `).join('') || '<p>No dated achievements available for this player.</p>'}
            </div>
        </article>
    `).join('');

    installImageFallbacks(latestAchievements);
}

function renderShared(players, games) {
    const [left, right] = players;

    if (games.length === 0) {
        sharedGames.innerHTML = '<div class="config-note">No unfinished games that both players have played were found.</div>';
        return;
    }

    sharedGames.innerHTML = games.map((game) => {
        const leftStats = game.players[left.key];
        const rightStats = game.players[right.key];
        const lastPlayed = game.last_played > 0
            ? `Last activity ${dayFormatter.format(new Date(game.last_played * 1000))}`
            : 'No recent activity date';

        return `
            <article class="shared-row">
                <div class="shared-game-info">
                    <img class="shared-game-cover" src="${escapeAttribute(game.image)}" data-fallback="${escapeAttribute(game.icon)}" data-final-fallback="${gameFallbackImage}" alt="" loading="lazy">
                    <div class="shared-game-copy">
                        <strong>${escapeHtml(game.name)}</strong>
                        <span>${numberFormatter.format(game.achievement_total)} achievements · ${lastPlayed}</span>
                    </div>
                </div>
                ${sharedPlayer(left, leftStats, game.winner === left.key, game.achievement_total)}
                ${sharedPlayer(right, rightStats, game.winner === right.key, game.achievement_total)}
            </article>
        `;
    }).join('');

    installImageFallbacks(sharedGames);
}

function sharedPlayer(player, stats, isWinner, total) {
    return `
        <div class="shared-player ${isWinner ? 'winner' : ''}">
            <div class="shared-player-top">
                <strong>${escapeHtml(player.name)}</strong>
                <span>${stats.unlocked} / ${total}</span>
            </div>
            <div class="micro-progress"><span style="width:${Math.min(stats.percentage, 100)}%"></span></div>
            <small>${stats.percentage}% complete · ${wholeNumber.format(stats.hours)}h played ${isWinner ? '· leading' : ''}</small>
        </div>
    `;
}

function renderRare(players, rarePercent) {
    const hasRarityData = players.some((player) => player.rare_count > 0 || (player.rare_achievements ?? []).length > 0);

    if (!hasRarityData) {
        raritySection.hidden = true;
        return;
    }

    raritySection.hidden = false;
    rareAchievements.innerHTML = players.map((player) => `
        <article class="rare-column">
            <h3 class="panel-title rare-heading">${escapeHtml(player.name)}
                <span title="Unlocked by ${Number(rarePercent)}% of players or fewer">${numberFormatter.format(player.rare_count)} rare</span>
            </h3>
            <div class="rare-list">
                ${(player.rare_achievements ?? []).map((achievement) => `
                    <div class="rare-item">
                        <img src="${escapeAttribute(achievement.game_image)}" data-final-fallback="${gameFallbackImage}" alt="" loading="lazy">
                        <div>
                            <strong>${sourceBadge(achievement.platform ?? 'pc')} ${escapeHtml(achievement.name)}</strong>
                            <span>${escapeHtml(achievement.game_name)}</span>
                        </div>
                        <div class="rarity-percent">${Number(achievement.percentage).toFixed(1)}%</div>
                    </div>
                `).join('') || '<p>No rarity data available for this player.</p>'}
            </div>
        </article>
    `).join('');

    installImageFallbacks(rareAchievements);
}

function renderExcluded(games) {
    if (games.length === 0) {
        excludedGames.innerHTML = '<strong>Excluded games:</strong> none.';
        return;
    }

    excludedGames.innerHTML = `<strong>Excluded from every battle statistic:</strong> ${games
        .map((game) => `${escapeHtml(game.name)}`)
        .join(', ')}.`;
}

function installImageFallbacks(container) {
    container.querySelectorAll('img[data-fallback], img[data-final-fallback]').forEach((image) => {
        image.addEventListener('error', () => {
            const fallback = image.dataset.fallback ?? '';
            const finalFallback = image.dataset.finalFallback ?? gameFallbackImage;

            if (image.dataset.fallbackAttempted !== 'true' && fallback !== '') {
                image.dataset.fallbackAttempted = 'true';
                image.src = fallback;
                return;
            }

            const finalUrl = new URL(finalFallback, document.baseURI).href;

            if (image.src !== finalUrl) {
                image.src = finalFallback;
            }
        });
    });
}

function formatNumber(value) {
    return numberFormatter.format(value);
}

function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function escapeAttribute(value) {
    return escapeHtml(value);
}

function renderAchievementScore([left, right], settings) {
    const share = battleLeftPercentage(left.battle_points, right.battle_points);
    const playerScore = (player, side) => `
        <div class="monthly-score monthly-score-${side}">
            <span class="monthly-player">${escapeHtml(player.name)}</span>
            <strong>${numberFormatter.format(player.battle_points)}</strong>
        </div>`;

    // document.getElementById('score-explanation').textContent = ``;
    document.getElementById('points-row').innerHTML = `
        ${playerScore(left, 'left')}
        <div class="monthly-track" aria-hidden="true">
            <div class="monthly-fill monthly-fill-left" style="width:${share}%"></div>
            <div class="monthly-fill monthly-fill-right" style="width:${100 - share}%"></div>
            <div class="monthly-clash" style="left:${share}%"><span>VS</span></div>
        </div>
        ${playerScore(right, 'right')}`;
    document.getElementById('achievement-score').hidden = false;
}

const historyButtons = document.querySelectorAll('.history-period button');
for (const button of historyButtons) {
    button.addEventListener('click', () => {
        for (const option of historyButtons) {
            option.setAttribute('aria-pressed', String(option === button));
        }
        if (battleData !== null) {
            renderAchievementHistory(displayPlayers(battleData.players));
        }
    });
}

function renderAchievementHistory(players) {
    const card = document.getElementById('achievement-history');
    const plot = document.getElementById('history-plot');
    const period = document.querySelector('.history-period [aria-pressed="true"]').value;
    const weekly = period === 'week';
    const today = Date.parse(weekly
        ? new Date().toLocaleDateString('sv-SE', {timeZone: 'Europe/Amsterdam'})
        : new Date().toISOString().slice(0, 10));
    const dayMs = 86_400_000;
    const date = new Date(today);
    let start = today;
    let end = today;
    if (weekly) {
        start -= ((date.getUTCDay() + 6) % 7) * dayMs;
        end = start + 6 * dayMs;
    } else if (period === 'year') {
        start = date.setUTCFullYear(date.getUTCFullYear() - 1);
    }

    const series = players.map((player) => {
        const counts = new Map();
        for (const days of weekly ? player.week_days : player.unlock_days) {
            for (const [day, count] of Object.entries(days)) {
                const time = Date.parse(day);
                if (Number.isFinite(time) && time <= today && (period === 'all' || time >= start)) {
                    if (period === 'all') {
                        start = Math.min(start, time);
                    }
                    counts.set(time, (counts.get(time) ?? 0) + count);
                }
            }
        }
        return [...counts].sort(([a], [b]) => a - b);
    });
    const gains = series.map((entries) => entries.reduce((sum, [, count]) => sum + count, 0));
    const totals = weekly ? gains : players.map((player) => player.achievement_count);
    const ceiling = Math.max(2, 2 * Math.ceil(Math.max(...totals) / 2));
    const width = weekly ? 7 * dayMs : Math.max(dayMs, end - start);
    const x = (time) => (1000 * (time - start) / width).toFixed(2);
    const y = (count) => (200 - 200 * count / ceiling).toFixed(2);
    const paths = series.map((entries, index) => {
        // Earlier and undated battle unlocks belong to the opening balance.
        let total = totals[index] - gains[index];
        let path = `M0 ${y(total)}`;
        for (const [time, count] of entries) {
            total += count;
            if (weekly) {
                path += `H${x(time + dayMs / 2)}V${y(total)}`;
            } else if (time === start) {
                path = `M0 ${y(total)}`;
            } else {
                path += `H${x(time)}V${y(total)}`;
            }
        }
        return path + (weekly ? `H${x(today + dayMs)}` : 'H1000');
    });
    const legend = players.map((player, index) => `
        <span class="history-player">${escapeHtml(player.name)} · ${numberFormatter.format(totals[index])}</span>`).join('');
    card.hidden = false;
    if (!weekly && totals.every((total) => total === 0)) {
        plot.textContent = 'No counted achievements available for this platform.';
        return;
    }

    const dateLabel = (time) => new Date(time).toLocaleDateString('en-GB', {timeZone: 'UTC', dateStyle: 'medium'});
    const labels = weekly
        ? ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']
        : [dateLabel(start), dateLabel(end)];
    plot.innerHTML = `
        <div class="history-legend">${legend}</div>
        <div class="history-chart">
            <div class="history-scale">${[ceiling, ceiling / 2, 0].map((n) => `<span>${numberFormatter.format(n)}</span>`).join('')}</div>
            <svg viewBox="0 0 1000 200" preserveAspectRatio="none" role="img" aria-label="Battle achievement count from ${dateLabel(start)} to ${dateLabel(end)}">
                <path class="history-grid" d="M0 0H1000 M0 100H1000 M0 200H1000"/>
                <g class="history-series">
                    ${paths.map((d, i) => `<path class="area side-${i}" d="${d}V200H0Z"/>`).join('')}
                    ${paths.map((d, i) => `<path class="line side-${i}" d="${d}"/>`).join('')}
                </g>
            </svg>
            <div class="history-dates${weekly ? ' history-week' : ''}">${labels.map((label) => `<span>${label}</span>`).join('')}</div>
        </div>`;
    if (!reducedMotion && 'IntersectionObserver' in window && !card.classList.contains('revealed')) {
        historyObserver ??= new IntersectionObserver(([entry]) => {
            if (entry.isIntersecting) {
                card.classList.add('revealed');
                historyObserver.disconnect();
            }
        });
        card.classList.add('animate-history');
        historyObserver.observe(card);
    }
}
