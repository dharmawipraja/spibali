import { test, expect } from '@playwright/test';

// The welcome popup (session-gated, see WelcomePopup.astro) would overlay every
// first navigation; pre-dismiss it so these tests exercise the page beneath.
// Dedicated popup behavior tests live in popup.spec.ts.
test.beforeEach(async ({ page }) => {
  await page.addInitScript(() => sessionStorage.setItem('spi-popup-dismissed', '1'));
});

test('desktop nav shows dropdowns and pendaftaran button', async ({ page, isMobile }) => {
  test.skip(isMobile);
  await page.goto('/');
  // Scoped to the header nav landmark: the footer legitimately repeats the same
  // link text ("SPINERS Study Program") to match the live site, which would
  // otherwise make an unscoped getByRole match ambiguously (strict mode).
  const nav = page.getByRole('navigation', { name: 'Menu utama' });
  await nav.getByRole('button', { name: /PROGRAM/ }).hover(); // regex: accessible name is "PROGRAM ▾"
  await expect(nav.getByRole('link', { name: 'SPINERS Study Program' })).toBeVisible();
  await expect(nav.getByRole('link', { name: 'PENDAFTARAN' })).toBeVisible();
});

test('mobile menu opens and navigates', async ({ page, isMobile }) => {
  test.skip(!isMobile);
  await page.goto('/');
  // Scoped to the header landmark: a reused dev server's Astro toolbar also
  // exposes a button named "Menu", which collides in strict mode.
  await page.getByRole('banner').getByRole('button', { name: /menu/i }).click();
  // Scoped to the mobile menu panel for the same reason as above (footer duplicates the link text).
  const mobileMenu = page.locator('#mobile-menu');
  await mobileMenu.getByRole('button', { name: /PROGRAM/ }).click();
  await mobileMenu.getByRole('link', { name: 'SPINERS Study Program' }).click();
  await expect(page).toHaveURL(/spiners-study-program/);
});
