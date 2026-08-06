# Gmail App Password setup

The registration form at `/pendaftaran/` sends email through **Gmail SMTP** using
`info.spibali@gmail.com`. Google does not allow your normal Gmail password in server
code — you must create a dedicated **App Password**.

> **Never commit `config.php`.** The App Password belongs only in
> `public/api/config.php` on the Hostinger server (and optionally in a local
> `dist/api/config.php` for testing). See [deployment.md](./deployment.md).

---

## Before you start

| Requirement | Why |
|---|---|
| Access to `info.spibali@gmail.com` | You must sign in to create the password |
| **2-Step Verification** enabled | Google only shows App Passwords when 2FA is on |
| A phone number for 2FA | Used to verify your identity |

---

## Step 1 — Enable 2-Step Verification

1. Sign in to [Gmail](https://mail.google.com) as `info.spibali@gmail.com`.
2. Open **[Google Account → Security](https://myaccount.google.com/security)**.
3. Under **“How you sign in to Google”**, click **2-Step Verification**.
4. Click **Get started** and follow the prompts:
   - Confirm your password
   - Add a phone number
   - Enter the verification code Google sends by SMS or call
5. Finish setup until 2-Step Verification shows as **On**.

---

## Step 2 — Create an App Password

1. Open **[App Passwords](https://myaccount.google.com/apppasswords)** while signed in
   as `info.spibali@gmail.com`.

   **Alternative path:** Google Account → Security → 2-Step Verification → scroll to
   the bottom → **App passwords**.

2. If prompted, sign in again.

3. On the App Passwords page:
   - **Select app:** choose **Mail** (or **Other** if Mail is not listed)
   - **Select device:** choose **Other (Custom name)**
   - Enter a name you will recognize later, e.g. `SPI Bali website`

4. Click **Generate**.

5. Google displays a **16-character password** in a yellow box, for example:

   ```
   abcd efgh ijkl mnop
   ```

6. **Copy it now.** Google will not show it again. You can paste it with or without
   spaces — both work in `config.php`.

---

## Step 3 — Add the password to `config.php`

On the server (Hostinger `public_html/api/config.php`), set:

```php
<?php
return [
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_user' => 'info.spibali@gmail.com',
    'smtp_pass' => 'abcdefghijklmnop',  // your 16-character App Password
    'mail_from' => 'Sekolah Perhotelan Internasional <info.spibali@gmail.com>',
    'mail_to' => ['info.spibali@gmail.com'],
];
```

Copy the template from `public/api/config.example.php` if the file does not exist yet.

---

## Step 4 — Test the form

1. Open [spibali.id/pendaftaran/](https://spibali.id/pendaftaran/) (or your staging URL).
2. Submit a test registration with a real email address you can check.
3. Confirm two emails arrive:
   - **Admin copy** → `info.spibali@gmail.com`
   - **Applicant copy** → the email address entered on the form

If the form shows an error, see [Troubleshooting](#troubleshooting) below.

---

## Troubleshooting

### “App passwords” option is missing

| Cause | What to do |
|---|---|
| 2-Step Verification is off | Complete [Step 1](#step-1--enable-2-step-verification) first |
| Wrong Google account | Sign out and sign in as `info.spibali@gmail.com` |
| Google Workspace account | Your admin may need to enable App Passwords in the [Admin Console](https://admin.google.com) → Security → Less secure app access / App passwords |
| Advanced Protection enabled | App Passwords are not available; contact Google support or use a different sending method |

Direct link (must be signed in): [myaccount.google.com/apppasswords](https://myaccount.google.com/apppasswords)

### Form submits but no email arrives

- Check **Spam** in both inboxes.
- Verify `smtp_user` and `mail_from` both use `info.spibali@gmail.com`.
- Confirm the App Password in `config.php` has no extra spaces or quotes.
- Re-generate the App Password if you may have copied it incorrectly.

### “Email delivery failed” error on submit

- Wrong App Password → create a new one and update `config.php`.
- Hostinger blocking outbound SMTP → contact Hostinger support; port **587** with STARTTLS should be allowed.
- Gmail daily limit (~500 emails/day) reached → wait 24 hours or check [Google Account activity](https://myaccount.google.com/notifications).

### Revoke an old App Password

1. Go to [App Passwords](https://myaccount.google.com/apppasswords).
2. Find the entry (e.g. “SPI Bali website”).
3. Click **Remove** or the trash icon.

Generate a new password and update `config.php` on the server before removing the old
one, or the form will stop sending email.

---

## Security notes

- Treat the App Password like a secret key — same care as a bank password.
- Do **not** put it in Git, Slack, or email.
- If it is ever exposed, revoke it immediately and create a new one.
- One App Password per service is enough; name them so you know what each is for.

---

## Related docs

- [deployment.md](./deployment.md) — full Hostinger deploy and `config.php` setup
- [../public/api/config.example.php](../public/api/config.example.php) — config template
