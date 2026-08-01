import { test, expect } from '@playwright/test';

test('welcome popup shows on first visit and stays dismissed for the session', async ({ page }) => {
  await page.goto('/');
  const dialog = page.getByRole('dialog', { name: /Selamat datang/i });
  await expect(dialog).toBeVisible();
  await expect(dialog.getByText('Bisa kerja di kapal pesiar mulai dari umur 18 tahun !')).toBeVisible();
  await expect(dialog.getByRole('link', { name: 'PENDAFTARAN MAHASISWA BARU' })).toBeVisible();

  await page.getByRole('button', { name: 'Tutup' }).click();
  await expect(dialog).toBeHidden();

  // Same session (sessionStorage survives reload): popup must not reappear.
  await page.reload();
  await expect(dialog).toBeHidden();

  // Navigating to another page in the same session: still dismissed.
  await page.goto('/sejarah/');
  await expect(page.getByRole('dialog', { name: /Selamat datang/i })).toBeHidden();
});

test('welcome popup appears on inner pages too and closes with Escape', async ({ page }) => {
  await page.goto('/spiners-study-program/');
  const dialog = page.getByRole('dialog', { name: /Selamat datang/i });
  await expect(dialog).toBeVisible();
  await page.keyboard.press('Escape');
  await expect(dialog).toBeHidden();
});
