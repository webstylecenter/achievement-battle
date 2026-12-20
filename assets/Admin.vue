<script setup>
import { t } from './i18n'
import LanguageSwitch from './components/LanguageSwitch.vue'
import { onMounted, onUnmounted, ref } from 'vue'
import TestNotification from './components/TestNotification.vue'
import ShowdownSettings from './components/ShowdownSettings.vue'
import GameManager from './components/GameManager.vue'
const config = ref(null)
const status = ref('')
async function refresh() {
    const response = await fetch('/api/admin/settings')
    config.value = await response.json()
}
function currentSection() {
    return ['#showdown', '#images', '#games', '#alerts'].includes(location.hash)
        ? location.hash.slice(1)
        : 'steam'
}
const section = ref(currentSection())
function navigate() {
    section.value = currentSection()
    status.value = ''
}
onMounted(refresh)
onMounted(() => window.addEventListener('hashchange', navigate))
onUnmounted(() => window.removeEventListener('hashchange', navigate))
async function save(form) {
    status.value = 'saving'
    try {
        const result = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-CSRF-Token': config.value.token },
        })
        if (section.value === 'showdown' && result.status === 400) {
            status.value = 'invalidGame'
            return
        }
        if (!result.ok || result.redirected) throw Error()
        if (section.value !== 'showdown') form.reset()
        await refresh()
        status.value = section.value === 'showdown' ? 'showdownSaved' : 'saved'
    } catch {
        status.value = 'failed'
    }
}
</script>
<template>
    <main class="admin" v-if="config">
        <header>
            <h1>{{ t('settings') }}</h1>
            <LanguageSwitch />
            <form action="/admin/logout" method="post">
                <input type="hidden" name="_csrf_token" :value="config.logout" /><button>
                    {{ t('logout') }}
                </button>
            </form>
        </header>
        <div class="admin-layout">
            <nav class="sections" :aria-label="t('settings')">
                <a
                    v-for="key in ['steam', 'showdown', 'images', 'games', 'alerts']"
                    :key="key"
                    :href="'#' + key"
                    :aria-current="section === key ? 'page' : undefined"
                    >{{ key === 'steam' ? 'Steam' : t(key) }}</a
                >
            </nav>
            <section>
                <GameManager v-if="section === 'games'" :token="config.token" />
                <TestNotification v-else-if="section === 'alerts'" :token="config.token" />
                <template v-else>
                    <p role="status">{{ t(status) }}</p>
                    <form action="/api/admin/settings" method="post" @submit.prevent="save($event.target)">
                        <div v-if="section === 'steam'">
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
                                    >{{ t('language')
                                    }}<input name="STEAM_LANGUAGE" :value="config.language" required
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
                        </div>
                        <div v-else>
                            <input type="hidden" name="STEAM_LANGUAGE" :value="config.language" />
                            <input
                                v-for="field in config.fields"
                                :key="field.key"
                                type="hidden"
                                :name="field.key"
                                :value="field.value"
                            />
                            <ShowdownSettings
                                v-if="section === 'showdown'"
                                :saving="status === 'saving'"
                                :settings="config.showdown"
                            />
                            <template v-else>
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
                                            ><input type="checkbox" :name="'reset_portrait_' + key" />
                                            {{ t('restore') }}</label
                                        >
                                    </div>
                                </div>
                            </template>
                        </div>
                        <button v-if="section !== 'showdown'" :disabled="status === 'saving'">
                            {{ t('saveSettings') }}
                        </button>
                    </form>
                </template>
            </section>
        </div>
    </main>
</template>
