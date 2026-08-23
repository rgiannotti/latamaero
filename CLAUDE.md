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
| Served site | `*.html`, `es/*.html`, `assets/`, `ds/` | What visitors get. 18 generated pages. |
| Canvas source | `_canvas/*.dc.html` + `_canvas/support.js` | Original design artboards, still openable in the canvas. |
| Generator | `tools/build.py` | Converts the canvas layer into the served layer. |

`python3 tools/build.py` **overwrites all 18 HTML files** from `_canvas/`. Any hand-edit to the generated
HTML is lost. So:

- Content or one-off markup change → edit the `.html` directly, **and its counterpart in the other
  language**. Do not re-run the generator afterwards.
- Nav, footer, `<head>`, or anything repeated across all pages → edit `tools/build.py` (`nav_html`,
  `footer_html`, the `head` template in `build_page`) and regenerate.

If the two layers have already diverged through hand-editing, treat `tools/build.py` as historical and
work in the HTML only.

## Page and URL map

**English is the default language and lives at the root**; Spanish is under `es/`. That is the whole
mechanism — no redirect, no JS, no cookie. `hreflang x-default` points at the English URL. Each page
carries its own `<title>`, meta description, `canonical` and reciprocal `hreflang`. The header ES/EN
control links to the counterpart page.

In `tools/build.py` this is one line: `depth = "" if lang == "en" else "../"`, plus the output path
in `build_page`. Flipping the default back would mean flipping both, the `other`/`url_*` pairs, the
x-default argument, and `$back` in `send.php`.

| Canvas artboard | English (root) | Spanish |
| --- | --- | --- |
| `Inicio` | `index.html` | `es/index.html` |
| `QuienesSomos` | `about-us.html` | `es/quienes-somos.html` |
| `Soluciones` | `solutions.html` | `es/soluciones.html` |
| `MonetizacionEspacioAereo` | `airspace-monetization.html` | `es/monetizacion-espacio-aereo.html` |
| `TecnologiaAeroportuaria` | `airport-technology.html` | `es/tecnologia-aeroportuaria.html` |
| `SistemasEquipaje` | `baggage-handling.html` | `es/sistemas-equipaje.html` |
| `ServiciosEnTierra` | `ground-handling.html` | `es/servicios-en-tierra.html` |
| `PorQueElegirnos` | `why-us.html` | `es/por-que-elegirnos.html` |
| `Contacto` | `contact.html` | `es/contacto.html` |

Regenerating does not delete pages from a previous layout — if the structure changes, remove the
stale HTML by hand first.

`BASE_URL` in `tools/build.py` (`https://www.latamaeroservices.com`) feeds the absolute URLs in
`canonical`, `hreflang`, `og:url`, `sitemap.xml` and `robots.txt`. Change it there and regenerate, or
edit those by hand. Note the mismatch: the contact address is `info@latamaero.ae` while `BASE_URL`
still says `latamaeroservices.com` — unconfirmed which domain the site will actually run on.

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
CloudFront URLs. **They are placeholders meant to be replaced with real photography.** Several still
contain garbled AI lettering (control-tower facade signage, flight-board rows, aircraft livery); the
worst offenders on the hero and the control tower were removed by cropping and by reconstructing the
sky. `tools/build.py` still maps the original CloudFront URLs to local filenames via the `IMAGES` dict,
so the canvas sources keep their remote URLs.

## Content source of truth

`doc-content.txt` is the approved bilingual copy deck (exported from `uploads/*.docx`). Take page copy
from it verbatim rather than writing new marketing text. It also carries:

- §0 — site map, tone rules, and an explicit ban on publishing commercial-proposal confidentials
  (revenue-share percentages, banking structures, contract terms) and on naming third-party vendor brands.
- §9 — per-page ES/EN `<title>` and meta description strings, for the five pages it covers. The other
  four pages' metadata lives in the `META` dict in `tools/build.py`.
- §10 — the canonical CloudFront URLs for the reference photography.

Tone is institutional and technical (ICAO/OACI and IATA compliance, "socio estratégico"), never
aggressive sales language.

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
