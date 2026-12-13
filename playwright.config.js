import { defineConfig } from '@playwright/test'
export default defineConfig({
    testDir: 'tests/browser',
    use: {
        baseURL: 'http://127.0.0.1:8091',
        reducedMotion: 'reduce',
        launchOptions: { executablePath: process.env.CHROMIUM_PATH },
    },
    webServer: {
        command: 'php -S 127.0.0.1:8091 -t public',
        url: 'http://127.0.0.1:8091',
        stderr: 'ignore',
        env: { ADMIN_PASSWORD_HASH: process.env.TEST_PASSWORD_HASH || '' },
    },
})
