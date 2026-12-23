// Pharmacist area: sign-up, login, dashboard
const { test, expect } = require('@playwright/test');
const { collectAlerts, expectAlert, expectNoPhpErrors, loginPharmacist, accounts } = require('./helpers');

test('the dashboard needs a login', async ({ page }) => {
  await page.goto('pharmacist/dashboard.php');
  await expect(page).toHaveURL(/pharmacist\/login\.php$/);
});

test('a wrong password is refused with one message for every failure', async ({ page }) => {
  const alerts = collectAlerts(page);
  await loginPharmacist(page, accounts.pharmacist.username, 'not-the-password');
  await expectAlert(alerts, 'Nom d\'utilisateur ou mot de passe incorrect');
  await expect(page).toHaveURL(/pharmacist\/login\.php$/);
});

test('a validated pharmacist logs in and out', async ({ page }) => {
  await loginPharmacist(page, accounts.pharmacist.username, accounts.pharmacist.password);
  await expect(page).toHaveURL(/pharmacist\/dashboard\.php$/);
  await expect(page.locator('h3').first()).toContainText('Veuillez saisir vos informations');
  await expectNoPhpErrors(page);

  // Logged in: the login page sends back to the dashboard
  await page.goto('pharmacist/login.php');
  await expect(page).toHaveURL(/pharmacist\/dashboard\.php$/);

  // The logout button is in the menu under the pharmacist's name
  await page.locator('a.dropdown-toggle').click();
  await page.getByRole('button', { name: 'Se déconnecter' }).click();
  await expect(page).toHaveURL(/index\.php$/);
  await page.goto('pharmacist/dashboard.php');
  await expect(page).toHaveURL(/pharmacist\/login\.php$/);
});

test('a pharmacist waiting for validation cannot log in', async ({ page }) => {
  const alerts = collectAlerts(page);
  await loginPharmacist(page, accounts.pending.username, accounts.pending.password);
  await expectAlert(alerts, 'en attente de validation');
  await expect(page).toHaveURL(/pharmacist\/login\.php$/);
});

test('a login without the CSRF token is rejected', async ({ request }) => {
  const response = await request.post('pharmacist/login.php', {
    form: { username: accounts.pharmacist.username, password: accounts.pharmacist.password, submit: '1' },
    maxRedirects: 0,
  });
  expect(response.status()).toBe(400);
});

async function fillSignUp(page, username, password) {
  await page.goto('pharmacist/register.php');
  const fields = {
    username, password, cpassword: password,
    nom: 'Test', prenom: 'Playwright', adresse: '1 rue des tests', email: `${username}@example.com`,
    num_tel: '0000000099', nomph: 'Pharmacie Playwright', long: '4,7731', lati: '36,0786',
  };
  for (const [name, value] of Object.entries(fields)) {
    await page.locator(`input[name="${name}"]`).fill(value);
  }
  await page.locator('input[name="submit"]').click();
}

test('sign-up refuses a common password', async ({ page }) => {
  const alerts = collectAlerts(page);
  await fillSignUp(page, 'pw_test_' + Date.now(), 'motdepasse2024!');
  await expectAlert(alerts, 'trop courant');
  await expect(page).toHaveURL(/pharmacist\/register\.php#?$/);
});

test('sign-up with valid data waits for the admin', async ({ page }) => {
  const alerts = collectAlerts(page);
  const username = 'pw_test_' + Date.now();
  await fillSignUp(page, username, 'Rose-Tapis-Velo-42');
  await expect(page).toHaveURL(/pharmacist\/login\.php\?inscrit=1$/);
  await expectAlert(alerts, 'Inscription réussie');

  // Not validated yet: the new account cannot log in
  await loginPharmacist(page, username, 'Rose-Tapis-Velo-42');
  await expectAlert(alerts, 'en attente de validation');
});
