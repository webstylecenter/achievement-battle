<script setup>
import { t } from '../i18n'
import { computed, ref, watch } from 'vue'
import {
    dayFormatter,
    numberFormatter,
    battleLeftPercentage,
    periodResultText,
    historyMonthFormatter,
} from '../battle'
const props = defineProps(['players', 'window', 'history', 'progress'])
const expanded = ref(false)
watch(
    () => props.players,
    () => (expanded.value = false),
)
const yearFormatter = new Intl.DateTimeFormat('en', { year: 'numeric', timeZone: 'Europe/Amsterdam' })
function range(start, end) {
    return dayFormatter.format(start * 1000) + ' – ' + dayFormatter.format((end - 1) * 1000)
}
const rows = computed(() =>
    props.history.map((row) => {
        const scores = props.players.map((p) => row.players[p.key] ?? 0)
        const label =
            props.window.history === 'week'
                ? range(row.starts_at, row.ends_at)
                : (props.window.history === 'year' ? yearFormatter : historyMonthFormatter).format(
                      row.starts_at * 1000,
                  )
        return { label, scores, percent: battleLeftPercentage(...scores) }
    }),
)
const counts = computed(() => props.players.map((p) => p.period_achievement_count))
const share = computed(() => 50 + (battleLeftPercentage(...counts.value) - 50) * props.progress)
</script>
<template>
    <section class="monthly-battle" id="monthly-battle" aria-labelledby="monthly-title">
        <div class="monthly-battle-heading">
            <div>
                <span class="monthly-kicker">{{ t(window.period + 'ly') }}</span>
                <h2 id="monthly-title">{{ t('current_' + window.period) }}</h2>
            </div>
            <span class="monthly-range" id="monthly-range">{{
                range(window.starts_at, window.ends_at)
            }}</span>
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
                :aria-label="t(window.history + 'lyScores')"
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
            {{ progress === 1 ? periodResultText(window.period, ...players, ...counts) : '' }}
        </p>
        <div class="period-history" id="monthly-history" :hidden="!expanded">
            <div class="period-history-heading">
                <strong>{{ t(window.history + 'lyScores') }}</strong><span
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
