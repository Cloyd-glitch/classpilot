import { defineConfig } from '@playwright/test';

const defaultPort = process.env.E2E_PORT || '8099';
const defaultBaseUrl = `http://127.0.0.1:${defaultPort}`;
const baseUrl = process.env.E2E_BASE_URL || defaultBaseUrl;

export default defineConfig({
    testDir: './tests/Browser',
    fullyParallel: false,
    workers: 1,
    retries: process.env.CI ? 1 : 0,
    reporter: process.env.CI ? [['github'], ['html', { open: 'never' }]] : 'list',
    use: {
        baseURL: baseUrl,
        trace: 'on-first-retry',
        screenshot: 'only-on-failure',
    },
    webServer: process.env.E2E_BASE_URL
        ? undefined
        : {
              command: 'node tests/Browser/e2e-server.mjs',
              url: `${defaultBaseUrl}/health`,
              reuseExistingServer: false,
              timeout: 120_000,
          },
    projects: [
        {
            name: 'chromium',
            use: { browserName: 'chromium' },
        },
    ],
});
