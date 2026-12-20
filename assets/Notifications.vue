<script setup>
import { t } from './i18n'
import LanguageSwitch from './components/LanguageSwitch.vue'
import PushToggle from './components/PushToggle.vue'
</script>
<template>
    <main class="admin">
        <LanguageSwitch /> <a href="/">{{ t('dashboard') }}</a>
        <h1>{{ t('alertTitle') }}</h1>
        <PushToggle />
    </main>
</template>
