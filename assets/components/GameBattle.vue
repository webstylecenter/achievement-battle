<script setup>
import { t } from '../i18n'
import { numberFormatter } from '../battle'
import GameImage from './GameImage.vue'
defineProps(['game', 'players', 'progress'])
</script>
<template>
    <section class="monthly-battle game-battle" aria-labelledby="game-title">
        <GameImage :src="game.image" />
        <div>
            <span class="monthly-kicker">Steam · {{ t('mode_game') }}</span>
            <h2 id="game-title">{{ game.name }}</h2>
            <div v-for="player in players" :key="player.key" class="game-score">
                <strong>{{ player.name }}</strong>
                <span
                    >{{ numberFormatter.format(game.players[player.key]) }} /
                    {{ numberFormatter.format(game.total) }}</span
                >
                <progress
                    :aria-label="player.name"
                    :max="game.total"
                    :value="progress * game.players[player.key]"
                />
            </div>
        </div>
    </section>
</template>
<style scoped>
.game-battle {
    display: grid;
    grid-template-columns: minmax(100px, 30%) minmax(0, 1fr);
    gap: clamp(0.7rem, 3vw, 2rem);
    align-items: center;
    text-align: left;
    overflow-wrap: anywhere;
}
img {
    width: 100%;
    border-radius: 0.75rem;
}
h2 {
    font-size: clamp(1.05rem, 2vw, 1.5rem);
    margin: 0.25rem 0;
}
.game-score {
    color: var(--left);
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 0.35rem;
    margin-top: 0.75rem;
    font-variant-numeric: tabular-nums;
}
.game-score + .game-score {
    color: var(--right);
}
progress {
    grid-column: 1 / -1;
    width: 100%;
    height: 0.7rem;
    border-radius: 1rem;
    overflow: hidden;
    border: 0;
    background: #233247;
    color: inherit;
    appearance: none;
}
progress::-webkit-progress-bar {
    background: transparent;
}
progress::-webkit-progress-value {
    background: currentColor;
}
progress::-moz-progress-bar {
    background: currentColor;
}
@media (max-width: 550px) {
    .game-battle {
        grid-template-columns: 28% minmax(0, 1fr);
        align-items: start;
    }
    .game-battle > div {
        display: contents;
    }
    img {
        grid-row: span 2;
        align-self: center;
    }
    .game-score {
        grid-column: 1 / -1;
        margin: 0;
        font-size: 0.9rem;
    }
}
</style>
