import { test, expect } from '@playwright/test'
test.beforeEach(async ({ page }) => {
    await page.route('https://**', (route) =>
        route.fulfill({ path: 'public/assets/game-fallback.svg', contentType: 'image/svg+xml' }),
    )
})
for (const width of [390, 1400]) {
    test('Dashboard at ' + width, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 })
        await page.goto('/')
        await expect(page.locator('.counter')).toHaveText(['1', '2'])
        await expect(page.locator('.stat-card:not(.history-card)')).toHaveCount(5)
        await page.locator('#monthly-history-toggle').click()
        await expect(page.locator('#monthly-history')).toBeVisible()
        await page.locator('[value=week]').click()
        await expect(page.locator('.history-week span')).toHaveCount(7)
        await page.locator('#platform-toggle').click()
        await page.locator('[data-platform=playstation]').click()
        await expect(page.locator('#shared-games-section')).toBeHidden()
        await expect(page.locator('.counter')).toHaveText(['0', '0'])
        await page.locator('#platform-toggle').click()
        await page.locator('[data-platform=pc]').click()
        await expect(page.locator('.counter')).toHaveText(['1', '2'])
    })
}
test('Admin login, CSRF, filters, settings and image override', async ({ page }) => {
    await page.goto('/admin/')
    await expect(page).toHaveURL(/\/admin\/login$/)
    await page.locator('[name=_password]').fill('test-battle-only')
    await page.getByText('Sign in').click()
    await expect(page.getByRole('heading', { name: 'Battle settings' })).toBeVisible()
    const rejected = await page.request.post('/admin/games/10')
    expect(rejected.status()).toBe(403)
    await page.locator('[name=SCORE_BASE_POINTS]').fill('12')
    await page.getByText('Save settings').click()
    await expect(page.getByText(/Saved. Run/)).toBeVisible()
    await page.reload()
    await expect(page.locator('[name=SCORE_BASE_POINTS]')).toHaveValue('12')
    await page.getByLabel('Ignored only').check()
    await expect(page.locator('form.game')).toHaveCount(1)
    await expect(page.locator('form.game')).toContainText('Cookie Clicker')
    await page.getByLabel('Ignored only').uncheck()
    await page.locator('input[type=search]').fill('Test game')
    await expect(page.locator('form.game')).toHaveCount(1)
    await expect(page.locator('form.game')).toContainText('Test game')
    await page.locator('input[name=cover]').setInputFiles('public/assets/fighters/peter.webp')
    await page.locator('form.game button').click()
    await expect(page.locator('form.game img')).toHaveAttribute('src', /^\/uploads\//)
    const snapshot = (await (await page.request.get('/api/battle')).json()).snapshot
    expect(snapshot.players[0].recent_games[0].image).toMatch(/^\/uploads\//)
    await page.getByText('Sign out').click()
    await expect(page).toHaveURL(/8091\/$/)
})

test('A live unlock displays the player, achievement and game', async ({ page }) => {
    await page.route('**/api/battle', async (route) => {
        const response = await route.fetch()
        const data = await response.json()
        await route.fulfill({ json: { ...data, hub: '/events' } })
    })
    await page.route('**/events?*', (route) =>
        route.fulfill({
            contentType: 'text/event-stream',
            body: 'data: {"player":"Peter","achievement":"Second","game":"Test game"}\n\n',
        }),
    )
    await page.goto('/')
    await expect(page.locator('.toasts article').first()).toHaveText('Peter unlocked Second · Test game')
})
