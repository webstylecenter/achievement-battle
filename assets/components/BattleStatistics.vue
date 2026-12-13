<script setup>
import { computed } from 'vue'
import { formatNumber, wholeNumber, formatAchievementRate } from '../battle'
import BattleHistory from './BattleHistory.vue'
const props = defineProps(['players', 'competition', 'platform'])
const cards = computed(() => {
    const { players, competition, platform: currentPlatform } = props
    const [left, right] = players
    const metrics = [
        [
            competition.starts_at ? 'Achievements since start' : 'Achievements',
            'achievement_count',
            formatNumber,
        ],
    ]

    if (currentPlatform !== 'playstation') {
        metrics.push(['Included playtime', 'hours_played', (value) => `${wholeNumber.format(value)}h`])
    }

    if (competition.starts_at) {
        metrics.push(
            ['Lifetime achievements after exclusions', 'lifetime_achievement_count', formatNumber],
            ['Lifetime perfect games', 'lifetime_completed_games', formatNumber],
        )
    }

    metrics.push(
        [
            competition.starts_at ? 'Perfect games since start' : 'Perfect games',
            'completed_games',
            formatNumber,
        ],
        ['Games with achievements', 'games_with_achievements', formatNumber],
    )

    if (currentPlatform !== 'playstation') {
        metrics.push([
            currentPlatform === 'all' ? 'Steam achievements per hour' : 'Achievements per hour',
            'steam_achievements_per_hour',
            formatAchievementRate,
        ])
    }

    return metrics.map(([label, field, format]) => {
        const leftScore = format(left[field])
        const rightScore = format(right[field])
        const comparable =
            Number.isFinite(left[field]) && Number.isFinite(right[field]) && leftScore !== rightScore
        const leftClass = comparable && left[field] > right[field] ? 'stat-winner' : ''
        const rightClass = comparable && right[field] > left[field] ? 'stat-winner' : ''

        return { label, field, leftClass, rightClass, leftScore, rightScore }
    })
})
</script>
<template>
    <section class="section" id="comparison">
        <div class="section-heading">
            <p class="eyebrow">Head to head</p>
            <h2>Battle statistics</h2>
        </div>

        <div class="stats-grid" id="stats-grid">
            <article v-for="card in cards" :key="card.field" class="stat-card">
                <div class="stat-title">{{ card.label }}</div>
                <div class="stat-comparison">
                    <strong :class="card.leftClass">{{ card.leftScore }}</strong
                    ><span>VS</span><strong :class="card.rightClass">{{ card.rightScore }}</strong>
                </div>
                <div class="stat-names">
                    <span :class="card.leftClass">{{ players[0].name }}</span
                    ><span :class="card.rightClass">{{ players[1].name }}</span>
                </div>
                <div
                    v-if="card.field === 'steam_achievements_per_hour'"
                    class="stat-names"
                    title="Approximate rate over the last seven days; requires seven days of playtime history."
                >
                    <span v-for="player in players" :key="player.key"
                        >Last week: {{ formatAchievementRate(player.weekly_achievements_per_hour) }}</span
                    >
                </div>
            </article>
        </div>
        <BattleHistory :players="players" />
    </section>
</template>
