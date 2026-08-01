import { test, expect } from '@playwright/test';

// The welcome popup (session-gated, see WelcomePopup.astro) would overlay every
// first navigation; pre-dismiss it so these tests exercise the page beneath.
// Dedicated popup behavior tests live in popup.spec.ts.
test.beforeEach(async ({ page }) => {
  await page.addInitScript(() => sessionStorage.setItem('spi-popup-dismissed', '1'));
});

test('form blocks empty submit and shows validation', async ({ page }) => {
  await page.goto('/pendaftaran/');
  await page.getByRole('button', { name: 'DAFTAR SEKARANG' }).click();
  await expect(page.locator(':invalid').first()).toBeVisible(); // native validation kicks in
  await expect(page).toHaveURL(/pendaftaran/);
});

test('successful submit shows success panel (stubbed)', async ({ page }) => {
  await page.route('https://api.web3forms.com/submit', (r) =>
    r.fulfill({ json: { success: true, message: 'ok' } }));
  await page.goto('/pendaftaran/');
  // Fill every required field
  await page.getByLabel('Email *').fill('test@example.com');
  await page.getByLabel('Nama Lengkap *').fill('Test User');
  await page.getByLabel('Jenis Kelamin *').selectOption('Laki-laki');
  await page.getByLabel('Tempat Lahir *').fill('Denpasar');
  await page.getByLabel('Tanggal Lahir *').fill('2008-01-01');
  await page.getByLabel('Alamat *').fill('Jl. Test No.1');
  await page.getByLabel('No. Telepon Aktif *', { exact: true }).fill('08123456789');
  await page.getByLabel('No. Whatsapp Aktif *', { exact: true }).fill('08123456789');
  await page.getByLabel('Agama *').selectOption('Hindu');
  await page.getByLabel('Tinggi Badan *').fill('170');
  await page.getByLabel('Berat Badan *').fill('60');
  await page.getByLabel('Program Yang Dipilih *').selectOption({ index: 1 });
  await page.getByLabel('Jurusan Yang Dipilih *').selectOption({ index: 1 });
  await page.getByLabel('Pendidikan Terakhir *').fill('SMA');
  await page.getByLabel('Nama Sekolah/Kelas/Jurusan *').fill('SMAN 1 Denpasar');
  await page.getByLabel('Nama Ayah *').fill('Ayah Test');
  await page.getByLabel('Nama Ibu *').fill('Ibu Test');
  await page.getByLabel('Alamat Orang Tua *').fill('Jl. Test No.1');
  await page.getByLabel('Pekerjaan Orang Tua *').fill('Wiraswasta');
  await page.getByLabel('No. Telepon Aktif Orang Tua *').fill('08123456780');
  await page.getByLabel('No. Whatsapp Aktif Orang Tua *').fill('08123456780');
  // No longer required/asterisked (matches live: pre-selected, no red asterisk) — the
  // field already has a sensible default (5.9), select explicitly anyway for clarity.
  await page.getByLabel('Sumber Informasi').selectOption({ index: 1 });
  await page.getByRole('button', { name: 'DAFTAR SEKARANG' }).click();
  // Target the panel by id — the always-visible banner also contains "berhasil"
  await expect(page.locator('#form-success')).toBeVisible();
});

test('failed submit shows WhatsApp fallback', async ({ page }) => {
  await page.route('https://api.web3forms.com/submit', (r) => r.abort());
  await page.goto('/pendaftaran/');
  await page.evaluate(() => {
    document.querySelectorAll('[required]').forEach((el) => el.removeAttribute('required'));
  });
  await page.getByLabel('Email *').fill('test@example.com');
  await page.getByRole('button', { name: 'DAFTAR SEKARANG' }).click();
  // Target by id — the floating button and footer also link to wa.me
  await expect(page.locator('#wa-fallback')).toBeVisible();
});
