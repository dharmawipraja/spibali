# Content Source Files

## Overview

The `.txt` files in this directory are verbatim text extractions from the live spibali.id pages, with the injected French casino-spam hack completely removed.

## What's in these files

Each file contains the full page text with:
- **Repeated nav/footer boilerplate noise** from the automated HTML-to-text extraction (navigation menu, footer links, social media icons, copyright notices). These elements appear multiple times due to the tag-stripping process, which converts HTML structure into plain text without semantic grouping.
- **Real page copy** sandwiched between the boilerplate blocks — program descriptions, facility details, location information, company history, and contact details.

When building the actual content model, you will need to manually extract the substantive sections from between the boilerplate noise.

## Special case: pendaftaran.txt

**pendaftaran.txt contains almost no form/body copy** — only three substantive lines ("Your Future Career", "Starts Here", and a boilerplate notice). This is not an extraction error; the live page's registration form is **entirely JavaScript-rendered** and therefore invisible to curl/HTML parsing.

- **Form structure and labels:** The registration form's verbatim field structure, field names, labels, and dropdown options are documented in `docs/superpowers/plans/2026-07-31-spibali-website.md` (Task 9).
- **Discount banner copy:** The discount-eligibility messaging and terms appear in multiple other pages: `home.txt`, `career.txt`, and `lokasi.txt`.

## Asset file extensions

Do not assume all image assets are `.jpg`:

- **`src/assets/ig/`:** Contains 14 `.jpg` files (ig-01, ig-02, ig-05–ig-16) **and 2 `.png` files** (ig-03.png, ig-04.png)
- **Study program images:** `src/assets/major-fb-product.webp`, `src/assets/major-fb-service.webp`, `src/assets/major-housekeeping.webp` are `.webp`, not `.jpg`

Code that loads images from these directories must check or specify extensions explicitly, or use wildcard globs that capture all formats (e.g., `**/*.{jpg,png,webp}`).
