export const numberFormatter = new Intl.NumberFormat('nl-NL')
export const wholeNumber = new Intl.NumberFormat('nl-NL', { maximumFractionDigits: 0 })
export const dateFormatter = new Intl.DateTimeFormat('nl-NL', {
    dateStyle: 'medium',
    timeStyle: 'short',
})
export const dayFormatter = new Intl.DateTimeFormat('nl-NL', {
    dateStyle: 'medium',
})
export const unlockDayFormatter = new Intl.DateTimeFormat('nl-NL', {
    dateStyle: 'medium',
    timeZone: 'Europe/Amsterdam',
})
export const historyMonthFormatter = new Intl.DateTimeFormat('nl-NL', {
    month: 'long',
    year: 'numeric',
    timeZone: 'Europe/Amsterdam',
})
export const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
export function displayPlayers(players, currentPlatform) {
    return players.map((player) => {
        const sources = player.platform_scores ?? { pc: player }

        const keys = currentPlatform === 'all' ? ['pc', 'playstation'] : [currentPlatform]
        const selected = keys.map((key) => sources[key]).filter(Boolean)
        const sum = (field) => selected.reduce((total, source) => total + Number(source[field] ?? 0), 0)
        const rare = selected.flatMap((source) => source.rare_achievements ?? [])
        const recent = selected.flatMap((source) => source.recent_games ?? [])

        rare.sort((a, b) => Number(a.percentage) - Number(b.percentage))
        recent.sort((a, b) => Number(b.last_played ?? 0) - Number(a.last_played ?? 0))

        return {
            ...player,
            achievement_count: sum('achievement_count'),
            lifetime_achievement_count: sum('lifetime_achievement_count'),
            completed_games: sum('completed_games'),
            lifetime_completed_games: sum('lifetime_completed_games'),
            games_with_achievements: sum('games_with_achievements'),
            monthly_achievement_count: sum('monthly_achievement_count'),
            hours_played: currentPlatform !== 'playstation' ? Number(sources.pc?.hours_played ?? 0) : 0,
            steam_achievements_per_hour: steamAchievementsPerHour(sources.pc),
            weekly_achievements_per_hour: sources.pc?.weekly_achievements_per_hour ?? null,
            battle_points: Math.round(sum('battle_points')),
            rare_count: sum('rare_count'),
            unlock_days: selected.map((source) => source.unlock_days ?? {}),
            week_days: selected.map((source) => source.week_days ?? {}),
            recent_achievements: selected
                .flatMap((source) => source.recent_achievements ?? [])
                .sort((a, b) => b.unlock_time - a.unlock_time)
                .slice(0, 10),
            rare_achievements: rare.slice(0, 10),
            recent_games: recent.slice(0, 4),
        }
    })
}

export function filteredMonthlyHistory(data, currentPlatform) {
    const history = data.platform_monthly_histories ?? {}
    const pc = history.pc ?? data.monthly_history ?? []
    const playstation = history.playstation ?? []

    if (currentPlatform === 'playstation') {
        return playstation
    }

    if (currentPlatform === 'pc') {
        return pc
    }

    return pc.map((row, index) => {
        const players = { ...row.players }

        for (const key of Object.keys(players)) {
            players[key] += Number(playstation[index]?.players?.[key] ?? 0)
        }

        return { ...row, players }
    })
}

export function battleLeftPercentage(leftScore, rightScore) {
    if (leftScore === rightScore || leftScore + rightScore === 0) {
        return 50
    }

    const proportional = (leftScore / (leftScore + rightScore)) * 100

    return Math.min(85, Math.max(15, proportional))
}

export function monthlyResultText(left, right, leftScore, rightScore) {
    const resetTime = 'the 1st of the month at 00:00 NL'

    if (leftScore === 0 && rightScore === 0) {
        return `No achievements unlocked yet this month · resets ${resetTime}`
    }

    if (leftScore === rightScore) {
        return `Monthly battle is tied at ${numberFormatter.format(leftScore)} · resets ${resetTime}`
    }

    const winner = leftScore > rightScore ? left : right
    const lead = Math.abs(leftScore - rightScore)

    return `${winner.name} leads this month by ${numberFormatter.format(lead)} achievement${lead === 1 ? '' : 's'} · resets ${resetTime}`
}

export function steamAchievementsPerHour(score) {
    const hours = score?.playtime_minutes != null ? score.playtime_minutes / 60 : score?.hours_played
    return hours > 0 ? score.lifetime_achievement_count / hours : null
}

export function formatAchievementRate(value) {
    return Number.isFinite(value)
        ? new Intl.NumberFormat('nl-NL', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value)
        : '—'
}

export function formatNumber(value) {
    return numberFormatter.format(value)
}
