<script setup>
import { t } from '../i18n'
import { computed } from 'vue'
import { formatNumber, wholeNumber, formatAchievementRate } from '../battle'
import BattleHistory from './BattleHistory.vue'
const props = defineProps(['players', 'competition', 'platform'])
const cards = computed(() => {
    const { players, competition, platform: currentPlatform } = props
    const [left, right] = players
    const metrics = [
        [competition.starts_at ? t('since') : t('achievements'), 'achievement_count', formatNumber],
    ]

    if (currentPlatform !== 'playstation') {
        metrics.push([t('playtime'), 'hours_played', (value) => `${wholeNumber.format(value)}h`])
    }

    if (competition.starts_at) {
        metrics.push(
            [t('lifetime'), 'lifetime_achievement_count', formatNumber],
            [t('perfectTotal'), 'lifetime_completed_games', formatNumber],
        )
    }

    metrics.push(
        [competition.starts_at ? t('perfectSince') : t('perfect'), 'completed_games', formatNumber],
        [t('withAchievements'), 'games_with_achievements', formatNumber],
    )

    if (currentPlatform !== 'playstation') {
        metrics.push([
            currentPlatform === 'all' ? t('steamRate') : t('rate'),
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
            <p class="eyebrow">{{ t('head') }}</p>
            <h2>{{ t('stats') }}</h2>
        </div>

        <div class="stats-grid" id="stats-grid">
            <article v-for="card in cards" :key="card.field" class="stat-card">
                <div class="stat-title">{{ card.label }}</div>
                <div class="stat-comparison">
                    <strong :class="card.leftClass">{{ card.leftScore }}</strong><span>VS</span
                    ><strong :class="card.rightClass">{{ card.rightScore }}</strong>
                </div>
                <div class="stat-names">
                    <span :class="card.leftClass">{{ players[0].name }}</span><span
                        :class="card.rightClass"
                        >{{ players[1].name }}</span
                    >
                </div>
                <div
                    v-if="card.field === 'steam_achievements_per_hour'"
                    class="stat-names"
                    :title="t('approximate')"
                >
                    <span v-for="player in players" :key="player.key"
                        >{{ t('lastWeek') }}
                        {{ formatAchievementRate(player.weekly_achievements_per_hour) }}</span
                    >
                </div>
            </article>
        </div>
        <BattleHistory :players="players" />
    </section>
</template>
