<script setup>
import { language, selectLanguage, t } from '../i18n'
</script>
<template>
    <select
        class="language-switch"
        :aria-label="t('language')"
        :value="language"
        @change="selectLanguage($event.target.value)"
    >
        <option value="en" lang="en">EN</option>
        <option value="de" lang="de">DE</option>
    </select>
</template>
