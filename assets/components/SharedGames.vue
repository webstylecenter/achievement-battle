<script setup>
import { dayFormatter, numberFormatter, wholeNumber } from '../battle'
import GameImage from './GameImage.vue'
defineProps(['players', 'games'])
</script>
<template>
    <section class="section" id="shared-games-section">
        <div class="section-heading">
            <p class="eyebrow">Recent shared games</p>
            <h2>Unfinished games both players have played</h2>
            <p>
                Sorted by the most recent activity. Games where either player already reached 100% are hidden.
            </p>
        </div>
        <div class="shared-games" id="shared-games">
            <div v-if="!games.length" class="config-note">
                No unfinished games that both players have played were found.
            </div>
            <article v-for="game in games" class="shared-row">
                <div class="shared-game-info">
                    <GameImage class="shared-game-cover" :src="game.image" :icon="game.icon" />
                    <div class="shared-game-copy">
                        <strong>{{ game.name }}</strong
                        ><span
                            >{{ numberFormatter.format(game.achievement_total) }} achievements ·
                            {{
                                game.last_played > 0
                                    ? 'Last activity ' +
                                      dayFormatter.format(new Date(game.last_played * 1000))
                                    : 'No recent activity date'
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
                        <strong>{{ player.name }}</strong
                        ><span>{{ game.players[player.key].unlocked }} / {{ game.achievement_total }}</span>
                    </div>
                    <div class="micro-progress">
                        <span
                            :style="{ width: Math.min(game.players[player.key].percentage, 100) + '%' }"
                        ></span>
                    </div>
                    <small
                        >{{ game.players[player.key].percentage }}% complete ·
                        {{ wholeNumber.format(game.players[player.key].hours) }}h played
                        {{ game.winner === player.key ? '· leading' : '' }}</small
                    >
                </div>
            </article>
        </div>
    </section>
</template>
