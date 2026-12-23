// Admin area
const { test, expect } = require('@playwright/test');
const { expectNoPhpErrors, loginAdmin, accounts } = require('./helpers');

for (const path of ['admin/index.php', 'admin/products.php', 'admin/requests.php', 'admin/pharmacists.php']) {
  test(`${path} needs an admin login`, async ({ page }) => {
    await page.goto(path);
    await expect(page).toHaveURL(/admin\/login\.php$/);
  });
}

test('a pharmacist account cannot open the admin area', async ({ page }) => {
  await loginAdmin(page, accounts.pharmacist.username, accounts.pharmacist.password);
  await expect(page).toHaveURL(/admin\/login\.php$/);
});

test('the admin logs in and sees every admin page', async ({ page }) => {
  await loginAdmin(page, accounts.admin.username, accounts.admin.password);
  await expect(page).toHaveURL(/admin\/index\.php$/);
  await expect(page.locator('h2').filter({ hasText: 'Admin' })).toBeVisible();
  await expectNoPhpErrors(page);

  await page.goto('admin/products.php');
  await expect(page.locator('h2').filter({ hasText: 'Produits' })).toBeVisible();
  await expect(page.locator('body')).toContainText('DOLIPRANE 1000 mg');
  await expectNoPhpErrors(page);

  await page.goto('admin/requests.php');
  await expect(page.locator('h2').filter({ hasText: 'Demandes Pharmaciens' })).toBeVisible();
  await expect(page.locator('body')).toContainText('pharmacist07@example.com');
  await expectNoPhpErrors(page);

  await page.goto('admin/pharmacists.php');
  await expect(page.locator('h2').filter({ hasText: 'Pharmaciens' })).toBeVisible();
  await expect(page.locator('body')).toContainText('Pharmacie Belil');
  await expectNoPhpErrors(page);
});

test('an admin and a pharmacist can be logged in at the same time', async ({ page }) => {
  await loginAdmin(page, accounts.admin.username, accounts.admin.password);
  await page.goto('pharmacist/login.php');
  await page.locator('input[name="username"]').fill(accounts.pharmacist.username);
  await page.locator('input[name="password"]').fill(accounts.pharmacist.password);
  await page.locator('input[name="submit"]').click();
  await expect(page).toHaveURL(/pharmacist\/dashboard\.php$/);

  // The admin session is still there
  await page.goto('admin/index.php');
  await expect(page).toHaveURL(/admin\/index\.php$/);
});
