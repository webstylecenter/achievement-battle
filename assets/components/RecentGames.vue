<script setup>
import { wholeNumber, dateFormatter } from '../battle'
import GameImage from './GameImage.vue'
import PlatformBadge from './PlatformBadge.vue'
defineProps(['players'])
</script>
<template>
    <section class="section">
        <div class="section-heading">
            <p class="eyebrow">Recently played</p>
            <h2>What they have been playing</h2>
        </div>
        <div class="recent-columns" id="recent-games">
            <article v-for="player in players" :key="player.key" class="player-recent">
                <h3 class="panel-title">{{ player.name }}</h3>
                <div class="game-cards">
                    <div v-for="game in player.recent_games" class="game-card">
                        <GameImage :src="game.image" :icon="game.icon" />
                        <div class="game-card-body">
                            <strong><PlatformBadge :platform="game.platform" /> {{ game.name }}</strong>
                            <span>{{
                                game.hours === null
                                    ? 'Last achievement: ' +
                                      dateFormatter.format(new Date(game.last_played * 1000))
                                    : wholeNumber.format(game.hours) + ' hours total'
                            }}</span>
                        </div>
                    </div>
                    <p v-if="!player.recent_games.length">No recent games available.</p>
                </div>
            </article>
        </div>
    </section>
</template>
