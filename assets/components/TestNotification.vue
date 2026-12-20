<script setup>
import { ref } from 'vue'
import { t } from '../i18n'
const props = defineProps(['token'])
const status = ref('testInfo')

async function send() {
    status.value = 'testing'
    try {
        const registration = await navigator.serviceWorker?.getRegistration()
        const subscription = await registration?.pushManager?.getSubscription()
        if (!subscription) {
            status.value = 'testSubscribe'
            return
        }
        const { endpoint, keys } = subscription.toJSON()
        const response = await fetch('/api/admin/subscriptions/test', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': props.token },
            body: JSON.stringify({ endpoint, keys }),
        })
        if (response.status === 404) status.value = 'testSubscribe'
        else if (response.status === 429) status.value = 'testLimit'
        else if (!response.ok || response.redirected) status.value = 'testFailed'
        else status.value = 'testAccepted'
    } catch {
        status.value = 'testFailed'
    }
}
</script>
<template>
    <h2>{{ t('alerts') }}</h2>
    <p role="status">{{ t(status) }}</p>
    <button :disabled="status === 'testing'" @click="send">{{ t('sendTest') }}</button>
</template>
