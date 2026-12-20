<script setup>
import { t } from './i18n'
import { computed, ref, onMounted, onUnmounted } from 'vue'
import { displayPlayers, filteredPeriodHistory } from './battle'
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
const history = computed(() => (data.value ? filteredPeriodHistory(data.value, platform.value) : []))
const messages = ref([])
let stream
let timer
let etag
let loading = false
let pending = false
let disposed = false
async function refresh() {
    if (disposed || document.hidden) return
    if (loading) {
        pending = true
        return
    }
    clearTimeout(timer)
    let delay = 60000
    loading = true
    try {
        const response = await fetch('/api/battle', {
            cache: 'no-store',
            signal: AbortSignal.timeout(15000),
            headers: etag ? { 'If-None-Match': etag } : {},
        })
        if (response.headers.get('X-Battle-Sync') === 'running') delay = 2000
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
                refresh()
                const message = JSON.parse(event.data)
                messages.value.push(message)
                setTimeout(() => messages.value.shift(), 7000)
            }
        }
    } catch (e) {
        delay = 5000
        if (!data.value) error.value = e.message === 'two' ? 'two' : 'noData'
    } finally {
        loading = false
        if (pending) {
            pending = false
            refresh()
        } else if (!disposed && !document.hidden) {
            timer = setTimeout(refresh, delay)
        }
    }
}
function onPush(event) {
    if (event.data?.type === 'battle-updated') refresh()
}
function onPageShow(event) {
    if (event.persisted) refresh()
}
onMounted(() => {
    navigator.serviceWorker?.addEventListener('message', onPush)
    document.addEventListener('visibilitychange', refresh)
    window.addEventListener('pageshow', onPageShow)
    window.addEventListener('focus', refresh)
    window.addEventListener('online', refresh)
    refresh()
})
onUnmounted(() => {
    disposed = true
    clearTimeout(timer)
    navigator.serviceWorker?.removeEventListener('message', onPush)
    document.removeEventListener('visibilitychange', refresh)
    window.removeEventListener('pageshow', onPageShow)
    window.removeEventListener('focus', refresh)
    window.removeEventListener('online', refresh)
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
