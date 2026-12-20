<script setup>
import { t } from './i18n'
import { computed, ref, onMounted, onUnmounted } from 'vue'
import { displayPlayers, filteredMonthlyHistory } from './battle'
import Hero from './components/Hero.vue'
import BattleStatistics from './components/BattleStatistics.vue'
import RecentGames from './components/RecentGames.vue'
import Achievements from './components/Achievements.vue'
import SharedGames from './components/SharedGames.vue'
import AchievementScore from './components/AchievementScore.vue'
const platform = ref('all')
const data = ref(null)
const pushKey = ref(null)
const error = ref('')
const players = computed(() => displayPlayers(data.value?.players ?? [], platform.value))
const history = computed(() => (data.value ? filteredMonthlyHistory(data.value, platform.value) : []))
const messages = ref([])
let stream
let timer
let etag
let loading = false
async function refresh() {
    if (loading || document.hidden) return
    loading = true
    try {
        const response = await fetch('/api/battle', {
            cache: 'no-cache',
            headers: etag ? { 'If-None-Match': etag } : {},
        })
        if (response.status === 304 && data.value) return
        if (!response.ok) throw Error('noData')
        const version = response.headers.get('ETag')
        if (version && etag === version) return
        const { snapshot, hub, pushKey: key } = await response.json()
        if (snapshot.players?.length !== 2) throw Error('two')
        etag = version
        error.value = ''
        pushKey.value = key ?? null
        data.value = snapshot
        if (hub && !stream) {
            const url = new URL(hub, location.origin)
            url.searchParams.set('topic', 'urn:battle:achievements')
            stream = new EventSource(url)
            stream.onmessage = (event) => {
                const message = JSON.parse(event.data)
                messages.value.push(message)
                setTimeout(() => messages.value.shift(), 7000)
            }
        }
    } catch (e) {
        if (!data.value) error.value = e.message
    } finally {
        loading = false
    }
}
onMounted(() => {
    refresh()
    timer = setInterval(refresh, 60000)
    document.addEventListener('visibilitychange', refresh)
    window.addEventListener('pageshow', refresh)
})
onUnmounted(() => {
    clearInterval(timer)
    document.removeEventListener('visibilitychange', refresh)
    window.removeEventListener('pageshow', refresh)
    stream?.close()
})
</script>
<template>
    <main>
        <Hero
            :push-key="pushKey"
            v-model="platform"
            :data="data"
            :players="players"
            :error="error"
            :history="history"
        />
        <template v-if="data">
            <BattleStatistics :players="players" :platform="platform" :competition="data.competition ?? {}" />
            <RecentGames :players="players" />
            <Achievements :players="players" />
            <SharedGames
                v-if="platform !== 'playstation'"
                :games="data.shared_games ?? []"
                :players="players"
            />
            <Achievements
                v-if="players.some((p) => p.rare_count || p.rare_achievements.length)"
                :players="players"
                :rare="data.score_settings.rare_percent"
            />
            <AchievementScore :players="players" />
            <section class="section section-compact">
                <div class="config-note" id="excluded-games">
                    <template v-if="data.excluded_games?.length"
                        ><strong>{{ t('excluded') }}</strong>
                        {{ data.excluded_games.map((g) => g.name).join(', ') }}.</template
                    >
                    <template v-else
                        ><strong>{{ t('excludedGames') }}</strong> {{ t('none') }}</template
                    >
                </div>
            </section>
        </template>
    </main>
    <aside aria-live="polite" class="toasts">
        <article v-for="message in messages">{{ t('unlocked', message) }} · {{ message.game }}</article>
    </aside>
</template>
