import { test, expect } from '@playwright/test'
test.beforeEach(async ({ page }) => {
    await page.route('https://**', (route) =>
        route.fulfill({ path: 'public/assets/game-fallback.svg', contentType: 'image/svg+xml' }),
    )
})
for (const width of [320, 390, 1400]) {
    test('Dashboard at ' + width, async ({ page }) => {
        const errors = []
        page.on('pageerror', (error) => errors.push(error.message))
        await page.setViewportSize({ width, height: 900 })
        await page.goto('/')
        await expect(page.locator('.counter')).toHaveText(['1', '2'])
        await expect(page.locator('.stat-card:not(.history-card)')).toHaveCount(5)
        if (width <= 390) {
            const controls = await page.locator('.battle-controls').boundingBox()
            const title = await page.locator('.hero .eyebrow').boundingBox()
            expect(controls.y + controls.height).toBeLessThanOrEqual(title.y)
            const right = await page.locator('#monthly-right-name').boundingBox()
            expect(right.x + right.width).toBeLessThanOrEqual(width)
        }
        await page.locator('#monthly-history-toggle').click()
        await expect(page.locator('#monthly-history')).toBeVisible()
        await page.locator('[value=week]').click()
        await page.locator('.gear').click()
        await expect(page.locator('.fighter-loading')).toHaveCount(0)
        await page.locator('#notifications-toggle').click()
        await expect(page.locator('.push-settings button')).toBeVisible()
        await expect(page.locator('.history-week span')).toHaveCount(7)
        await page.locator('#platform-toggle').click()
        await expect(page.locator('.push-settings button')).toBeHidden()
        await expect(page.locator('[data-platform=playstation]')).toBeVisible()
        await expect
            .poll(() => page.locator('#preferences').evaluate((el) => el.scrollHeight - el.clientHeight))
            .toBeLessThanOrEqual(1)
        await page.locator('[data-platform=playstation]').click()
        await expect(page.locator('#shared-games-section')).toBeHidden()
        await expect(page.locator('.counter')).toHaveText(['0', '0'])
        await page.locator('#platform-toggle').click()
        await page.locator('[data-platform=pc]').click()
        await expect(page.locator('.counter')).toHaveText(['1', '2'])
        expect(errors).toEqual([])
    })
}
test('Admin login, CSRF, filters, settings and image override', async ({ page }) => {
    await page.goto('/admin/')
    await expect(page).toHaveURL(/\/admin\/login$/)
    await expect(page.locator('[name=_username]')).toHaveValue('')
    await page.locator('[name=_username]').fill('admin')
    await page.locator('[name=_password]').fill('test-battle-only')
    await page.getByText('Sign in').click()
    await expect(page.getByRole('heading', { name: 'Battle settings' })).toBeVisible()
    await page.locator('a[href="#alerts"]').click()
    await page.getByRole('button', { name: 'Send test notification' }).click()
    await expect(page.getByRole('status')).toContainText('Enable notifications')
    const forbidden = await page.request.post('/api/admin/subscriptions/test', {
        data: {
            endpoint: 'https://fcm.googleapis.com/test',
            keys: { auth: 'a'.repeat(22), p256dh: 'b'.repeat(87) },
        },
    })
    expect(forbidden.status()).toBe(403)
    await page.locator('a[href="#steam"]').click()
    const rejected = await page.request.post('/api/admin/games/10', { multipart: { ignored: 'on' } })
    expect(rejected.status()).toBe(403)
    const settings = await (await page.request.get('/api/admin/settings')).json()
    expect(settings).not.toHaveProperty('apiKey')
    const invalid = await page.request.post('/api/admin/settings', {
        headers: { 'X-CSRF-Token': settings.token },
        multipart: {
            ...Object.fromEntries(settings.fields.map((field) => [field.key, String(field.value)])),
            STEAM_LANGUAGE: 'english',
            STEAM_CONCURRENCY: '7',
        },
    })
    expect(invalid.status()).toBe(400)
    await page.locator('[name=SCORE_BASE_POINTS]').fill('12')
    await page.getByText('Save settings').click()
    await expect(page.getByText(/Saved. Run/)).toBeVisible()
    await page.reload()
    await expect(page.locator('[name=SCORE_BASE_POINTS]')).toHaveValue('12')
    await expect(page.locator('a[href="/notifications"], a[href="/"]')).toHaveCount(0)
    await page.locator('a[href="#images"]').click()
    await expect(page.locator('input[type=file]').first()).toBeVisible()
    await page.route('https://cdn.akamai.steamstatic.com/steam/apps/*/header.jpg', (route) => {
        if (route.request().url().endsWith('/10/header.jpg')) return route.fulfill({ status: 404 })
        return route.fulfill({ path: 'public/assets/fighters/left.webp', contentType: 'image/webp' })
    })
    await page.locator('a[href="#games"]').click()
    await expect(page.locator('form[action$="/10"] img')).toHaveAttribute('src', '/assets/game-fallback.svg')
    for (const id of [12, 1454400]) {
        const image = page.locator(`form[action$="/${id}"] img`)
        await image.scrollIntoViewIfNeeded()
        await expect.poll(() => image.evaluate((img) => img.naturalWidth)).toBeGreaterThan(0)
        await expect(image).toHaveAttribute(
            'src',
            `https://cdn.akamai.steamstatic.com/steam/apps/${id}/header.jpg`,
        )
    }
    await page.getByLabel('Missing Steam thumbnail').check()
    await expect(page.locator('form.game strong')).toHaveText(['Test game'])
    await expect(page.locator('form.game')).toHaveAttribute('action', '/api/admin/games/10')
    await page.getByLabel('Missing Steam thumbnail').uncheck()
    await page.getByLabel('Ignored only').check()
    await expect(page.locator('form.game')).toHaveCount(1)
    await expect(page.locator('form.game')).toContainText('Cookie Clicker')
    await page.getByLabel('Ignored only').uncheck()
    await page.locator('input[type=search]').fill('Test game')
    await expect(page.locator('form.game')).toHaveCount(1)
    await expect(page.locator('form.game')).toContainText('Test game')
    const original = await page.request.get('/api/battle')
    const etag = original.headers().etag
    expect(etag).toBeTruthy()
    expect(original.headers()['cache-control']).toContain('no-cache')
    const headers = { 'If-None-Match': etag }
    expect((await page.request.get('/api/battle', { headers })).status()).toBe(304)
    await page.locator('input[name=cover]').setInputFiles('public/assets/fighters/left.webp')
    await page.locator('form.game button').click()
    await expect(page.locator('form.game img')).toHaveAttribute('src', /^\/uploads\//)
    const updated = await page.request.get('/api/battle', { headers })
    expect(updated.status()).toBe(200)
    expect(updated.headers().etag).not.toBe(etag)
    const snapshot = (await updated.json()).snapshot
    expect(snapshot.players[0].recent_games[0].image).toMatch(/^\/uploads\//)
    await page.getByText('Sign out').click()
    await expect(page).toHaveURL(/8091\/$/)
})

test('A returning dashboard revalidates the last version and renders changed scores', async ({ page }) => {
    const source = await page.request.get('/api/battle')
    const battle = await source.json()
    let updated = false
    await page.route('**/api/battle', async (route) => {
        if (updated) {
            expect(route.request().headers()['if-none-match']).toBe('"previous"')
            battle.snapshot.players[0].platform_scores.pc.achievement_count = 17
        }
        await route.fulfill({ json: battle, headers: { ETag: updated ? '"updated"' : '"previous"' } })
    })
    await page.goto('/')
    await expect(page.locator('.counter')).toHaveText(['1', '2'])
    updated = true
    await page.evaluate(() => window.dispatchEvent(new Event('pageshow')))
    await expect(page.locator('.counter')).toHaveText(['17', '2'])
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
            body: 'data: {"player":"Left","achievement":"Second","game":"Test game"}\n\n',
        }),
    )
    await page.goto('/')
    await expect(page.locator('.toasts article').first()).toHaveText('Left unlocked Second · Test game')
})

