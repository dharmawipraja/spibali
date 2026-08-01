import { test, expect } from '@playwright/test';

// The welcome popup (session-gated, see WelcomePopup.astro) would overlay every
// first navigation; pre-dismiss it so these tests exercise the page beneath.
// Dedicated popup behavior tests live in popup.spec.ts.
test.beforeEach(async ({ page }) => {
  await page.addInitScript(() => sessionStorage.setItem('spi-popup-dismissed', '1'));
});

test('layout chrome renders on home', async ({ page }) => {
  await page.goto('/');
  await expect(page.getByRole('banner')).toBeVisible();
  // Footer content is entrance-animated (hidden until scrolled into view, like live).
  await page.getByRole('contentinfo').scrollIntoViewIfNeeded();
  await expect(page.getByRole('contentinfo')).toContainText('Sekolah Perhotelan Internasional');
  await expect(page.locator('a[href*="wa.me/6287761424284"]').first()).toBeVisible();
});

test('homepage renders all sections', async ({ page }) => {
  await page.goto('/');
  await expect(page.getByRole('heading', { name: /Kampus Pariwisata terbaik/ })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Mulai karir impian mu disini !' })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'SPINERS Career Program' })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'SPINERS Study Program' })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Virtual Campus Tour' })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Our Company Profile' })).toBeVisible();
  // CTA band is entrance-animated (hidden until scrolled into view, like live).
  const diskon = page.getByText('Diskon Biaya Kuliah');
  await diskon.scrollIntoViewIfNeeded();
  await expect(diskon).toBeVisible();
  await expect(page.locator('.snap-x li')).toHaveCount(16);
});

test('study program page', async ({ page }) => {
  await page.goto('/spiners-study-program/');
  await expect(page.getByRole('heading', { name: /SPINERS Study Program/i })).toBeVisible();
  // Scoped with .first(): the Diploma 3 program description also legitimately mentions
  // "Tingkat Dasar" (referencing the first-year program), which would otherwise make an
  // unscoped getByText match ambiguously (strict mode).
  await expect(page.getByText('Tingkat Dasar').first()).toBeVisible();
  // The Jurusan accordion is collapsed by default (matches live) — the accreditation
  // number lives inside the "Food and Beverage Product" item's body, so open it first.
  await page.locator('summary', { hasText: 'Food and Beverage Product' }).click();
  await expect(page.getByText('518/LA-LPK/XII/2021').first()).toBeVisible();
});

test('career program page', async ({ page }) => {
  await page.goto('/spiners-career-program/');
  await expect(page.getByRole('heading', { name: /SPINERS Career Program/i })).toBeVisible();
  await expect(page.getByText(/Cruise Ship/i).first()).toBeVisible();
  await expect(page.getByText(/Land Base/i).first()).toBeVisible();
});

test('fasilitas page', async ({ page }) => {
  await page.goto('/fasilitas-kampus/');
  await expect(page.getByRole('heading', { name: /VIRTUAL CAMPUS TOUR/i })).toBeVisible();
  await expect(page.getByText('SPINERS Kitchen')).toBeVisible();
});

test('lokasi page loads map on click', async ({ page }) => {
  await page.goto('/lokasi-galeri/');
  await expect(page.getByRole('heading', { name: /LOKASI & GALERI/i })).toBeVisible();
  await page.getByRole('button', { name: /memuat peta/i }).first().click();
  await expect(page.locator('iframe[src*="google.com/maps"]')).toBeVisible();
});

test('sejarah page', async ({ page }) => {
  await page.goto('/sejarah/');
  await expect(page.getByRole('heading', { name: /COMPANY PROFILE/i })).toBeVisible();
  await expect(page.getByText('YAYASAN CAHAYA PERSADA').first()).toBeVisible();
  await expect(page.getByText('GSP Bali').first()).toBeVisible();
});

test('404 page', async ({ page }) => {
  const res = await page.goto('/halaman-tidak-ada/');
  expect(res!.status()).toBe(404);
  await expect(page.getByRole('link', { name: /kembali ke beranda/i })).toBeVisible();
});
