<script setup>
import { t } from './i18n'
import LanguageSwitch from './components/LanguageSwitch.vue'
const { token, failed } = document.querySelector('#app').dataset
</script>
<template>
    <main class="login">
        <div class="versus-portraits" aria-hidden="true">
            <div
                v-for="side in ['left', 'right']"
                :key="side"
                class="portrait-panel"
                :class="'portrait-panel-' + side"
            >
                <img :src="'/assets/fighters/' + side + '.webp'" alt="" />
            </div>
        </div>
        <div class="hero-backdrop"></div>
        <div class="admin login-card">
            <LanguageSwitch />
            <form method="post">
                <h1>Achievement Battle</h1>
                <p v-if="failed === '1'" role="alert">{{ t('loginFailed') }}</p>
                <input type="hidden" name="_csrf_token" :value="token" />
                <label>{{ t('username') }}<input name="_username" autocomplete="username" required /></label>
                <label
                    >{{ t('password')
                    }}<input type="password" name="_password" autocomplete="current-password" required
                /></label>
                <button>{{ t('login') }}</button>
            </form>
        </div>
    </main>
</template>