for (const locale of ['de-AT', 'nl-NL']) {
    test.describe(locale, () => {
        test.use({ locale })
        test('Browser language and persistent switch', async ({ page }) => {
            await page.setViewportSize({ width: 390, height: 900 })
            await page.goto('/')
            await page.locator('.gear').click()
            const selector = page.locator('#language-toggle')
            const german = locale === 'de-AT'
            await expect(selector).toContainText(german ? 'DE' : 'EN')
            await expect(page.locator('#comparison h2')).toHaveText(
                german ? 'Duellstatistik' : 'Battle statistics',
            )
            await page.locator('#platform-toggle').click()
            await page.locator('[data-platform=pc]').click()
            await selector.click()
            await page.getByRole('button', { name: german ? 'English' : 'Deutsch' }).click()
            await expect(page.locator('#platform-toggle')).toContainText('Steam')
            await expect(page.locator('#comparison h2')).toHaveText(
                german ? 'Battle statistics' : 'Duellstatistik',
            )
            await page.locator('[value=week]').click()
            await expect(page.locator('.history-week span').first()).toHaveText(german ? 'Mon' : 'Mo')
            await page.reload()
            await expect(selector).toContainText(german ? 'EN' : 'DE')
            await page.goto('/admin/login')
            await expect(page.getByRole('button')).toHaveText(german ? 'Sign in' : 'Anmelden')
        })
    })
}

test('Yearly showdown includes the current month and keeps older months visible', async ({ page }) => {
    await page.route('**/api/battle', (route) =>
        route.fulfill({
            json: {
                snapshot: {
                    players: [
                        { key: 'a', name: 'Alice', monthly_achievement_count: 7 },
                        { key: 'b', name: 'Bob', monthly_achievement_count: 3 },
                    ],
                    monthly_competition: { starts_at: Date.parse('2026-02-01T00:00:00+01:00') / 1000 },
                    monthly_history: [
                        {
                            starts_at: Date.parse('2026-01-01T00:00:00+01:00') / 1000,
                            players: { a: 2, b: 8 },
                        },
                        {
                            starts_at: Date.parse('2025-12-01T00:00:00+01:00') / 1000,
                            players: { a: 50, b: 0 },
                        },
                    ],
                },
            },
        }),
    )
    await page.goto('/')
    await expect(page.locator('#monthly-range')).toHaveText('1 Jan 2026 – 31 Dec 2026')
    await expect(page.locator('#monthly-left-count')).toHaveText('9')
    await expect(page.locator('#monthly-right-count')).toHaveText('11')
    await expect(page.locator('#monthly-result')).toContainText('Bob leads this year by 2 achievements')
    await page.locator('#monthly-history-toggle').click()
    await expect(page.locator('.period-history-date')).toHaveText([
        'February 2026',
        'January 2026',
        'December 2025',
    ])
    await expect(page.locator('.period-history-left')).toHaveText(['7', '2', '50'])
})
