<script setup>
import { language, selectLanguage, t } from '../i18n'
import PushToggle from './PushToggle.vue'
import { ref, computed, watch, onMounted } from 'vue'
import { numberFormatter, dayFormatter, dateFormatter, reducedMotion } from '../battle'
import PlatformSwitch from './PlatformSwitch.vue'
import Fighter from './Fighter.vue'
import PeriodBattle from './PeriodBattle.vue'
import GameBattle from './GameBattle.vue'
const props = defineProps(['data', 'pushKey', 'players', 'error', 'history'])
const platform = defineModel()
const languages = ref(null)
function changeLanguage(code) {
    selectLanguage(code)
    languages.value.open = false
    languages.value.querySelector('summary').focus()
}
const progress = ref(0)
const impact = ref(false)
const confetti = ref(null)
const competitionNote = computed(() => {
    const competition = props.data?.competition
    if (!competition?.starts_at) return t('allUnlocked')
    const startDate = dayFormatter.format(new Date(competition.starts_at))
    const source = props.players.find((p) => p.key === competition.source_player)
    return source ? t('source', { date: startDate, name: source.name }) : t('start', { date: startDate })
})
const lead = computed(() => props.players[0].achievement_count - props.players[1].achievement_count)
const winner = computed(() => props.players[lead.value > 0 ? 0 : 1])
onMounted(() => {
    if (!reducedMotion) {
        setTimeout(() => (impact.value = true), 1050)
        setTimeout(() => (impact.value = false), 1550)
    }
})
watch(
    () => props.players,
    (players, old, cleanup) => {
        if (!players.length) return
        const animate = !old.length && !reducedMotion
        progress.value = 0
        let frame
        const timer = setTimeout(
            () => {
                const start = performance.now()
                function tick(now) {
                    progress.value = Math.min(1, Math.max(0, now - start) / (animate ? 2000 : 50)) ** 3
                    if (progress.value < 1) frame = requestAnimationFrame(tick)
                    else if (animate && lead.value && props.data?.sync?.initial_complete !== false)
                        launchConfetti(winner.value.key)
                }
                frame = requestAnimationFrame(tick)
            },
            animate ? 700 : 0,
        )
        cleanup(() => {
            clearTimeout(timer)
            cancelAnimationFrame(frame)
        })
    },
)
function launchConfetti(winnerKey) {
    const colors =
        winnerKey === props.players[0]?.key
            ? ['#4bbcff', '#93dcff', '#ffd166', '#ffffff']
            : ['#ff6b9a', '#ffb0ca', '#ffd166', '#ffffff']

    for (let index = 0; index < 110; index++) {
        const piece = document.createElement('span')
        piece.className = 'confetti-piece'
        piece.style.left = `${Math.random() * 100}%`
        piece.style.background = colors[index % colors.length]
        piece.style.setProperty('--delay', `${Math.random() * 0.8}s`)
        piece.style.setProperty('--duration', `${2.7 + Math.random() * 1.3}s`)
        piece.style.setProperty('--drift', `${-120 + Math.random() * 240}px`)
        piece.style.setProperty('--rotation', `${360 + Math.random() * 720}deg`)
        confetti.value?.appendChild(piece)
    }

    window.setTimeout(() => {
        confetti.value?.replaceChildren()
    }, 5200)
}
</script>
<template>
    <section :class="{ impact }" class="hero" id="battle-hero" aria-labelledby="battle-title">
        <div class="battle-controls">
            <button class="gear" popovertarget="preferences" :aria-label="t('settings')">
                <svg
                    width="24"
                    height="24"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path
                        d="M10 2h4l.6 2.5 2 .9 2.3-1.3 2.8 3-1.4 2.2.7 1.8 2 .5v3l-2.5.6-.9 1.8 1.1 2-2.8 2.5-2.2-1.2-1.4.5L14 23h-4l-.6-2.5-2-.9-2.3 1.3-2.8-3 1.4-2.2-.7-1.8-2-.5v-3l2.5-.6.9-1.8-1.1-2L6.1 3.5l2.2 1.2 1.4-.5Z"
                    />
                    <circle cx="12" cy="12" r="3.5" />
                </svg>
            </button>
            <div id="preferences" popover>
                <PlatformSwitch
                    v-model="platform"
                    :players="data?.players ?? []"
                    :sync="data?.playstation_sync ?? {}"
                />
                <details name="preferences" ref="languages">
                    <summary id="language-toggle">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" />
                            <ellipse cx="12" cy="12" rx="4" ry="10" />
                            <path d="M2 12h20" />
                        </svg>
                        {{ t('language') }} <span class="current">{{ language.toUpperCase() }}</span>
                    </summary>
                    <div class="choices">
                        <button
                            v-for="(label, code) in { en: 'English', de: 'Deutsch' }"
                            :key="code"
                            :lang="code"
                            :aria-pressed="language === code"
                            @click="changeLanguage(code)"
                        >
                            {{ label }}
                        </button>
                    </div>
                </details>
                <details name="preferences">
                    <summary id="notifications-toggle">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M5 10a7 7 0 0 1 14 0c0 5 2 5 2 7H3c0-2 2-2 2-7ZM10 21h4" />
                        </svg>
                        {{ t('alerts') }}
                    </summary>
                    <div class="push-settings">
                        <PushToggle v-if="data" :push-key="pushKey" />
                        <p v-else role="status">{{ t(error || 'checking') }}</p>
                    </div>
                </details>
            </div>
        </div>
        <div class="versus-portraits" aria-hidden="true">
            <div class="portrait-panel portrait-panel-left">
                <img
                    id="left-portrait"
                    :src="players[0]?.fighter_image || '/assets/fighters/left.webp'"
                    alt=""
                />
            </div>
            <div class="portrait-panel portrait-panel-right">
                <img
                    id="right-portrait"
                    :src="players[1]?.fighter_image || '/assets/fighters/right.webp'"
                    alt=""
                />
            </div>
            <div class="impact-burst"></div>
        </div>
        <div class="hero-backdrop"></div>
        <div class="hero-content">
            <p class="eyebrow">Achievement Battle</p>
            <h1 id="battle-title">
                {{ players.map((player) => player.short_name || player.name).join(' vs ') }}
            </h1>
            <p class="hero-intro">{{ t('intro') }}</p>
            <p class="competition-note" id="competition-note">{{ data ? competitionNote : '' }}</p>

            <div class="battle-grid" id="battle-grid" aria-live="polite">
                <div v-if="error" class="error-card">
                    <strong>{{ t('notReady') }}</strong>
                    <p>{{ t(error) }}</p>
                </div>
                <template v-else-if="!data">
                    <article class="fighter fighter-loading">
                        <div class="fighter-skeleton"></div>
                    </article>
                    <div class="versus">VS</div>
                    <article class="fighter fighter-loading">
                        <div class="fighter-skeleton"></div>
                    </article>
                </template>
                <template v-else v-for="(player, i) in players" :key="player.key">
                    <div v-if="i === 1" class="versus">VS</div>
                    <Fighter
                        :side="i === 0 ? 'left' : 'right'"
                        :player="player"
                        :progress="progress"
                        :platform="platform"
                        :since="!!data.competition?.starts_at"
                        :maximum="Math.max(1, ...players.map((p) => p.achievement_count))"
                    />
                </template>
            </div>
            <GameBattle
                v-if="data?.game_battle && platform !== 'playstation'"
                :game="data.game_battle"
                :players="players"
                :progress="progress"
            />
            <PeriodBattle
                v-if="data?.period_competition && data.sync?.initial_complete !== false"
                :players="players"
                :progress="progress"
                :history="history"
                :window="data.period_competition"
            />
            <div
                class="winner-banner"
                id="winner-banner"
                :hidden="progress < 1 || data?.sync?.initial_complete === false"
            >
                <template v-if="players.length">{{
                    lead
                        ? t(Math.abs(lead) === 1 ? 'leadOne' : 'lead', {
                              name: winner.name,
                              count: numberFormatter.format(Math.abs(lead)),
                          })
                        : t('tie', { count: numberFormatter.format(players[0].achievement_count) })
                }}</template>
            </div>
            <p class="snapshot-time" id="snapshot-time">
                <template v-if="data?.generated_at"
                    >{{ t('refreshed') }} {{ dateFormatter.format(new Date(data.generated_at)) }}</template
                >
            </p>
            <a class="scroll-cue" href="#comparison">{{ t('scroll') }} <span>↓</span></a>
        </div>
        <div class="confetti" id="confetti" ref="confetti" aria-hidden="true"></div>
    </section>
</template>
