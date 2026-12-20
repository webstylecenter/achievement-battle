<script setup>
import { t } from '../i18n'
import { numberFormatter, wholeNumber } from '../battle'
defineProps(['side', 'player', 'progress', 'platform', 'since', 'maximum'])
</script>
<template>
    <article class="fighter" :data-player="side">
        <div class="fighter-top">
            <img class="avatar" :src="player.avatar" :alt="player.name" />
            <div>
                <h2 class="fighter-name">{{ player.name }}</h2>
                <p class="steam-name">Steam: {{ player.steam_name }}</p>
            </div>
        </div>
        <div class="counter-wrap">
            <span class="counter">{{
                numberFormatter.format(Math.round(player.achievement_count * progress))
            }}</span>
            <div class="counter-label">
                {{ since ? t('sinceBattle') : t('counted') }}
            </div>
        </div>
        <div class="progress-track" aria-hidden="true">
            <div
                class="progress-fill"
                :style="{ width: (player.achievement_count / maximum) * progress * 100 + '%' }"
            ></div>
        </div>
        <div class="mini-stats">
            <div class="mini-stat">
                <strong>{{ numberFormatter.format(player.completed_games) }}</strong>
                <span>{{ since ? t('perfectStart') : t('perfectGames') }}</span>
            </div>
            <div class="mini-stat">
                <strong>{{
                    platform === 'playstation' ? '—' : wholeNumber.format(player.hours_played) + 'h'
                }}</strong>
                <span>{{ platform === 'playstation' ? t('notImported') : t('steamTime') }}</span>
            </div>
        </div>
    </article>
</template>
