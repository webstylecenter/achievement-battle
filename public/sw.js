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
self.addEventListener('push', (event) => event.waitUntil(showUnlock(event.data.json())))
self.addEventListener('notificationclick', (event) => {
    event.notification.close()
    event.waitUntil(self.clients.openWindow('/'))
})
