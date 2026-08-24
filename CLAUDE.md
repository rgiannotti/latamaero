# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

The corporate website for **Latam Aero Services (LAS)**, an aviation-solutions company serving Latin
American governments, civil aviation authorities, airports and airlines. Bilingual ES/EN, fully static:
plain HTML, two stylesheets and one JS file. No framework, no package.json, no build step required to
serve it, no test suite.

It began as a **Claude Design canvas** (`.dc.html` artboards rendered by the `dc-runtime`). Those sources
are preserved in `_canvas/` and are no longer what gets served — see *Two-layer setup* below.

## Running it

Links and assets are relative, so opening `index.html` works. To match production path behaviour:

```bash
python3 -m http.server 8000     # http://localhost:8000/
```

Deployment is a plain upload of the repo root. `_canvas/`, `_ds/`, `uploads/`, `tools/` and
`doc-content.txt` are working material and do not need to ship.

## Two-layer setup — read before editing

| Layer | Path | Role |
| --- | --- | --- |
| Served site | `*.html`, `es/*.html`, `assets/`, `ds/` | What visitors get. 16 hand-maintained pages. |
| Canvas source | `_canvas/*.dc.html` + `_canvas/support.js` | **Historical.** The original design artboards, describing the retired four-vertical layout. |
| Generator | `tools/build.py` | **Historical.** Do not run it. |

**The two layers have diverged and the served HTML is now the only source of truth.** The August 2026
restructure (four verticals → three service categories, removal of the confidential airspace-monetization
line) was applied directly to the HTML. `_canvas/` and `tools/build.py` still describe the old nine-page,
four-vertical site; running `python3 tools/build.py` would resurrect the deleted pages, the ICAO/IATA
compliance claims and the NavPass statistics. So:

- Any change → edit the `.html` directly, **and its counterpart in the other language**.
- Nav, footer or `<head>` changes repeat across 16 files; script them rather than editing by hand, and
  verify the ES and EN copies afterwards.
- `sitemap.xml` is likewise maintained by hand now.

## Page and URL map

**English is the default language and lives at the root**; Spanish is under `es/`. That is the whole
mechanism — no redirect, no JS, no cookie. `hreflang x-default` points at the English URL. Each page
carries its own `<title>`, meta description, `canonical` and reciprocal `hreflang`. The header ES/EN
control links to the counterpart page.

Flipping the default back would mean flipping every `canonical`/`hreflang` pair, the x-default
target, the relative `../` prefixes and `$back` in `send.php`.

| Page | English (root) | Spanish |
| --- | --- | --- |
| Home | `index.html` | `es/index.html` |
| About Us | `about-us.html` | `es/quienes-somos.html` |
| Solutions | `solutions.html` | `es/soluciones.html` |
| Airport Operations | `airport-operations.html` | `es/operaciones-aeroportuarias.html` |
| Airside Operations | `airside-operations.html` | `es/operaciones-lado-aire.html` |
| Aero Systems | `aero-systems.html` | `es/sistemas-aeronauticos.html` |
| Why Us | `why-us.html` | `es/por-que-elegirnos.html` |
| Contact | `contact.html` | `es/contacto.html` |

Retired in the August 2026 restructure, and **not to be reinstated**: `airspace-monetization.html`,
`airport-technology.html`, `baggage-handling.html`, `ground-handling.html` and their `es/`
counterparts. No redirects exist for them; add them to `.htaccess` if the old URLs were ever indexed.

The absolute URLs in `canonical`, `hreflang`, `og:url`, `sitemap.xml` and `robots.txt` all hardcode
`https://latamaero.ae` — the confirmed production domain, matching the `info@latamaero.ae` contact
address and the `mail.latamaero.ae` SMTP host. They are edited by hand.

**Canonical host is the apex, not `www`.** Both `latamaero.ae` and `www.latamaero.ae` answer on the
server, so `.htaccess` 301s `www` to the apex to stop the two serving duplicate content. If the site is
ever meant to live at `www`, that redirect and all 16 pages' absolute URLs have to flip together.

## CSS layers

Three stylesheets, in cascade order:

