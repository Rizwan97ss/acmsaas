import { defineConfig } from '@playwright/test';

/**
 * Browser smoke tests: each test language on a phone and a desktop screen. They need a
 * running app with the demo data; see tests/Browser/README.md.
 */
export default defineConfig({
    testDir: 'tests/Browser',
    outputDir: 'test-results/browser',
    timeout: 180_000,
    // One at a time: each test saves the language of a shared demo user.
    fullyParallel: false,
    workers: 1,
    reporter: process.env.CI
        ? [
              ['list'],
              [
                  'html',
                  {
                      outputFolder: 'test-results/browser-report',
                      open: 'never',
                  },
              ],
          ]
        : 'list',
    use: {
        baseURL: process.env.SMOKE_URL ?? 'http://demo.localhost:8000',
        ignoreHTTPSErrors: true,
        trace: 'retain-on-failure',
    },
    projects: [
        { name: 'phone', use: { viewport: { width: 375, height: 812 } } },
        { name: 'desktop', use: { viewport: { width: 1280, height: 900 } } },
    ],
});
