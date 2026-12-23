// Shared helpers for the browser tests
const { expect } = require('@playwright/test');

// The site shows its messages with alert(). Collect them (and close them) so a
// test can check what the visitor was told.
function collectAlerts(page) {
  const messages = [];
  page.on('dialog', async (dialog) => {
    messages.push(dialog.message());
    await dialog.accept();
  });
  return messages;
}

// Wait until an alert containing `text` was shown
async function expectAlert(messages, text) {
  await expect.poll(() => messages.join('\n'), { message: `alert containing "${text}"` }).toContain(text);
}

// No PHP error, warning or notice printed in the page
async function expectNoPhpErrors(page) {
  const body = await page.locator('body').innerText();
  expect(body).not.toMatch(/(Fatal error|Parse error|Warning|Notice|Deprecated|Uncaught)\s*:/);
}

async function loginPharmacist(page, username, password) {
  await page.goto('pharmacist/login.php');
  await page.locator('input[name="username"]').fill(username);
  await page.locator('input[name="password"]').fill(password);
  await page.locator('input[name="submit"]').click();
}

async function loginAdmin(page, username, password) {
  await page.goto('admin/login.php');
  await page.locator('input[name="username"]').fill(username);
  await page.locator('input[name="password"]').fill(password);
  await page.locator('input[name="submit"]').click();
}

// Demo accounts of database/pharmaa.sql (listed in the README)
const accounts = {
  admin: { username: 'pharma_admin', password: 'Admin#Demo2023' },
  pharmacist: { username: 'pharmacist01', password: 'Pharma#Demo2023' },
  pending: { username: 'pharmacist07', password: 'Pharma#Demo2023' },
  deactivated: { username: 'pharmacist02', password: 'Pharma#Demo2023' },
};

module.exports = { collectAlerts, expectAlert, expectNoPhpErrors, loginPharmacist, loginAdmin, accounts };
