// @ts-check
const { defineConfig, devices } = require('@playwright/test');

// Browser tests: they open the real site and click through it like a visitor.
// Locally they use the WampServer site; set BASE_URL to test another address.
module.exports = defineConfig({
  testDir: './tests/e2e',
  // The tests share one database and the login limits of one address: one at a time
  fullyParallel: false,
  workers: 1,
  retries: process.env.CI ? 1 : 0,
  reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
  use: {
    baseURL: process.env.BASE_URL || 'http://localhost/pharma-finder/',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [
    { name: 'chromium', use: { ...devices['Desktop Chrome'] } },
  ],
});