1. `ds/styles.css` — the design system. Brand-retuned copy of the "Industry" system vendored in
   `_ds/industry-f514af2a-6a1f-4c64-b2b1-0b64ec0f4288/` (same tokens and classes, LAS values: navy
   `--color-accent: #1c3560`, gold `--color-accent-2: #e8a33d`). `_ds/` is reference only — readme,
   foundations, component examples. Nothing links to it. Edit `ds/styles.css`.
2. `assets/css/site.css` — everything the canvas used to resolve at runtime: shared header and footer,
   contact form, and the responsive layer.
3. `assets/css/hover.css` — **generated**, do not edit. The artboards expressed hover states as a
   non-standard `style-hover` attribute; the generator turns each distinct declaration into a `.hvN`
   class with a `:hover, :focus-visible` rule.

### Why inline styles are everywhere

Page bodies come from the artboards, which style every element with an inline `style` attribute. Two
consequences:

- Media queries cannot override inline styles, so the responsive grid collapse in `site.css` uses
  attribute selectors with `!important` (`main [style*="repeat(4, 1fr)"] { … !important }`). Keep the
  literal spacing (`repeat(4, 1fr)`) intact when editing inline grids or the selector stops matching.
- Fluid type and spacing are baked in instead: the generator rewrites inline `font-size` ≥ 30px and
  padding values ≥ 56px into `clamp(…)` that hits the floor at a 375px viewport and the original value
  at 1180px.

### Visual grammar

Inherited from Industry, preserve it:

- Blueprint framing — `class="blueprint"` plus four `<i class="corner tl|tr|bl|br">` children on cards,
  framed figures and the primary CTA. Square corners, hairline borders, `+` registration marks.
- Barlow Condensed headings over Barlow body (`var(--font-heading)` / `var(--font-body)`).
- Icons are inline Lucide-style SVG at `stroke-width="1.5"`, stroked `var(--color-accent-2-600)`.
- Dark bands (header, stat strips, CTA sections, footer) hardcode `#011a3a` with `#e8a33d` gold and
  white reversed type — deliberate and consistent. Match it rather than substituting a token navy.
  Elsewhere prefer the tokens.

## JS

`assets/js/site.js`, one IIFE, two jobs: the header menu below 980px (burger, Escape, outside-click,
resize) and submitting the contact form to `send.php` via fetch. With JS off the form still works —
plain POST, and `send.php` renders a confirmation page.

## Contact form backend

The one non-static part of the site. PHP, no Composer, no vendored libraries.

| File | Role |
| --- | --- |
| `send.php` | Endpoint. Validation, honeypot, per-IP rate limit, JSON or HTML response. |
| `lib/smtp.php` | Minimal SMTP client — implicit TLS on 465, AUTH LOGIN, sockets + openssl only. |
| `lib/mail.php` | MIME assembly (multipart/alternative) and the HTML + text bodies. |
| `las-config.php` | SMTP credentials. **Gitignored.** Belongs one level above the web root. |
| `las-config.example.php` | Template for the above. |
| `.htaccess` | Denies `las-config*.php` and `/lib/` if they end up web-accessible. |

Two messages per submission: the internal notice to `to_email` with `Reply-To` set to the enquirer,
and an acknowledgement back to the enquirer with `Reply-To` set to `to_email`. Both are
multipart/alternative with a navy/gold table-based HTML part.

Config resolution order in `las_config()`: `../las-config.php`, then `./las-config.php`, then
`LAS_SMTP_*` environment variables. Rate limits live in `las_rate_ok()` — 5 sends/hour/IP, 3
acks/hour/IP — counted in JSON files under `storage` (default `sys_get_temp_dir()`).

Header injection is blocked by `las_strip_crlf()` on every value that reaches a header; all values
are `htmlspecialchars`'d into the HTML part. SMTP failures are logged with `error_log` and surface to
the visitor as a generic message.

Verified against the live server: TLS + `AUTH LOGIN` succeed on `mail.latamaero.ae:465` (Exim/cPanel).
PHP files lint clean on 8.2. Never commit `las-config.php`.

## Images

`assets/img/` holds JPG + WebP pairs at 1920px; pages reference them through `<picture>` with the WebP
first and the JPG as `src`. The first image of each page gets `fetchpriority="high"`, the rest
`loading="lazy"`.

