<script setup>
import { t } from '../i18n'
import { computed, ref, watch } from 'vue'
import {
    dayFormatter,
    numberFormatter,
    battleLeftPercentage,
    yearlyResultText,
    historyMonthFormatter,
} from '../battle'
const props = defineProps(['players', 'month', 'history', 'progress'])
const expanded = ref(false)
watch(
    () => props.players,
    () => (expanded.value = false),
)
const yearFormatter = new Intl.DateTimeFormat('en', { year: 'numeric', timeZone: 'Europe/Amsterdam' })
function monthRow(start, scores) {
    return {
        year: Number(yearFormatter.format(start * 1000)),
        scores,
        label: historyMonthFormatter.format(start * 1000),
        percent: battleLeftPercentage(...scores),
    }
}
const rows = computed(() => [
    monthRow(
        props.month.starts_at,
        props.players.map((p) => p.monthly_achievement_count),
    ),
    ...props.history.map((row) =>
        monthRow(
            row.starts_at,
            props.players.map((p) => row.players[p.key] ?? 0),
        ),
    ),
])
const year = computed(() => rows.value[0].year)
const counts = computed(() => {
    const months = rows.value.filter((row) => row.year === year.value)
    return props.players.map((_, index) => months.reduce((sum, row) => sum + row.scores[index], 0))
})
const share = computed(() => 50 + (battleLeftPercentage(...counts.value) - 50) * props.progress)
</script>
<template>
    <section class="monthly-battle" id="monthly-battle" aria-labelledby="monthly-title">
        <div class="monthly-battle-heading">
            <div>
                <span class="monthly-kicker">{{ t('yearly') }}</span>
                <h2 id="monthly-title">{{ t('thisYear') }}</h2>
            </div>
            <span class="monthly-range" id="monthly-range"
                >{{ dayFormatter.format(Date.UTC(year, 0, 1)) }} –
                {{ dayFormatter.format(Date.UTC(year, 11, 31)) }}</span
            >
        </div>

        <div class="monthly-battle-row">
            <div class="monthly-score monthly-score-left">
                <span class="monthly-player" id="monthly-left-name">{{ players[0].name }}</span>
                <strong id="monthly-left-count">{{
                    numberFormatter.format(Math.round(progress * counts[0]))
                }}</strong>
            </div>

            <button
                type="button"
                class="monthly-track period-history-toggle"
                id="monthly-history-toggle"
                :aria-label="expanded ? t('hideMonths') : t('showMonths')"
                aria-controls="monthly-history"
                :aria-expanded="expanded"
                @click="expanded = !expanded"
            >
                <div
                    class="monthly-fill monthly-fill-left"
                    id="monthly-left-fill"
                    :style="{ width: share + '%' }"
                ></div>
                <div
                    class="monthly-fill monthly-fill-right"
                    id="monthly-right-fill"
                    :style="{ width: 100 - share + '%' }"
                ></div>
                <div class="monthly-clash">
                    <span>VS</span>
                </div>
            </button>

            <div class="monthly-score monthly-score-right">
                <span class="monthly-player" id="monthly-right-name">{{ players[1].name }}</span>
                <strong id="monthly-right-count">{{
                    numberFormatter.format(Math.round(progress * counts[1]))
                }}</strong>
            </div>
        </div>

        <p class="monthly-result" id="monthly-result">
            {{ progress === 1 ? yearlyResultText(...players, ...counts) : '' }}
        </p>
        <div class="period-history" id="monthly-history" :hidden="!expanded">
            <div class="period-history-heading">
                <strong>{{ t('monthlyScores') }}</strong><span
                    >{{ players[0].name }} / {{ players[1].name }}</span
                >
            </div>
            <div class="period-history-list">
                <div v-for="row in rows" :key="row.label" class="period-history-row">
                    <span class="period-history-date">{{ row.label }}</span>
                    <div class="period-history-scores">
                        <strong class="period-history-left">{{
                            numberFormatter.format(row.scores[0])
                        }}</strong>
                        <span class="period-history-meter" aria-hidden="true">
                            <span
                                class="period-history-meter-left"
                                :style="{ width: row.percent + '%' }"
                            ></span>
                            <span
                                class="period-history-meter-right"
                                :style="{ width: 100 - row.percent + '%' }"
                            ></span> </span
                        ><strong class="period-history-right">{{
                            numberFormatter.format(row.scores[1])
                        }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
