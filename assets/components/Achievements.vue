<script setup>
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
            <p class="eyebrow">{{ rarity ? 'Bragging rights' : 'Recently unlocked' }}</p>
            <h2>{{ rarity ? 'Rarest unlocked achievements' : 'Latest achievements' }}</h2>
        </div>
        <div class="rarity-columns" :id="rarity ? 'rare-achievements' : 'latest-achievements'">
            <article v-for="player in players" :key="player.key" class="rare-column">
                <h3 class="panel-title" :class="{ 'rare-heading': rarity }">
                    {{ player.name }}
                    <span v-if="rarity" :title="'Unlocked by ' + rare + '% of players or fewer'"
                        >{{ numberFormatter.format(player.rare_count) }} rare</span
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
                            <div class="rarity-percent">{{ Number(a.percentage).toFixed(1) }}%</div>
                        </template>
                        <template v-else>
                            <div>
                                <strong>{{ a.name }}</strong
                                ><span
                                    >{{ a.game_name || 'Unknown game' }} |
                                    {{ a.description || 'No description available.' }}</span
                                >
                                <span>{{ unlockDayFormatter.format(new Date(a.unlock_time * 1000)) }}</span>
                            </div>
                            <PlatformBadge :platform="a.platform" />
                        </template>
                    </div>
                    <p v-if="!player[field].length">
                        {{
                            rarity
                                ? 'No rarity data available for this player.'
                                : 'No dated achievements available for this player.'
                        }}
                    </p>
                </div>
            </article>
        </div>
    </section>
</template>
