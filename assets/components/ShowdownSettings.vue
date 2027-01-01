<script setup>
import { computed, ref, watch } from 'vue'
import { t } from '../i18n'
import GameImage from './GameImage.vue'

const props = defineProps(['saving', 'settings'])
const mode = ref(props.settings.mode)
const includesGame = computed(() => mode.value === 'game' || mode.value === 'year_game')
const game = ref(props.settings.game)
const term = ref('')
const choices = ref([])
const status = ref('')
const remote = ref(false)
watch(
    () => props.settings,
    (settings) => {
        mode.value = settings.mode
        game.value = settings.game
    },
)

watch([term, remote, mode], ([query, steam], _, cleanup) => {
    choices.value = []
    status.value = ''
    if (!includesGame.value || !query.trim()) return

    const controller = new AbortController()
    const timer = setTimeout(async () => {
        status.value = 'looking'
        try {
            const name = encodeURIComponent(query.trim())
            const local = '/api/admin/games?ignored=false&name=' + name
            const store = '/api/admin/steam-search?term=' + name
            async function load(url) {
                const response = await fetch(url, { signal: controller.signal })
                if (!response.ok || response.redirected) throw Error()
                return response.json()
            }
            const matches = steam ? [] : await load(local)
            const results = matches.length ? matches : await load(store)
            if (controller.signal.aborted) return
            choices.value = results
            status.value = results.length ? (matches.length ? 'games' : 'steamStore') : 'noGames'
        } catch {
            if (!controller.signal.aborted) status.value = 'lookupFailed'
        }
    }, 400)
    cleanup(() => {
        clearTimeout(timer)
        controller.abort()
    })
})
function select(choice) {
    game.value = choice
    term.value = ''
    remote.value = false
}
</script>
<template>
    <h2>{{ t('showdown') }}</h2>
    <label
        >{{ t('displayMode') }}
        <select name="mode" v-model="mode">
            <option v-for="key in ['hidden', 'period', 'game', 'year_game']" :key="key" :value="key">
                {{ t('mode_' + key) }}
            </option>
        </select>
    </label>
    <template v-if="mode === 'period'">
        <div class="fields">
            <label v-for="key in ['period', 'history']" :key="key"
                >{{ t('field_' + key) }}
                <select :name="key" :value="settings[key]">
                    <option v-for="unit in ['week', 'month', 'year']" :key="unit" :value="unit">
                        {{ t('unit_' + unit) }}
                    </option>
                </select>
            </label>
        </div>
        <p>{{ t('resetInfo') }}</p>
    </template>
    <template v-if="includesGame">
        <div v-if="game" class="game">
            <GameImage
                :src="
                    game.cover || 'https://cdn.akamai.steamstatic.com/steam/apps/' + game.id + '/header.jpg'
                "
            />
            <strong>{{ game.name }} · #{{ game.id }}</strong>
            <input type="hidden" name="gameId" :value="game.id" />
        </div>
        <p>{{ t('searchInfo') }}</p>
        <label
            >{{ t('gameName') }}
            <input type="search" v-model="term" maxlength="100" @keydown.enter.prevent />
        </label>
        <label v-if="term.trim()"><input type="checkbox" v-model="remote" /> {{ t('steamOnly') }}</label>
        <p aria-live="polite">{{ t(status) }}</p>
        <div v-for="choice in choices" :key="choice.id" class="game">
            <div>{{ choice.name }} · #{{ choice.id }}</div>
            <button type="button" @click="select(choice)">{{ t('choose') }}</button>
        </div>
    </template>
    <button :disabled="saving || (includesGame && (!game || !!term.trim()))">
        {{ t('saveSettings') }}
    </button>
</template>
