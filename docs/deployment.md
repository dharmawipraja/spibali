# Deployment

> **Note:** Sveltia CMS (the `/admin/` editing UI) was removed from the project on
> 2026-07-31 at the owner's request. Content is edited directly in
> `src/content/**/*.json` and committed. To restore the CMS later, revert the
> removal commit (`git log --oneline -- public/admin` shows the history) and follow
> the Sveltia setup steps preserved in that commit's version of this file.

## CI/CD & Hostinger

`.github/workflows/deploy.yml` runs a `test` job on every push and pull request (Node 22, `npm ci`, `astro check`, `npm run build`, Playwright, `npm test`, Lighthouse CI via `lighthouserc.json`), then a `deploy` job — gated to pushes on `main` — that downloads the built `dist/` artifact and uploads it to Hostinger over FTPS with `SamKirkland/FTP-Deploy-Action@v4.3.5`.

### Step 1: Get FTP credentials from Hostinger

1. Log in to Hostinger hPanel → **Files → FTP Accounts**
2. Note (or create) an FTP account: host, username, password
3. Note the target directory on the server (typically `public_html/`)

### Step 2: Configure GitHub repo secrets and variables

In the GitHub repo → **Settings → Secrets and variables → Actions**:

**Secrets** (Repository secrets):

| Name | Value |
|---|---|
| `FTP_SERVER` | Hostinger FTP host, e.g. `ftp.spibali.id` |
| `FTP_USERNAME` | Hostinger FTP username |
| `FTP_PASSWORD` | Hostinger FTP password |
| `FTP_SERVER_DIR` | Target directory, e.g. `public_html/` |

**Variables** (Repository variables):

_None required for the static build. Gmail SMTP credentials are configured in `public/api/config.php` on Hostinger (not in Git)._

### Step 3: Gmail SMTP (registration form)

The form at `/pendaftaran/` sends HTML notification emails through Gmail SMTP (`info.spibali@gmail.com`).

1. Create a **Gmail App Password** — see **[docs/gmail-app-password.md](./gmail-app-password.md)** for full step-by-step instructions (enable 2FA, generate password, troubleshooting).
2. After deploying `dist/` to `public_html/`, upload `public/api/config.php` on the server
   (copy from `public/api/config.example.php` — **do not commit** `config.php`):

   ```php
   return [
       'smtp_host' => 'smtp.gmail.com',
       'smtp_port' => 587,
       'smtp_user' => 'info.spibali@gmail.com',
       'smtp_pass' => 'xxxx xxxx xxxx xxxx',
       'mail_from' => 'Sekolah Perhotelan Internasional <info.spibali@gmail.com>',
       'mail_to' => ['info.spibali@gmail.com'],
   ];
   ```

3. Submit a test registration on the live site and confirm the HTML table email arrives.

### Step 4: WordPress cutover note

`public_html/` currently holds the old, compromised WordPress install. Before the first deploy:

1. **Back up** the entire `public_html/` directory (including `wp-content/uploads`) via hPanel's file manager or an FTP client — keep this backup until the new Astro site's parity with the old site is confirmed.
2. **Remove** the old WordPress files from `public_html/` (or point the domain at a fresh, empty directory and update `FTP_SERVER_DIR` accordingly) so no leftover PHP/theme/plugin files from the hacked install remain reachable.
3. Do **not** delete the `wp-content/uploads` backup copy until the parity pass against the live site is signed off — it's the fallback if any legacy asset (e.g. an old PDF or image referenced externally) needs to be restored.
4. Once `public_html/` is clean, push to `main` (or re-run the workflow) to deploy the Astro `dist/` build over FTPS.
