<script setup>
import { t } from '../i18n'
import { nextTick, onMounted, onUnmounted, ref, computed } from 'vue'
import { dateFormatter } from '../battle'
const platform = defineModel()
const props = defineProps(['players', 'sync'])
const missing = computed(() =>
    props.players.filter((p) => !p.platform_scores?.playstation?.imported).map((p) => p.name),
)
const labels = computed(() => ({ all: t('allPlatforms'), pc: 'Steam', playstation: 'PlayStation' }))
const open = ref(false)
const toggle = ref(null)
const menu = ref(null)
const root = ref(null)
async function toggleMenu() {
    open.value = !open.value
    if (open.value) {
        await nextTick()
        menu.value.querySelector('[aria-checked=true]')?.focus()
    }
}
function close(event) {
    if (!root.value.contains(event.target)) open.value = false
}
onMounted(() => document.addEventListener('click', close))
onUnmounted(() => document.removeEventListener('click', close))
function select(key) {
    platform.value = key
    open.value = false
    toggle.value.focus()
}
function navigate(event) {
    const options = [...menu.value.querySelectorAll('button')]
    const index = options.indexOf(document.activeElement)
    if (event.key === 'Escape') {
        event.preventDefault()
        select(platform.value)
    } else if (['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
        event.preventDefault()
        options[
            event.key === 'Home'
                ? 0
                : event.key === 'End'
                  ? 2
                  : (index + (event.key === 'ArrowDown' ? 1 : 2)) % 3
        ].focus()
    }
}
</script>
<template>
    <div ref="root" class="platform-switch" id="platform-switch">
        <button
            ref="toggle"
            class="platform-switch-toggle"
            id="platform-toggle"
            type="button"
            :aria-label="t('selectPlatform') + labels[platform]"
            aria-haspopup="menu"
            :aria-expanded="open"
            aria-controls="platform-menu"
            @click="toggleMenu"
        >
            <span class="platform-switch-icons" id="platform-switch-icons" aria-hidden="true"
                ><img v-if="platform !== 'playstation'" src="/assets/platforms/steam.svg" alt="" /><img
                    v-if="platform !== 'pc'"
                    src="/assets/platforms/playstation.svg"
                    alt=""
            /></span>
            <svg
                class="platform-chevron"
                width="18"
                height="18"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.5"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="m6 9 6 6 6-6" />
            </svg>
        </button>

        <div
            ref="menu"
            class="platform-menu"
            id="platform-menu"
            role="menu"
            :aria-label="t('choosePlatform')"
            :hidden="!open"
            @keydown="navigate"
        >
            <button
                v-for="(label, key) in labels"
                :key="key"
                class="platform-option"
                type="button"
                role="menuitemradio"
                :aria-checked="platform === key"
                :data-platform="key"
                @click="select(key)"
            >
                <span class="platform-option-icons" aria-hidden="true"
                    ><img v-if="key !== 'playstation'" src="/assets/platforms/steam.svg" alt="" /><img
                        v-if="key !== 'pc'"
                        src="/assets/platforms/playstation.svg"
                        alt=""
                /></span>
                <span>{{ label }}</span>
                <span
                    v-if="key === 'playstation' && sync.stale"
                    class="platform-warning"
                    id="playstation-warning"
                >
                    <svg
                        viewBox="0 0 24 24"
                        width="18"
                        height="18"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2.2"
                        stroke-linejoin="round"
                        stroke-linecap="round"
                        aria-hidden="true"
                    >
                        <path d="m12 3 10 18H2L12 3Z" />
                        <path d="M12 9v5" />
                        <path d="M12 18h.01" />
                    </svg>

                    <span class="platform-warning-tooltip" role="tooltip" id="playstation-warning-tooltip"
                        >{{ t('outdated') }}
                        {{
                            sync.last_success_at
                                ? dateFormatter.format(new Date(sync.last_success_at))
                                : t('unknown')
                        }}{{ t('checkSync') }}</span
                    >
                </span>
            </button>
            <p v-if="missing.length" class="platform-menu-note" id="platform-menu-note">
                {{ t('noImport') }} {{ missing.join(', ') }}.
            </p>
        </div>
    </div>
</template>
