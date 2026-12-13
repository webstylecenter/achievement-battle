<script setup>
import { onMounted, ref } from 'vue'
import GameManager from './components/GameManager.vue'
const config = ref(null)
const status = ref('')
async function refresh() {
    const response = await fetch('/admin/settings')
    config.value = await response.json()
}
onMounted(refresh)
async function save(form) {
    status.value = 'Saving…'
    try {
        const result = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-CSRF-Token': config.value.token },
        })
        if (!result.ok || result.redirected) throw Error()
        form.reset()
        await refresh()
        status.value = 'Saved. Run the Steam sync to refresh all statistics.'
    } catch {
        status.value = 'Save failed. Check your session, values and image size.'
    }
}
</script>
<template>
    <main class="admin" v-if="config">
        <nav>
            <a href="/">Dashboard</a><a href="/notifications">Notifications</a>
            <form action="/admin/logout" method="post">
                <input type="hidden" name="_csrf_token" :value="config.logout" /><button>Sign out</button>
            </form>
        </nav>
        <h1>Battle settings</h1>
        <p role="status">{{ status }}</p>
        <form action="/admin/settings" method="post" @submit.prevent="save($event.target)">
            <h2>Steam</h2>
            <div class="fields">
                <label
                    >API key<input
                        name="STEAM_API_KEY"
                        autocomplete="off"
                        type="password"
                        pattern="[0-9a-fA-F]{32}"
                        :placeholder="config.hasKey ? 'Saved · leave blank to keep' : 'Enter Steam key'"
                /></label>
                <label
                    >Language<input name="STEAM_LANGUAGE" :value="config.values.STEAM_LANGUAGE" required
                /></label>
            </div>
            <template v-for="score in [false, true]">
                <h2 v-if="score">Achievement score</h2>
                <div class="fields">
                    <label
                        v-for="key in Object.keys(config.ranges).filter(
                            (k) => k.startsWith('SCORE_') === score,
                        )"
                        :key="key"
                    >
                        {{
                            key
                                .replace(/^(STEAM|SCORE)_/, '')
                                .replaceAll('_', ' ')
                                .toLowerCase()
                        }}
                        <input
                            type="number"
                            :name="key"
                            :value="config.values[key]"
                            :min="config.ranges[key][0]"
                            :max="config.ranges[key][1]"
                            :step="score ? 'any' : 1"
                            required
                        />
                    </label></div
            ></template>
            <h2>Background images</h2>
            <p>JPEG, PNG or WebP · max. 5 MiB and 12 MP</p>
            <div class="fields">
                <div v-for="(url, key) in config.portraits" :key="key">
                    <img :src="url" alt="" />
                    <label
                        >{{ key
                        }}<input
                            type="file"
                            :name="'portrait_' + key"
                            accept="image/png,image/webp,image/jpeg"
                    /></label>
                    <label><input type="checkbox" :name="'reset_portrait_' + key" /> Restore default</label>
                </div>
            </div>
            <button>Save settings</button>
        </form>
        <GameManager :token="config.token" />
    </main>
</template>
