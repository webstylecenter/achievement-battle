<script setup>
import { onMounted, ref } from 'vue'
const status = ref('Checking browser support…')
const enabled = ref(false)
const ready = ref(false)
let key, manager
onMounted(async () => {
    try {
        if (!('serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window))
            throw Error('Use HTTPS and a supported browser. On iOS open from the Home Screen.')
        key = (await (await fetch('/api/battle')).json()).pushKey
        if (!key) throw Error('Push notifications have not been configured on this server.')
        await navigator.serviceWorker.register('/sw.js')
        manager = (await navigator.serviceWorker.ready).pushManager
        enabled.value = !!(await manager.getSubscription())
        status.value = 'Receive a notification when either player unlocks an achievement.'
        ready.value = true
    } catch (e) {
        status.value = e.message
    }
})
async function toggle() {
    ready.value = false
    try {
        if (!enabled.value && (await Notification.requestPermission()) !== 'granted')
            throw Error('Allow notifications in your browser settings first.')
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
            if (!response.ok) throw Error('Could not update subscription.')
        } catch (e) {
            if (!enabled.value) await subscription.unsubscribe()
            throw e
        }
        if (enabled.value) await subscription.unsubscribe()
        enabled.value = !enabled.value
        status.value = enabled.value ? 'Notifications enabled.' : 'Notifications disabled.'
    } catch (e) {
        status.value = e.message
    } finally {
        ready.value = true
    }
}
</script>
<template>
    <main class="admin">
        <a href="/">Dashboard</a>
        <h1>Achievement alerts</h1>
        <p role="status">{{ status }}</p>
        <button :disabled="!ready" @click="toggle">{{ enabled ? 'Disable' : 'Enable' }} notifications</button>
    </main>
</template>
