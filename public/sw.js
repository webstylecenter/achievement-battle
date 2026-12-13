self.addEventListener('push', (event) => {
    const { player, achievement, game } = event.data.json()
    event.waitUntil(
        self.registration.showNotification(player + ' unlocked ' + achievement, {
            body: game,
            icon: '/assets/favicon.svg',
        }),
    )
})
self.addEventListener('notificationclick', (event) => {
    event.notification.close()
    event.waitUntil(self.clients.openWindow('/'))
})
