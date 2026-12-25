import { defineConfig } from '@playwright/test';

/*
 * Browser tests, for the checks in SPEC.md, section 15, that need a real browser.
 * Run them with "npm run test:browser", and never at the same time as
 * "php artisan test": both use the app_test schema.
 *
 * PHP's own server handles one request at a time, so each worker gets a server of
 * its own. They start with "php -S", because "php artisan serve" drops DB_SCHEMA
 * and would use the real confessions. tests/Browser/server.php refuses to run on
 * any other schema.
 */

const workers = 5;

export const portFor = (worker) => 8100 + worker;

export default defineConfig({
    testDir: 'tests/Browser',
    workers,
    fullyParallel: true,
    timeout: 60_000,
    expect: { timeout: 10_000 },
    reporter: 'list',
    projects: [
        { name: 'chromium', use: { browserName: 'chromium' } },
        { name: 'webkit', use: { browserName: 'webkit' } },
    ],
    use: {
        // The phone from check 1.
        viewport: { width: 360, height: 640 },
        isMobile: true,
        hasTouch: true,
    },
    webServer: Array.from({ length: workers }, (_, worker) => ({
        command: `php -S 127.0.0.1:${portFor(worker)} -t public tests/Browser/server.php`,
        url: `http://127.0.0.1:${portFor(worker)}/_test/ready`,
        // The usual limits for pictures, even if .env has others or turns them off.
        env: { ...process.env, APP_ENV: 'testing', DB_SCHEMA: 'app_test', PICTURES_MAX: '4', PICTURES_ROOM_MB: '350' },
        reuseExistingServer: false,
        // PHP prints a line for every request.
        stderr: 'ignore',
    })),
});
