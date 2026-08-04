import { test, expect } from '@playwright/test';

// The welcome popup (session-gated, see WelcomePopup.astro) would overlay every
// first navigation; pre-dismiss it so these tests exercise the page beneath.
// Dedicated popup behavior tests live in popup.spec.ts.
test.beforeEach(async ({ page }) => {
  await page.addInitScript(() => sessionStorage.setItem('spi-popup-dismissed', '1'));
});

test('form blocks empty submit and shows Ninja Forms validation', async ({ page }) => {
  await page.goto('/pendaftaran/');
  await page.getByRole('button', { name: 'DAFTAR SEKARANG' }).click();
  await expect(page.locator('.nf-form-errors')).toContainText(
    'Please correct errors before submitting this form.',
  );
  await expect(page.locator('.nf-error-msg.nf-error-required-error').first()).toContainText(
    'This is a required field.',
  );
  await expect(page.locator('.field-wrap.nf-error').first()).toBeVisible();
  await expect(page).toHaveURL(/pendaftaran/);
});

test('invalid email shows Ninja Forms email error', async ({ page }) => {
  await page.goto('/pendaftaran/');
  await page.getByLabel('Email *').fill('bademail');
  await page.getByRole('button', { name: 'DAFTAR SEKARANG' }).click();
  await expect(page.locator('#nf-error-email .nf-error-invalid-email')).toContainText(
    'Please enter a valid email address!',
  );
});

test('successful submit shows success panel (stubbed)', async ({ page }) => {
  await page.route('**/api/pendaftaran.php', (r) =>
    r.fulfill({
      json: {
        success: true,
        message: 'ok',
        success_message:
          '<h1 style="text-align: center;color: #0d44b2">SELAMAT Test User</h1><p style="text-align: center">Formulir pendaftaran mu telah dikirimkan ke test@example.com.</p>',
      },
    }));
  await page.goto('/pendaftaran/');
  // Fill every required field
  await page.getByLabel('Email *').fill('test@example.com');
  await page.getByLabel('Nama Lengkap *').fill('Test User');
  await page.getByLabel('Jenis Kelamin *').selectOption('Laki-laki');
  await page.getByLabel('Tempat Lahir *').fill('Denpasar');
  await page.getByLabel('Tanggal Lahir *').fill('01/01/2008');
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
  await page.getByLabel('Sumber Informasi *').selectOption('Sosialisasi sekolah');
  await page.getByRole('button', { name: 'DAFTAR SEKARANG' }).click();
  await expect(page.locator('#form-success')).toBeVisible();
  await expect(page.locator('#form-success')).toContainText('SELAMAT Test User');
  await expect(page.locator('.nf-form-layout')).toBeHidden();
});

test('failed submit shows WhatsApp fallback', async ({ page }) => {
  await page.route('**/api/pendaftaran.php', (r) => r.abort());
  await page.goto('/pendaftaran/');
  await page.evaluate(() => {
    document.querySelectorAll('[required]').forEach((el) => el.removeAttribute('required'));
    document.querySelectorAll('.field-wrap').forEach((el) => {
      el.classList.remove('nf-fail', 'nf-error');
    });
  });
  await page.getByLabel('Email *').fill('test@example.com');
  await page.getByRole('button', { name: 'DAFTAR SEKARANG' }).click();
  // Target by id — the floating button and footer also link to wa.me
  await expect(page.locator('#wa-fallback')).toBeVisible();
});
