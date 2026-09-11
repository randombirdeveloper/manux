import { defineConfig, devices } from '@playwright/test';

const testDbPath = process.env.TEST_DB_PATH || (process.cwd() + '/storage/test_playwright.sqlite');

export default defineConfig({
  testDir: './tests/E2E',
  timeout: 30 * 1000,
  expect: {
    timeout: 5000,
  },
  fullyParallel: true,
  retries: process.env.CI ? 1 : 0,
  workers: 1,
  use: {
    baseURL: process.env.TEST_APP_URL || 'http://127.0.0.1:8000',
    trace: 'retain-on-failure',
  },
  projects: [
    {
      name: 'chromium',
      use: { ...devices['Desktop Chrome'] },
    },
  ],
  webServer: {
    command: 'DB_CONNECTION=sqlite DB_DATABASE=' + JSON.stringify(testDbPath) + ' QUEUE_DRIVER=sync php -S 127.0.0.1:8000 -t public server.php',
    port: 8000,
    reuseExistingServer: !process.env.CI,
    timeout: 30 * 1000,
  },
});
