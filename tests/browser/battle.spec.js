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
    expect(original.headers()['cache-control']).toContain('no-store')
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
    await page.evaluate(() => window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true })))
    await expect(page.locator('.counter')).toHaveText(['17', '2'])
})

test('A push during the first load immediately requests the published snapshot', async ({ page }) => {
    const battle = await (await page.request.get('/api/battle')).json()
    await page.addInitScript(() => {
        const original = window.fetch
        window.fetch = (url, options) => {
            if (url === '/api/battle') window.battleCacheMode = options?.cache
            return original(url, options)
        }
    })
    let first = true
    await page.route('**/api/battle', async (route) => {
        if (first) {
            first = false
            expect(route.request().headers()['if-none-match']).toBeUndefined()
            await page.evaluate(() =>
                navigator.serviceWorker.dispatchEvent(
                    new MessageEvent('message', { data: { type: 'battle-updated' } }),
                ),
            )
            return route.fulfill({ json: battle, headers: { ETag: '"old"' } })
        }
        battle.snapshot.players[0].platform_scores.pc.achievement_count = 23
        await route.fulfill({ json: battle, headers: { ETag: '"new"' } })
    })
    await page.goto('/')
    await expect(page.locator('.counter')).toHaveText(['23', '2'])
    expect(await page.evaluate(() => window.battleCacheMode)).toBe('no-store')
})

test('Opening mid-sync retries until the new snapshot is ready without push', async ({ page }) => {
    const battle = await (await page.request.get('/api/battle')).json()
    let requests = 0
    await page.route('**/api/battle', async (route) => {
        requests++
        if (requests === 1)
            return route.fulfill({ json: battle, headers: { 'X-Battle-Sync': 'running', ETag: '"old"' } })
        if (requests === 2) return route.fulfill({ status: 304, headers: { 'X-Battle-Sync': 'running' } })
        battle.snapshot.players[0].platform_scores.pc.achievement_count = 19
        await route.fulfill({ json: battle, headers: { ETag: '"new"' } })
    })
    await page.goto('/')
    await expect(page.locator('.counter')).toHaveText(['1', '2'])
    await expect(page.locator('.counter')).toHaveText(['19', '2'], { timeout: 8000 })
})

test('A live unlock displays the message and refreshes the score', async ({ page }) => {
    const data = await (await page.request.get('/api/battle')).json()
    await page.route('**/api/battle', (route) => route.fulfill({ json: { ...data, hub: '/events' } }))
    await page.route('**/events?*', (route) => {
        data.snapshot.players[0].platform_scores.pc.achievement_count = 29
        return route.fulfill({
            contentType: 'text/event-stream',
            body: 'data: {"player":"Left","achievement":"Second","game":"Test game"}\n\n',
        })
    })
    await page.goto('/')
    await expect(page.locator('.counter')).toHaveText(['29', '2'])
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
                        { key: 'a', name: 'Alice', period_achievement_count: 9 },
                        { key: 'b', name: 'Bob', period_achievement_count: 11 },
                    ],
                    period_competition: {
                        period: 'year',
                        history: 'month',
                        starts_at: Date.parse('2026-01-01T00:00:00+01:00') / 1000,
                        ends_at: Date.parse('2027-01-01T00:00:00+01:00') / 1000,
                    },
                    period_history: [
                        {
                            starts_at: Date.parse('2026-02-01T00:00:00+01:00') / 1000,
                            players: { a: 7, b: 3 },
                        },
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
    await expect(page.locator('#monthly-result')).toContainText('Bob leads by 2 achievements')
    await page.locator('#monthly-history-toggle').click()
    await expect(page.locator('.period-history-date')).toHaveText([
        'February 2026',
        'January 2026',
        'December 2025',
    ])
    await expect(page.locator('.period-history-left')).toHaveText(['7', '2', '50'])
})

test('Admin controls the showdown independently from the total', async ({ page }) => {
    await page.goto('/admin/')
    await page.locator('[name=_username]').fill('admin')
    await page.locator('[name=_password]').fill('test-battle-only')
    await page.getByText('Sign in').click()
    await page.locator('a[href="#showdown"]').click()
    const mode = page.locator('[name=mode]')
    const save = async () => {
        const response = page.waitForResponse(
            (r) => r.url().endsWith('/api/admin/settings') && r.request().method() === 'POST',
        )
        await page.getByText('Save settings').click()
        expect((await response).status()).toBe(200)
        await expect(page.getByText(/Saved. Reload/)).toBeVisible()
    }
    await mode.selectOption('period')
    await page.locator('[name=period]').selectOption('week')
    await page.locator('[name=history]').selectOption('year')
    await save()
    await page.goto('/')
    await expect(page.locator('#monthly-title')).toHaveText('Achievements this week')
    await page.locator('#monthly-history-toggle').click()
    await expect(page.locator('.period-history-heading')).toContainText('Yearly scores')
    await page.goto('/admin/#showdown')
    await mode.selectOption('hidden')
    await save()
    await page.goto('/')
    await expect(page.locator('.counter')).toHaveText(['1', '2'])
    await expect(page.locator('.hero .monthly-battle')).toHaveCount(0)
    await page.goto('/admin/#showdown')
    await mode.selectOption('game')
    await page.locator('[type=search]').fill('Test game')
    await page.getByRole('button', { name: 'Select', exact: true }).click()
    await save()
    await page.goto('/')
    await expect(page.locator('#game-title')).toHaveText('Test game')
    await expect(page.locator('.game-score span')).toHaveText(['1 / 3', '2 / 3'])
    await expect(page.locator('.game-score progress').last()).toHaveJSProperty('value', 2)
    await expect(page.locator('.game-score progress').last()).toHaveJSProperty('max', 3)
    await expect(page.locator('#monthly-title')).toHaveCount(0)
    await page.goto('/admin/#showdown')
    await mode.selectOption('year_game')
    await save()
    await page.goto('/')
    await expect(page.locator('#monthly-title, #game-title')).toHaveText(['Achievements this year', 'Test game'])
    await expect(page.locator('.game-score span')).toHaveText(['1 / 3', '2 / 3'])
    await page.goto('/admin/#showdown')
    await mode.selectOption('period')
    await page.locator('[name=period]').selectOption('year')
    await page.locator('[name=history]').selectOption('month')
    await save()
})
