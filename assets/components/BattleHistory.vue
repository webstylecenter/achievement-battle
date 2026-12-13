<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue'
import { numberFormatter, reducedMotion } from '../battle'
const props = defineProps(['players'])
const card = ref(null)
const selection = ref('year')
let observer
onMounted(() => {
    if (!reducedMotion && 'IntersectionObserver' in window) {
        observer = new IntersectionObserver(([entry]) => {
            if (entry.isIntersecting) {
                card.value.classList.add('revealed')
                observer.disconnect()
            }
        })
        card.value.classList.add('animate-history')
        observer.observe(card.value)
    }
})
onUnmounted(() => observer?.disconnect())
const chart = computed(() => {
    const players = props.players
    const period = selection.value
    const weekly = period === 'week'
    const today = Date.parse(
        weekly
            ? new Date().toLocaleDateString('sv-SE', { timeZone: 'Europe/Amsterdam' })
            : new Date().toISOString().slice(0, 10),
    )
    const dayMs = 86_400_000
    const date = new Date(today)
    let start = today
    let end = today
    if (weekly) {
        start -= ((date.getUTCDay() + 6) % 7) * dayMs
        end = start + 6 * dayMs
    } else if (period === 'year') {
        start = date.setUTCFullYear(date.getUTCFullYear() - 1)
    }

    const series = players.map((player) => {
        const counts = new Map()
        for (const days of weekly ? player.week_days : player.unlock_days) {
            for (const [day, count] of Object.entries(days)) {
                const time = Date.parse(day)
                if (Number.isFinite(time) && time <= today && (period === 'all' || time >= start)) {
                    if (period === 'all') {
                        start = Math.min(start, time)
                    }
                    counts.set(time, (counts.get(time) ?? 0) + count)
                }
            }
        }
        return [...counts].sort(([a], [b]) => a - b)
    })
    const gains = series.map((entries) => entries.reduce((sum, [, count]) => sum + count, 0))
    const totals = weekly ? gains : players.map((player) => player.achievement_count)
    const ceiling = Math.max(2, 2 * Math.ceil(Math.max(...totals) / 2))
    const width = weekly ? 7 * dayMs : Math.max(dayMs, end - start)
    const x = (time) => ((1000 * (time - start)) / width).toFixed(2)
    const y = (count) => (200 - (200 * count) / ceiling).toFixed(2)
    const paths = series.map((entries, index) => {
        // Earlier and undated battle unlocks belong to the opening balance.
        let total = totals[index] - gains[index]
        let path = `M0 ${y(total)}`
        for (const [time, count] of entries) {
            total += count
            if (weekly) {
                path += `H${x(time + dayMs / 2)}V${y(total)}`
            } else if (time === start) {
                path = `M0 ${y(total)}`
            } else {
                path += `H${x(time)}V${y(total)}`
            }
        }
        return path + (weekly ? `H${x(today + dayMs)}` : 'H1000')
    })
    const dateLabel = (time) =>
        new Date(time).toLocaleDateString('en-GB', { timeZone: 'UTC', dateStyle: 'medium' })
    const labels = weekly
        ? ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']
        : [dateLabel(start), dateLabel(end)]

    return {
        weekly,
        paths,
        totals,
        ceiling,
        labels,
        range: `Battle achievement count from ${dateLabel(start)} to ${dateLabel(end)}`,
    }
})
</script>
<template>
    <article class="stat-card history-card" ref="card" id="achievement-history">
        <div class="history-heading">
            <h3 class="panel-title">Battle achievement history</h3>
            <div class="history-period" role="group" aria-label="History period">
                <button
                    @click="selection = $event.target.value"
                    type="button"
                    value="week"
                    :aria-pressed="selection === 'week'"
                >
                    This week
                </button>
                <button
                    @click="selection = $event.target.value"
                    type="button"
                    value="year"
                    :aria-pressed="selection === 'year'"
                >
                    Past year
                </button>
                <button
                    @click="selection = $event.target.value"
                    type="button"
                    value="all"
                    :aria-pressed="selection === 'all'"
                >
                    All time
                </button>
            </div>
        </div>

        <div id="history-plot">
            <template v-if="!chart.weekly && chart.totals.every((n) => n === 0)"
                >No counted achievements available for this platform.</template
            >
            <template v-else>
                <div class="history-legend">
                    <span v-for="(player, i) in players" :key="player.key" class="history-player"
                        >{{ player.name }} · {{ numberFormatter.format(chart.totals[i]) }}</span
                    >
                </div>
                <div class="history-chart">
                    <div class="history-scale">
                        <span v-for="n in [chart.ceiling, chart.ceiling / 2, 0]" :key="n">{{
                            numberFormatter.format(n)
                        }}</span>
                    </div>
                    <svg
                        viewBox="0 0 1000 200"
                        preserveAspectRatio="none"
                        role="img"
                        :aria-label="chart.range"
                    >
                        <path class="history-grid" d="M0 0H1000 M0 100H1000 M0 200H1000" />
                        <g class="history-series">
                            <path
                                v-for="(path, i) in chart.paths"
                                :key="'area' + i"
                                :class="'area side-' + i"
                                :d="path + 'V200H0Z'"
                            />
                            <path
                                v-for="(path, i) in chart.paths"
                                :key="i"
                                :class="'line side-' + i"
                                :d="path"
                            />
                        </g>
                    </svg>
                    <div class="history-dates" :class="{ 'history-week': chart.weekly }">
                        <span v-for="label in chart.labels">{{ label }}</span>
                    </div>
                </div></template
            >
        </div>
    </article>
</template>
