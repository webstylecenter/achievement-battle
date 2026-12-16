<script setup>
import { t } from '../i18n'
import { dayFormatter, numberFormatter, wholeNumber } from '../battle'
import GameImage from './GameImage.vue'
defineProps(['players', 'games'])
</script>
<template>
    <section class="section" id="shared-games-section">
        <div class="section-heading">
            <p class="eyebrow">{{ t('shared') }}</p>
            <h2>{{ t('unfinished') }}</h2>
            <p>
                {{ t('sort') }}
            </p>
        </div>
        <div class="shared-games" id="shared-games">
            <div v-if="!games.length" class="config-note">
                {{ t('noShared') }}
            </div>
            <article v-for="game in games" class="shared-row">
                <div class="shared-game-info">
                    <GameImage class="shared-game-cover" :src="game.image" :icon="game.icon" />
                    <div class="shared-game-copy">
                        <strong>{{ game.name }}</strong><span
                            >{{ numberFormatter.format(game.achievement_total) }} {{ t('achievementUnit') }} ·
                            {{
                                game.last_played > 0
                                    ? t('lastActivity') +
                                      dayFormatter.format(new Date(game.last_played * 1000))
                                    : t('noActivity')
                            }}</span
                        >
                    </div>
                </div>
                <div
                    v-for="player in players"
                    :key="player.key"
                    class="shared-player"
                    :class="{ winner: game.winner === player.key }"
                >
                    <div class="shared-player-top">
                        <strong>{{ player.name }}</strong><span
                            >{{ game.players[player.key].unlocked }} / {{ game.achievement_total }}</span
                        >
                    </div>
                    <div class="micro-progress">
                        <span
                            :style="{ width: Math.min(game.players[player.key].percentage, 100) + '%' }"
                        ></span>
                    </div>
                    <small
                        >{{ game.players[player.key].percentage }}% {{ t('complete') }} ·
                        {{ wholeNumber.format(game.players[player.key].hours) }}{{ t('hoursPlayed') }}
                        {{ game.winner === player.key ? t('leading') : '' }}</small
                    >
                </div>
            </article>
        </div>
    </section>
</template>
