<script setup>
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
        if (e.name !== 'AbortError') status.value = 'Could not load games. Please sign in again.'
    }
}
watch(filters, () => (page.value = 1))
watch([filters, page], load, { immediate: true })
async function save(form) {
    status.value = 'Saving…'
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-CSRF-Token': props.token },
        })
        if (!response.ok || response.redirected) throw Error()
        form.reset()
        await load()
        status.value = 'Saved. Exclusions apply after the next full Steam sync.'
    } catch {
        status.value = 'Could not save this game. Check your session and file.'
    }
}
</script>
<template>
    <h2>Games</h2>
    <div class="fields">
        <label>Search<input v-model.trim="filters.name" type="search" placeholder="Game name" /></label>
        <label><input v-model="filters.missing" type="checkbox" /> Missing Steam thumbnail</label>
        <label><input v-model="filters.ignored" type="checkbox" /> Ignored only</label>
    </div>
    <p role="status">{{ status }}</p>
    <p v-if="!games.length">No games found.</p>
    <form
        class="game"
        v-for="game in games"
        :key="game.id"
        :action="'/admin/games/' + game.id"
        @submit.prevent="save($event.target)"
    >
        <GameImage
            :src="game.cover || 'https://cdn.akamai.steamstatic.com/steam/apps/' + game.id + '/header.jpg'"
        />
        <div>
            <strong>{{ game.name }}</strong>
            <p>
                #{{ game.id }} ·
                {{
                    game.missing === null
                        ? 'Unchecked'
                        : game.missing
                          ? 'Missing Steam thumbnail'
                          : 'Steam thumbnail available'
                }}
            </p>
            <label><input type="checkbox" name="ignored" :checked="game.ignored" /> Ignore game</label>
        </div>
        <div>
            <label
                >Override cover<input type="file" name="cover" accept="image/jpeg,image/png,image/webp"
            /></label>
            <label v-if="game.cover"><input type="checkbox" name="reset" /> Restore Steam image</label>
        </div>
        <button>Save</button>
    </form>
    <nav>
        <button :disabled="page === 1" @click="page--">Previous</button>{{ page
        }}<button :disabled="games.length < 25" @click="page++">Next</button>
    </nav>
</template>
