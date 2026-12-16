<script setup>
import { t } from './i18n'
import LanguageSwitch from './components/LanguageSwitch.vue'
import { onMounted, ref } from 'vue'
import GameManager from './components/GameManager.vue'
const config = ref(null)
const status = ref('')
async function refresh() {
    const response = await fetch('/api/admin/settings')
    config.value = await response.json()
}
onMounted(refresh)
async function save(form) {
    status.value = 'saving'
    try {
        const result = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-CSRF-Token': config.value.token },
        })
        if (!result.ok || result.redirected) throw Error()
        form.reset()
        await refresh()
        status.value = 'saved'
    } catch {
        status.value = 'failed'
    }
}
</script>
<template>
    <main class="admin" v-if="config">
        <nav>
            <LanguageSwitch /> <a href="/">{{ t('dashboard') }}</a><a href="/notifications">{{
                t('alerts')
            }}</a>
            <form action="/admin/logout" method="post">
                <input type="hidden" name="_csrf_token" :value="config.logout" /><button>
                    {{ t('logout') }}
                </button>
            </form>
        </nav>
        <h1>{{ t('settings') }}</h1>
        <p role="status">{{ t(status) }}</p>
        <form action="/api/admin/settings" method="post" @submit.prevent="save($event.target)">
            <h2>Steam</h2>
            <div class="fields">
                <label
                    >{{ t('apiKey')
                    }}<input
                        name="STEAM_API_KEY"
                        autocomplete="off"
                        type="password"
                        pattern="[0-9a-fA-F]{32}"
                        :placeholder="config.hasKey ? t('keep') : t('enter')"
                /></label>
                <label
                    >{{ t('language') }}<input name="STEAM_LANGUAGE" :value="config.language" required
                /></label>
            </div>
            <template v-for="score in [false, true]">
                <h2 v-if="score">{{ t('score') }}</h2>
                <div class="fields">
                    <label
                        v-for="{ key, value, limits, decimal } in config.fields.filter(
                            (f) => f.decimal === score,
                        )"
                        :key="key"
                    >
                        {{ t(key) }}
                        <input
                            type="number"
                            :name="key"
                            :value="value"
                            :min="limits.min"
                            :max="limits.max"
                            :step="decimal ? 'any' : 1"
                            required
                        />
                    </label></div
            ></template>
            <h2>{{ t('images') }}</h2>
            <p>{{ t('imageInfo') }}</p>
            <div class="fields">
                <div v-for="{ url, key, name } in config.portraits" :key="key">
                    <img :src="url" alt="" />
                    <label
                        >{{ name
                        }}<input
                            type="file"
                            :name="'portrait_' + key"
                            accept="image/png,image/webp,image/jpeg"
                    /></label>
                    <label
                        ><input type="checkbox" :name="'reset_portrait_' + key" /> {{ t('restore') }}</label
                    >
                </div>
            </div>
            <button>{{ t('saveSettings') }}</button>
        </form>
        <GameManager :token="config.token" />
    </main>
</template>
