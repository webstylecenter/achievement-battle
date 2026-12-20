<script setup>
import { computed, ref } from 'vue'
import { t } from '../i18n'
import { dateFormatter } from '../battle'

const platform = defineModel()
const props = defineProps(['players', 'sync'])
const section = ref(null)
const labels = computed(() => ({ all: t('allPlatforms'), pc: 'Steam', playstation: 'PlayStation' }))
const missing = computed(() =>
    props.players.filter((p) => !p.platform_scores?.playstation?.imported).map((p) => p.name),
)
function select(key) {
    platform.value = key
    section.value.open = false
    section.value.querySelector('summary').focus()
}
</script>
<template>
    <details ref="section" name="preferences">
        <summary id="platform-toggle">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <rect x="2" y="4" width="20" height="13" rx="2" />
                <path d="M12 17v4m-5 0h10" />
            </svg>
            {{ t('choosePlatform') }}
            <span class="current">{{ labels[platform] }}</span>
        </summary>
        <div class="choices">
            <button
                v-for="(label, key) in labels"
                :key="key"
                type="button"
                :aria-pressed="platform === key"
                :data-platform="key"
                @click="select(key)"
            >
                <span class="platform-icons">
                    <img v-if="key !== 'playstation'" src="/assets/platforms/steam.svg" alt="" />
                    <img v-if="key !== 'pc'" src="/assets/platforms/playstation.svg" alt="" />
                </span>
                {{ label }}
            </button>
            <p v-if="sync.stale" class="platform-warning">
                {{ t('outdated') }}
                {{ sync.last_success_at ? dateFormatter.format(new Date(sync.last_success_at)) : t('unknown')
                }}{{ t('checkSync') }}
            </p>
            <p v-if="missing.length">{{ t('noImport') }} {{ missing.join(', ') }}.</p>
        </div>
    </details>
</template>
