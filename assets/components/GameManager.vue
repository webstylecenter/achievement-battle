<script setup>
import { t } from '../i18n'
import { reactive, ref, watch } from 'vue'
import GameImage from './GameImage.vue'
const props = defineProps(['token'])
const filters = reactive({ name: '', missing: false, ignored: false })
const page = ref(1)
const games = ref([])
const status = ref('')
let controller
async function load() {
    controller?.abort()
    controller = new AbortController()
    const params = new URLSearchParams({ page: page.value })
    for (const [key, value] of Object.entries(filters)) if (value) params.set(key, value)
    try {
        const response = await fetch('/api/admin/games?' + params, { signal: controller.signal })
        if (!response.ok || response.redirected) throw Error()
        games.value = await response.json()
    } catch (e) {
        if (e.name !== 'AbortError') status.value = 'loadError'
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
    <p role="status">{{ t(status) }}</p>
    <p v-if="!games.length">{{ t('noGames') }}</p>
    <form
        class="game"
        v-for="game in games"
        :key="game.id"
        :action="'/api/admin/games/' + game.id"
        @submit.prevent="save($event.target)"
    >
        <GameImage
            :src="game.cover || 'https://cdn.akamai.steamstatic.com/steam/apps/' + game.id + '/header.jpg'"
        />
        <div>
            <strong>{{ game.name }}</strong>
            <p>
                #{{ game.id }} ·
                {{ game.missing === null ? t('unchecked') : game.missing ? t('missing') : t('available') }}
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
        }}<button :disabled="games.length < 25" @click="page++">{{ t('next') }}</button>
    </nav>
</template>
