import { defineConfig, devices } from '@playwright/test';

const dbConnection = process.env.DB_CONNECTION || 'mariadb';
const dbHost = process.env.DB_HOST || '127.0.0.1';
const dbPort = process.env.DB_PORT || '3306';
const dbDatabase = process.env.DB_DATABASE || (dbConnection === 'sqlite' ? (process.cwd() + '/storage/test_playwright.sqlite') : 'manux_test_playwright');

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
    command: `DB_CONNECTION=${dbConnection} DB_HOST=${dbHost} DB_PORT=${dbPort} DB_DATABASE=${dbDatabase} QUEUE_DRIVER=sync php -S 127.0.0.1:8000 -t public server.php`,
    port: 8000,
    reuseExistingServer: !process.env.CI,
    timeout: 30 * 1000,
  },
});
