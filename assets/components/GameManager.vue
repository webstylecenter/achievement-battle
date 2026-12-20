<script setup>
import { t } from '../i18n'
import { onUnmounted, reactive, ref, watch } from 'vue'
import GameImage from './GameImage.vue'
const props = defineProps(['token'])
const filters = reactive({ name: '', missing: false, ignored: false })
const page = ref(1)
const games = ref([])
const status = ref('')
const loading = ref(false)
const hasNext = ref(false)
const unavailable = reactive(new Map())
let controller
onUnmounted(() => controller?.abort())

function thumbnail(game) {
    return 'https://cdn.akamai.steamstatic.com/steam/apps/' + game.id + '/header.jpg'
}
function missing(game) {
    return unavailable.get(game.id) ?? game.missing
}
async function check(game, signal) {
    if (game.checked || game.missing || unavailable.has(game.id)) return
    const image = new Image()
    image.src = thumbnail(game)
    try {
        await image.decode()
        unavailable.set(game.id, false)
    } catch {
        if (!signal.aborted && navigator.onLine) unavailable.set(game.id, true)
    }
}
async function fetchPage(number, signal) {
    const params = new URLSearchParams({ page: number })
    if (filters.name) params.set('name', filters.name)
    if (filters.ignored) params.set('ignored', 'true')
    const response = await fetch('/api/admin/games?' + params, { signal })
    if (!response.ok || response.redirected) throw Error()
    return response.json()
}
// Check only unverified Steam headers, in small batches. Keep temporary CDN errors out of the database.
async function findMissing(signal) {
    const matches = []
    const offset = (page.value - 1) * 25
    for (let number = 1; ; number++) {
        const batch = await fetchPage(number, signal)
        for (let start = 0; start < batch.length; start += 5) {
            signal.throwIfAborted()
            const group = batch.slice(start, start + 5)
            await Promise.all(group.map((game) => check(game, signal)))
            signal.throwIfAborted()
            matches.push(...group.filter(missing))
            games.value = matches.slice(offset, offset + 25)
            if (matches.length > offset + 25) return true
        }
        if (batch.length < 25) return false
    }
}
async function load() {
    controller?.abort()
    controller = new AbortController()
    const { signal } = controller
    loading.value = true
    status.value = ''
    games.value = []
    hasNext.value = false
    try {
        if (filters.missing) {
            const next = await findMissing(signal)
            if (!signal.aborted) hasNext.value = next
        } else {
            const batch = await fetchPage(page.value, signal)
            if (signal.aborted) return
            games.value = batch
            hasNext.value = batch.length === 25
        }
    } catch {
        if (!signal.aborted) status.value = 'loadError'
    } finally {
        if (!signal.aborted) loading.value = false
    }
}
watch(filters, () => (page.value = 1))
watch([filters, page], load, { immediate: true })
async function save(form) {
    status.value = 'saving'
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-CSRF-Token': props.token },
        })
        if (!response.ok || response.redirected) throw Error()
        form.reset()
        await load()
        status.value = 'gameSaved'
    } catch {
        status.value = 'gameFailed'
    }
}
</script>
<template>
    <h2>{{ t('games') }}</h2>
    <div class="fields">
        <label
            >{{ t('search') }}<input v-model.trim="filters.name" type="search" :placeholder="t('gameName')"
        /></label>
        <label><input v-model="filters.missing" type="checkbox" /> {{ t('missing') }}</label>
        <label><input v-model="filters.ignored" type="checkbox" /> {{ t('ignored') }}</label>
    </div>
    <p role="status">{{ t(loading && filters.missing ? 'checkingImages' : status) }}</p>
    <p v-if="!loading && !status && !games.length">{{ t('noGames') }}</p>
    <form
        class="game"
        v-for="game in games"
        :key="game.id"
        :action="'/api/admin/games/' + game.id"
        @submit.prevent="save($event.target)"
    >
        <GameImage
            :src="game.cover || thumbnail(game)"
            @error="!game.cover && unavailable.set(game.id, true)"
        />
        <div>
            <strong>{{ game.name }}</strong>
            <p>
                #{{ game.id }} ·
                {{
                    missing(game)
                        ? t('missing')
                        : game.checked || unavailable.has(game.id)
                          ? t('available')
                          : t('unchecked')
                }}
            </p>
            <label><input type="checkbox" name="ignored" :checked="game.ignored" /> {{ t('ignore') }}</label>
        </div>
        <div>
            <label
                >{{ t('cover') }}<input type="file" name="cover" accept="image/jpeg,image/png,image/webp"
            /></label>
            <label v-if="game.cover"><input type="checkbox" name="reset" /> {{ t('reset') }}</label>
        </div>
        <button>{{ t('save') }}</button>
    </form>
    <nav>
        <button :disabled="page === 1" @click="page--">{{ t('previous') }}</button>{{ page
        }}<button :disabled="!hasNext" @click="page++">{{ t('next') }}</button>
    </nav>
</template>