These are the AI-generated reference images from §10 of `doc-content.txt`, downloaded from the original
CloudFront URLs. **They are placeholders meant to be replaced with real photography.**

Garbled AI lettering was the recurring defect. Fixes applied so far, all retouched in place at 1920px
with the WebP pair regenerated:

- `hero-avion-atardecer` — worst offenders cropped out, sky reconstructed.
- `pantallas-fids` — every flight-board row was nonsense text. A gradient-masked Gaussian blur over the
  upper 80 % of the frame turns the boards into a shallow-depth-of-field background; no character is
  legible any more.
- `torre-control` — pseudo-CJK glyphs on the tower facade were cloned out with a strip of the same
  panel at the same height (preserving seams and texture), and the invented airline livery on the
  fuselage was replaced by cloned clean fuselage. Do NOT blur that livery instead: a blurred rectangle
  over the aircraft reads as censorship and looks worse than the defect.

Still open: the two aircraft tails in `torre-control` carry an invented pinwheel insignia — a shape,
not text, so it was left alone, but a real photograph would settle it.

Image generation via the `corporate-presentations` skill's `scripts/generate_image.py` is **not
currently available**: all three Nano Banana models return HTTP 429 with `limit: 0` for the free tier,
so the project behind `GEMINI_API_KEY` needs billing enabled before regeneration is possible.

`tools/build.py` still maps the original CloudFront URLs to local filenames via the `IMAGES` dict, so
the canvas sources keep their remote URLs.

## Content source of truth

`doc-content.txt` is the approved bilingual copy deck (exported from `uploads/*.docx`). Its structure
predates the August 2026 restructure, so it describes four verticals and one of them — airspace
monetization — must never be published. Take wording from it where it still maps onto the three current
categories; do not lift its page structure. It also carries:

- §0 — tone rules, and an explicit ban on publishing commercial-proposal confidentials (revenue-share
  percentages, banking structures, contract terms) and on naming third-party vendor brands.
- §9 — per-page ES/EN `<title>` and meta description strings for the retired page set. The live metadata
  is in each `.html` file.
- §10 — the canonical CloudFront URLs for the reference photography.

Tone is institutional and technical ("socio estratégico"), never aggressive sales language.

### Claims the site must not make

Set by the client's `Website Notes` (August 2026) and non-negotiable:

- **No ICAO/OACI or IATA compliance claims.** LAS is not registered with either body. Nothing may be
  described as ICAO-compliant, IATA-standard or IGOM-aligned — not the company, not its services, not
  the third-party equipment it would resupply. "Aligned with the industry's international best
  practices" is the approved substitute.
- **Nothing about airspace monetization, overflight fee recovery or NavPass.** The NavPass agreement is
  under strict confidentiality. The 360° visibility, 99 %+ accuracy and zero-upfront-investment figures
  belong to NavPass and cannot be presented as LAS's.
- **No claim of direct operational experience**, and no vendor brand names. LAS would source equipment
  and technology from leading aviation manufacturers; overstating the relationship gets noticed fast.
- **No borrowed copy or imagery from other companies' sites.** Photography is AI-generated for exactly
  this reason.

## Canvas layer details

Only relevant when working in `_canvas/`. Each artboard is `<x-dc>` + a `<helmet>` head block + two
`<sc-if value="{{ isEs }}">` / `{{ isEn }}` language branches + a trailing
`<script type="text/x-dc" data-dc-script>` holding a `DCLogic` subclass whose `renderVals()` returns
`{isEs, isEn, setEs, setEn}` from `localStorage['las-lang']`. `SiteNav.dc.html` and `SiteFooter.dc.html`
are shared components pulled in with `<dc-import name="…">`; `Inicio.dc.html` inlines its nav and footer
instead — an inconsistency the generator sidesteps by dropping both and emitting its own.

Serving `_canvas/` needs HTTP (`dc-import` fetches siblings) and a network connection (`support.js`
bootstraps React 18 + Babel from unpkg). `support.js` is generated upstream — never hand-edit it.

## Git

Remote is `git@github.com:rgiannotti/latamaero.git`. The repository still has **no commits** — everything
is untracked on `main`.
