import { expect, test } from './fixtures.ts';

// [etest->req~sign-in-registers-new-email~1]
// [etest->req~me-answers-signed-in-user~1]
// [etest->req~logout-clears-session-cookie~1]
// [etest->req~home-shows-sign-in-form-without-session~1]
// [etest->req~home-greets-signed-in-user~1]
// [etest->req~logout-shows-sign-in-form~1]
test('a visitor registers, keeps the session across reloads, and logs out', async ({ page }) => {
  await page.goto('/');
  const emailInput = page.getByLabel('Email');
  await expect(emailInput).toBeVisible();

  await emailInput.fill('journey.user@example.com');
  await page.getByRole('button', { name: 'Continue' }).click();
  await expect(page.getByText('Hello, journey.user@example.com!')).toBeVisible();

  await page.reload();
  await expect(page.getByText('Hello, journey.user@example.com!')).toBeVisible();

  await page.getByRole('button', { name: 'Log out' }).click();
  await expect(page.getByLabel('Email')).toBeVisible();
});
