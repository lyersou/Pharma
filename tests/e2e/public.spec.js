// Pages a visitor sees without an account
const { test, expect } = require('@playwright/test');
const { expectNoPhpErrors } = require('./helpers');

test('home page loads and forbids framing', async ({ page }) => {
  const response = await page.goto('');
  expect(response.status()).toBe(200);
  expect(response.headers()['x-frame-options']).toBe('DENY');
  expect(response.headers()['content-security-policy']).toContain("frame-ancestors 'none'");
  expect(response.headers()['x-content-type-options']).toBe('nosniff');
  expect(response.headers()['permissions-policy']).toContain('camera=()');
  expect(response.headers()['x-powered-by']).toBeUndefined();
  await expect(page).toHaveTitle('Pharma Finder');
  await expect(page.locator('h1')).toContainText('Bienvenue chez Pharma Finder');
  await expectNoPhpErrors(page);
});

test('searching from the home page finds a product', async ({ page }) => {
  await page.goto('');
  await page.locator('input[name="term"]').fill('para');
  await page.locator('input[name="submit"]').click();
  await expect(page).toHaveURL(/search\.php\?term=para/);
  await expect(page.locator('body')).toContainText('PARACETAMOL 1000 mg');
  await expectNoPhpErrors(page);
});

test('search is not case-sensitive and % is a plain character', async ({ page }) => {
  await page.goto('search.php?term=PARA');
  await expect(page.locator('body')).toContainText('PARACETAMOL 1000 mg');

  await page.goto('search.php?term=%25');
  await expect(page.locator('body')).toContainText('ARTHRODONT 1%');
  await expect(page.locator('body')).not.toContainText('PARACETAMOL');
});

test('a search with an emoji shows no result instead of crashing', async ({ page }) => {
  const response = await page.goto('search.php?term=' + encodeURIComponent('doliprane😀'));
  expect(response.status()).toBe(200);
  await expect(page.locator('h3').first()).toContainText('Voici le résultat pour');
  await expectNoPhpErrors(page);
});

test('an empty search goes back to the home page', async ({ page }) => {
  await page.goto('search.php?term=');
  await expect(page).toHaveURL(/index\.php$/);
});

test('search terms are escaped in the page (no XSS)', async ({ page }) => {
  let alerted = false;
  page.on('dialog', async (dialog) => { alerted = true; await dialog.dismiss(); });
  await page.goto('search.php?term=' + encodeURIComponent('<script>alert(1)</script>'));
  await expect(page.locator('h3').first()).toContainText('<script>alert(1)</script>');
  expect(alerted).toBe(false);
});

test('product list and product page', async ({ page }) => {
  await page.goto('products.php');
  await expect(page.locator('body')).toContainText('PARACETAMOL 1000 mg');
  await expectNoPhpErrors(page);

  await page.goto('product.php?id_prod=3');
  await expect(page.locator('h2').filter({ hasText: 'PARACETAMOL 1000 mg' })).toBeVisible();
  await expectNoPhpErrors(page);
});

test('a deactivated product is hidden from visitors', async ({ page }) => {
  // DOLIPRANE (id 2) is deactivated in the sample data
  await page.goto('search.php?term=doliprane');
  await expect(page.locator('body')).not.toContainText('DOLIPRANE 1000 mg');
  await page.goto('product.php?id_prod=2');
  await expect(page).toHaveURL(/products\.php$/);
});

test('an unknown product goes back to the product list', async ({ page }) => {
  await page.goto('product.php?id_prod=999999');
  await expect(page).toHaveURL(/products\.php$/);
});

test('nearby pharmacies page for a product', async ({ page }) => {
  await page.goto('nearby-pharmacies.php?id_prod=3');
  await expect(page.locator('h3').first()).toContainText('PARACETAMOL 1000 mg');
  await expectNoPhpErrors(page);
});

test('pharmacy list and pharmacy page', async ({ page }) => {
  await page.goto('pharmacies.php');
  await expectNoPhpErrors(page);

  await page.goto('pharmacy.php?id=1');
  await expect(page.locator('body')).toContainText('Pharmacie Belil');
  await expectNoPhpErrors(page);
});
