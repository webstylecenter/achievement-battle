<script setup>
import { t } from './i18n'
import LanguageSwitch from './components/LanguageSwitch.vue'
const { token, failed } = document.querySelector('#app').dataset
</script>
<template>
    <main class="admin login">
        <LanguageSwitch />
        <form method="post">
            <h1>Achievement Battle</h1>
            <p v-if="failed === '1'" role="alert">{{ t('loginFailed') }}</p>
            <input type="hidden" name="_csrf_token" :value="token" />
            <label
                >{{ t('username') }}<input name="_username" value="admin" autocomplete="username" required
            /></label>
            <label
                >{{ t('password')
                }}<input type="password" name="_password" autocomplete="current-password" required
            /></label>
            <button>{{ t('login') }}</button>
        </form>
    </main>
</template>
