# SPI Bali Website

Static rebuild of [spibali.id](https://spibali.id) — the marketing site for Sekolah Perhotelan
Internasional (SPI) Bali, a hospitality and cruise-ship-career college in Denpasar. The old
site was a hacked WordPress install; this project replaces it with a static
[Astro](https://astro.build) site (7 pages + a 404), built and deployed automatically on every
push to `main`.

Content (copy, images, program/facility/institution details) is sourced verbatim from the live
site — see `docs/content-source/` for the raw extraction and its caveats.

## Tech stack

- **Astro 7** with Tailwind CSS v4, typed JSON content collections, and `@astrojs/sitemap`.
- **Playwright** for end-to-end tests, **Lighthouse CI** for performance/accessibility budgets.
- **GitHub Actions** for CI (every push/PR) and FTPS deploy to Hostinger (on push to `main`).

## Getting started

```bash
npm install
```

| Command | Action |
| --- | --- |
| `npm run dev` | Start the local dev server at `localhost:4321` with hot reload |
| `npm run build` | Type-check content and build the production site to `./dist/` |
| `npm run preview` | Serve the built `./dist/` locally, as production would |
| `npm test` | Run the Playwright suite (desktop + mobile, all pages, nav, and the registration form) |
| `npx astro check` | Type-check `.astro` files and content collection schemas |

The registration form (`/pendaftaran/`) posts to `/api/pendaftaran.php` on the same host.
That PHP endpoint sends a fully rendered HTML email via Gmail SMTP. Deploy still uploads
`dist/` to `public_html/` as usual; after the first deploy, copy
`public/api/config.example.php` to `config.php` on the server with your Gmail App Password. See
**[docs/deployment.md](docs/deployment.md)** for deploy steps and **[docs/gmail-app-password.md](docs/gmail-app-password.md)** for App Password setup.

On failure, the form shows a WhatsApp fallback link. Local `astro dev` does not run PHP — test
submissions on the Hostinger site or with `php -S localhost:8080 -t dist` after `npm run build`.

## Editing content

Nearly everything on the site — page copy, program/facility/institution details, site-wide
contact info and social links — lives in `src/content/**/*.json` as typed content collections
(schemas in `src/content.config.ts`). Edit the JSON and commit; the schemas reject malformed
content at build time, and every push to `main` deploys automatically.

> A Git-backed visual CMS (Sveltia) was part of the original build and was removed on
> 2026-07-31 — see the note in `docs/deployment.md` if you want to restore it later.

## Deploy pipeline

On every push/PR: `astro check` → `npm run build` → Playwright tests → Lighthouse CI, all must
pass. On push to `main` only, a second job downloads the built `dist/` artifact and uploads it to
Hostinger over FTPS. There is no separate staging environment — `main` is production.

Full setup instructions (Hostinger FTP credentials, repo secrets/variables, WordPress cutover
steps) are in **[docs/deployment.md](docs/deployment.md)**.
