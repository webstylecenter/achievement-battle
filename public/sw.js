self.addEventListener('install', (event) => event.waitUntil(self.skipWaiting()))
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()))
self.addEventListener('message', (event) => {
    const language = event.data?.language
    if (language === 'de' || language === 'en') {
        event.waitUntil(
            caches.open('preferences').then((cache) => cache.put('/language', new Response(language))),
        )
    }
})
async function showUnlock({ player, achievement, game, test }) {
    const preference = await caches.match('/language')
    const language = preference ? await preference.text() : navigator.language.split('-')[0]
    if (test) {
        return self.registration.showNotification('Achievement Battle', {
            body: language === 'de' ? 'Testbenachrichtigung erhalten.' : 'Test notification received.',
            icon: '/assets/favicon.svg',
        })
    }
    const title =
        language === 'de'
            ? `${player} hat „${achievement}“ freigeschaltet`
            : `${player} unlocked ${achievement}`
    await self.registration.showNotification(title, { body: game, icon: '/assets/favicon.svg' })
}
async function refreshDashboards() {
    const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
    for (const client of windows) client.postMessage({ type: 'battle-updated' })
}
self.addEventListener('push', (event) => {
    const unlock = event.data.json()
    event.waitUntil(Promise.all([showUnlock(unlock), !unlock.test && refreshDashboards()]))
})
self.addEventListener('notificationclick', (event) => {
    event.notification.close()
    event.waitUntil(self.clients.openWindow('/'))
})
