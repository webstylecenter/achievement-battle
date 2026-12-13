<script setup>
import { t, language } from './i18n'
import LanguageSwitch from './components/LanguageSwitch.vue'
import { onMounted, ref } from 'vue'
const status = ref('checking')
const enabled = ref(false)
const ready = ref(false)
let key, manager
onMounted(async () => {
    try {
        if (!('serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window))
            throw Error('support')
        key = (await (await fetch('/api/battle')).json()).pushKey
        if (!key) throw Error('noPush')
        await navigator.serviceWorker.register('/sw.js')
        const registration = await navigator.serviceWorker.ready
        registration.active.postMessage({ language: language.value })
        manager = registration.pushManager
        enabled.value = !!(await manager.getSubscription())
        status.value = 'receive'
        ready.value = true
    } catch (e) {
        status.value = e.message
    }
})
async function toggle() {
    ready.value = false
    try {
        if (!enabled.value && (await Notification.requestPermission()) !== 'granted') throw Error('allow')
        const subscription = enabled.value
            ? await manager.getSubscription()
            : await manager.subscribe({ userVisibleOnly: true, applicationServerKey: key })
        try {
            const { endpoint, keys } = subscription.toJSON()
            const response = await fetch('/api/subscriptions', {
                method: enabled.value ? 'DELETE' : 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ endpoint, keys }),
            })
            if (!response.ok) throw Error('updateFailed')
        } catch (e) {
            if (!enabled.value) await subscription.unsubscribe()
            throw e
        }
        if (enabled.value) await subscription.unsubscribe()
        enabled.value = !enabled.value
        status.value = enabled.value ? 'enabled' : 'disabled'
    } catch (e) {
        status.value = e.message
    } finally {
        ready.value = true
    }
}
</script>
<template>
    <main class="admin">
        <LanguageSwitch /> <a href="/">{{ t('dashboard') }}</a>
        <h1>{{ t('alertTitle') }}</h1>
        <p role="status">{{ t(status) }}</p>
        <button :disabled="!ready" @click="toggle">{{ t(enabled ? 'disable' : 'enable') }}</button>
    </main>
</template>
