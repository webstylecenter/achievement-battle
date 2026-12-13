<script setup>
import { t } from '../i18n'
import { computed } from 'vue'
import { battleLeftPercentage, numberFormatter } from '../battle'
const props = defineProps(['players'])
const share = computed(() => battleLeftPercentage(...props.players.map((p) => p.battle_points)))
</script>
<template>
    <section class="section score-section" id="achievement-score" aria-labelledby="score-title">
        <div class="monthly-battle">
            <div class="monthly-battle-heading">
                <h2 id="score-title">{{ t('score') }}</h2>
            </div>
            <div class="monthly-battle-row" id="points-row">
                <template v-for="(player, i) in players" :key="player.key">
                    <div v-if="i === 1" class="monthly-track" aria-hidden="true">
                        <div class="monthly-fill monthly-fill-left" :style="{ width: share + '%' }"></div>
                        <div
                            class="monthly-fill monthly-fill-right"
                            :style="{ width: 100 - share + '%' }"
                        ></div>
                        <div class="monthly-clash" :style="{ left: share + '%' }"><span>VS</span></div>
                    </div>
                    <div class="monthly-score" :class="i ? 'monthly-score-right' : 'monthly-score-left'">
                        <span class="monthly-player">{{ player.name }}</span><strong>{{
                            numberFormatter.format(player.battle_points)
                        }}</strong>
                    </div></template
                >
            </div>
            <p class="monthly-result" id="score-explanation"></p>
        </div>
    </section>
</template>
