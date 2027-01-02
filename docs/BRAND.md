# Brand implementation notes

The website, InspireONE, error pages and emails follow the **Mega Inspire Brand Identity Guideline v1.0 (Dec 2026)**.
This file explains how the guideline maps to the code.

## Colours

| Guideline | Hex | Code token | Use |
|---|---|---|---|
| Primary Black | #000000 | `ink-950` (dark surfaces `ink-900` #111113, `ink-800`) | Header, hero, footer, headings |
| Mega Pink | #FF2B83 | `pink-400` | Logo, accents, graphics, icons, large text, any text on black |
| Light Grey | #F2F2F2 | `mist` | Alternate section backgrounds |
| Pure White | #FFFFFF | `white` | Page background, text on black |

The guideline's usage ratio is about 60% black, 30% pink and 10% grey/white.

**Accessibility:** Mega Pink on white is only 3.5:1, below the WCAG AA minimum for normal text. So:

- for body-size pink text on white or grey, use `pink-700` #C8005F (5.8:1) or `pink-800` #A3004E;
- put white text (primary buttons) on `pink-600` #E0006F (4.8:1);
- pink on black is fine (5.9:1).

## Typography

Montserrat (variable font, ExtraBold/Bold/SemiBold/Regular), self-hosted; no Google Fonts requests.

- **Website:** `@fontsource-variable/montserrat`, bundled by Vite.
- **InspireONE and error pages:** `public/fonts/montserrat/` (SIL Open Font License, `OFL.txt`).
- **Emails:** use the Montserrat font stack and fall back to the reader's system fonts.

## Logo

| File / component | Variation |
|---|---|
| `BrandLogo.vue` | Mark beside the original lettering (letter-spaced MEGA INSPIRE, SemiBold); header uses `size="md"` without the pillars line, footer `size="lg"` with it. Shows the logo uploaded in *Settings → Branding* if there is one |
| `BrandMark.vue` | Mi mark: `tone="light"` (black), `dark` (white, for black backgrounds) or `mono` (all white, for pink backgrounds) |
| `public/images/brand/logo-primary*.svg` | The original logo: mark, letter-spaced MEGA INSPIRE (Montserrat SemiBold) and the pillars line; black or reverse |
| `public/images/brand/logo-stacked*.svg` | The original logo without the pillars line |
| `public/images/brand/logo-horizontal*.svg` | Mark beside the original lettering: primary, reverse (dark), single colour (pink background); used by InspireONE and error pages |
| `public/images/brand/logo-mark*.svg`, `logo-mark-512.png` | Mark only; the PNG is the logo given to search engines |
| `public/favicon.svg`, `public/apple-touch-icon.png` | Browser and home-screen icons of the public site |

### InspireONE

InspireONE (the staff system) has its own logo in the same brand: an open ring like the Mi mark, and a pink "i" that is
also the **1** of ONE. The name is set in Montserrat, *Inspire* SemiBold and *ONE* ExtraBold.

| File (`public/images/brand/`) | Use |
|---|---|
| `inspireone.svg`, `inspireone-reverse.svg` | Symbol and name, for light and dark backgrounds (login page, menu) |
| `inspireone-mark.svg` | Symbol only, for light backgrounds |
| `inspireone-favicon.svg` | Browser tab |
| `inspireone-icon.svg`, `inspireone-icon-{180,192,512}.png` | App icon when InspireONE is added to a phone's home screen |

The PNG files are `inspireone-icon.svg` rendered at that size; render them again if the symbol changes. Use the Mega
Inspire logo, not this one, on anything customers see.

The SVG files have their text converted to outlines, so they look the same without the font installed.

The mark is **vector-traced from the original logo** (`docs/brand/original-logo.jpg`), and the wordmark is reset in
Montserrat at the measured weight, size and letter spacing. To regenerate after a change:

```bash
python3 scripts/brand/trace_mark.py    # original-logo.jpg → resources/js/lib/brandMark.js
python3 scripts/brand/build_logos.py   # → public/images/brand/*.svg, favicon
```

If the designer later supplies native vector artwork (SVG/AI/EPS), prefer it over the trace and keep the same file
names. `docs/brand/` also holds the Brand Identity Guideline image for reference.

Clear space: keep space equal to the height of the "i" dot around the logo. Minimum size: 120 px wide on screen.

## Graphic elements

`BrandStripes.vue` draws the guideline's graphic elements. They are used in the page headers, the CTA sections and
the footer, and the hero repeats the same bands at full size.

- `variant="stripe"`: the main stripe, two slanted bars in black and pink;
- `variant="corner"`: the corner shape, layered bands in a bottom-right corner.

The footer carries the slogan *Inspiring People, Creating Impact.* The pillars are always written in this order: Events · Entertainment · Education (Mega Inspire's preference;
the guideline image and the original logo list them the other way round).
