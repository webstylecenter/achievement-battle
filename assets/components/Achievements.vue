<script setup>
import { t, locale } from '../i18n'
import { numberFormatter, unlockDayFormatter } from '../battle'
import GameImage from './GameImage.vue'
import PlatformBadge from './PlatformBadge.vue'
const props = defineProps(['players', 'rare'])
const rarity = props.rare !== undefined
const field = rarity ? 'rare_achievements' : 'recent_achievements'
</script>
<template>
    <section class="section" :id="rarity ? 'rarity-section' : undefined">
        <div class="section-heading">
            <p class="eyebrow">{{ rarity ? t('brag') : t('recent') }}</p>
            <h2>{{ rarity ? t('rarest') : t('latest') }}</h2>
        </div>
        <div class="rarity-columns" :id="rarity ? 'rare-achievements' : 'latest-achievements'">
            <article v-for="player in players" :key="player.key" class="rare-column">
                <h3 class="panel-title" :class="{ 'rare-heading': rarity }">
                    {{ player.name }}
                    <span v-if="rarity" :title="t('rarity', { count: rare })"
                        >{{ numberFormatter.format(player.rare_count) }} {{ t('rare') }}</span
                    >
                </h3>
                <div class="rare-list">
                    <div
                        v-for="a in player[field]"
                        class="rare-item"
                        :class="{ 'latest-achievement': !rarity }"
                    >
                        <GameImage :src="a.game_image" />
                        <template v-if="rarity">
                            <div>
                                <strong><PlatformBadge :platform="a.platform" /> {{ a.name }}</strong
                                ><span>{{ a.game_name }}</span>
                            </div>
                            <div class="rarity-percent">
                                {{
                                    Number(a.percentage).toLocaleString(locale, {
                                        minimumFractionDigits: 1,
                                        maximumFractionDigits: 1,
                                    })
                                }}%
                            </div>
                        </template>
                        <template v-else>
                            <div>
                                <strong>{{ a.name }}</strong><span
                                    >{{ a.game_name || t('unknownGame') }} |
                                    {{ a.description || t('noDescription') }}</span
                                >
                                <span>{{ unlockDayFormatter.format(new Date(a.unlock_time * 1000)) }}</span>
                            </div>
                            <PlatformBadge :platform="a.platform" />
                        </template>
                    </div>
                    <p v-if="!player[field].length">
                        {{ rarity ? t('noRarity') : t('noDated') }}
                    </p>
                </div>
            </article>
        </div>
    </section>
</template>
