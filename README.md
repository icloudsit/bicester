# Bicester Windows and Doors deployment

This repository contains the production static site and PHP enquiry endpoint for `bicesterwindowsanddoors.co.uk`.

Deployments to `main` are published to Hostinger (`public_html`) by the live Git integration. Pushing to `main` changes the live website, so run `npm test`, `npm run check-deploy`, `node scripts/audit-bicester.mjs` and `php -l api/enquiry.php` before pushing.

## Deployment

- GitHub: `https://github.com/icloudsit/bicester.git`
- Branch: `main`
- Hostinger install path: the live domain's `public_html`
- The repository root contains `index.html`; Hostinger deploys the repository root directly.
- Generated from `projects/bicester-windows-and-doors/site-source/build-bicester.mjs` in the parent workspace. Do not edit generated HTML by hand; edit the generator and rebuild.

## Included

- 18 indexable pages: home, `/windows/`, `/upvc-windows/`, `/aluminium-windows/`, `/double-glazing/`, `/bay-windows/`, `/sash-and-flush-windows/`, `/double-glazing-repairs/`, `/doors/`, `/composite-doors/`, `/bifold-doors/`, `/patio-doors/`, `/french-doors/`, `/areas-we-cover/`, `/gallery/`, `/about/`, `/contact/` and `/privacy/`.
- Shared header, trust bar, footer, single deduped mobile menu and sticky mobile Call / WhatsApp / Free quote bar on every page, including `404.html` and `410.html`.
- `style.css`, `track.js`, `analytics-config.js`, images, logo, FENSA badge and Google review badge.
- `sitemap.xml` (18 URLs) and `robots.txt` allowing indexing.
- Per-page structured data: `HomeAndConstructionBusiness`, `Service` (on the 12 service pages), `FAQPage` (on the 17 pages with visible FAQs) and `BreadcrumbList`. No review or rating schema is used, because no rating count or score has been verified. Review cards on the home and about pages reproduce testimonials published by the parent company, Oxon Windows and Doors.
- `api/enquiry.php` for the quote form.
- `404.html` and `410.html`.
- Security headers, HTTPS redirect and CSP in `.htaccess`.

## Spam URL removal (410 Gone)

The old WordPress site was compromised with injected spam URLs ending in `-n-<digits>` plus injected `/reviews/product/<id>` URLs. `.htaccess` now has, before the host and HTTPS redirects:

```apache
RewriteRule (^|/)[^/]*-n-[0-9]+/?$ - [G,L,NC]
RewriteRule ^reviews(/|$) - [G,L,NC]
ErrorDocument 410 /410.html
```

Any path whose final segment ends in `-n-` plus digits (with or without a trailing slash), and any path under `/reviews/`, returns HTTP 410 Gone. Submit the worst offending URLs in Google Search Console > Removals if faster removal is needed, then let the 410 do the long-term work.

## Legacy URL redirects

The `.htaccess` redirects established routes including:

- `/contact-us/` to `/contact/`
- `/double-glazing-windows/` to `/double-glazing/`
- `/upvc-french-doors/` to `/french-doors/`
- `/upvc-sash-windows/` and `/flush-casement-windows/` to `/sash-and-flush-windows/`
- `/tilt-and-turn-upvc-window/` and `/tilt-and-turn-upvc-windows/` to `/upvc-windows/`
- `/upvc-fitters-bicester/` to `/upvc-windows/`
- `/upvc-front-doors/` to `/doors/`
- `/solidor-doors/` and `/spitfire-doors/` to `/composite-doors/`
- `/composite-windows/` to `/windows/`
- `/timber-doors/` to `/doors/`
- `/roof-lanterns/` to `/windows/`
- `/conservatories/` to `/`
- `/oxfordshire/` to `/about/`
- `/sitemap_index.xml`, `/page-sitemap1.xml` and `/wp-sitemap.xml` to `/sitemap.xml`

`/areas-we-cover/` was previously redirected to `/`; it is now a live indexable page and has no redirect. The redirect map is checked against the recorded live URL inventory in `../live-url-inventory.json` (captured from the public WordPress sitemap on 2026-12-03). All 21 recorded page URLs are either preserved unchanged or redirected to an existing page. That inventory is sitemap-derived: it is not proof of index status, and any route found by a later crawl must be added.

## Media from the old WordPress site

The static package does not include the old WordPress uploads. URLs under `/wp-content/uploads/` are a known open item and still return 404 on the live domain. An archive of the old `public_html` is held outside the web root at `/domains/bicesterwindowsanddoors.co.uk/bicester-wordpress-public-html-2026-12-03.zip`. Restoring media from that archive is an owner/hPanel action; do not assume the media URLs resolve until checked.

## Form endpoint

The contact form posts to `/api/enquiry`, which `.htaccess` rewrites to `api/enquiry.php`. The endpoint:

- accepts `POST` form submissions only (`GET` returns 405);
- rejects cross-origin submissions (403), non-form content types (415) and bodies over 20 KB (413);
- validates name, email, phone, postcode, service, message and consent; returns 400 with a list of errors otherwise;
- uses a hidden `website` honeypot: filled honeypots get a 200 thank-you page but no mail is sent and no `generate_lead` event is emitted;
- sends to `info@bicesterwindowsanddoors.co.uk` via PHP `mail()` with subject `[Bicester Quote] {Service} - {Postcode} - {Name}` (180-character cap) and `Reply-To` set to the enquirer;
- returns a noindex thank-you page with the reference and a `generate_lead` conversion event only when `mail()` accepts the message;
- returns 502 with phone, WhatsApp and email fallbacks when `mail()` fails.

No SMTP password is stored in this repository.

## Conversion tracking

- `analytics-config.js` sets `window.BWD_ANALYTICS = { ga4Id: '' }`. Add the GA4 measurement ID (format `G-XXXXXXXXXX`) here to activate Google Analytics 4. Until then, `track.js` still pushes events to `window.dataLayer` and dispatches `bwd:track` custom events, so nothing breaks and no GA request is made.
- Events: `click_to_call`, `click_to_email`, `click_whatsapp`, `click_quote_cta`, `quote_form_submit` and `generate_lead` (on the PHP thank-you page).
- CSP in `.htaccess` and `api/enquiry.php` allows `https://www.googletagmanager.com` for scripts and the Google Analytics / Tag Manager hosts for images and connections.

## Hostinger setup (if reconnecting Git)

1. In hPanel, open the live domain's dashboard.
2. Go to **Advanced → GIT** or use the GitHub action on the website card.
3. Connect `https://github.com/icloudsit/bicester.git`, branch `main`.
4. Set the install path to the live domain's `public_html`.
5. Deploy.

## Verified before this release was pushed

- `node projects/bicester-windows-and-doors/site-source/build-bicester.mjs`: built 18 pages, 18-URL sitemap, `robots.txt`, `.htaccess`, `404.html`, `410.html`; every title is 50–60 characters and every meta description 140–158 characters.
- `npm run check-deploy`: PASS. 21 recorded live URLs (6 preserved, 15 redirected), 18 redirect rules with no chains, 18 indexable pages matching 18 sitemap URLs, no noindex on indexable pages, all internal links and images resolve, `.htaccess` and endpoint guards present.
- `node scripts/audit-bicester.mjs`: PASS. 18 indexable pages, 18 sitemap URLs, 92 visible FAQs matching FAQPage schema, 12 Service schemas, 17 BreadcrumbList schemas, zero banned phrases or off-topic FAQs, sticky CTA and deduped mobile menu on every page, 410 rule ordered before host/HTTPS redirects. Two warnings: gallery H1 does not contain "Bicester", and the GA4 measurement ID is not set.
- `npm test`: 21 passed, 0 failed (includes static package checks and the `verify-live` checks, updated for 18 pages and the 410 probes).
- `php -l api/enquiry.php`: no syntax errors (PHP 8.3.37).
- Local PHP 8.3.37 built-in server probes: `/`, `/contact/`, `/sitemap.xml`, `/robots.txt`, `/areas-we-cover/`, `/double-glazing-repairs/` and `/sash-and-flush-windows/` returned 200; GET endpoint 405; JSON POST 415; cross-origin POST 403; oversized POST 413; invalid POST 400; honeypot POST 200; valid POST 502 because `mail()` is unavailable in the local Windows PHP environment.

NOT VERIFIED in the local environment and requiring a post-deploy check on the live host:

- Apache processing of the 410 `RewriteRule` and the 301 `RedirectMatch` rules.
- Live HTTP status codes, TLS, security headers and CSP behaviour.
- PHP `mail()` delivery to the `info@bicesterwindowsanddoors.co.uk` inbox (local valid POST returns 502 by design when `mail()` fails).
- Real browser rendering at 360/768/1440px and with JavaScript disabled.
- GA4 real-time events (awaiting the measurement ID).
- Server-root malware/file inspection (needs hPanel access; the old WordPress file archive is outside the web root).

## Rollback

The previous WordPress file archive is available through Hostinger File Manager. The database backup is held by the owner. Hostinger Git can redeploy a previous commit if needed.

The archive contains files only. Restoring it does not restore the WordPress database; the database backup is separate and has not been restore-tested.

## Post-deployment checks

- `https://bicesterwindowsanddoors.co.uk/` loads over HTTPS.
- `/contact-us/` redirects to `/contact/`; `/upvc-sash-windows/` redirects to `/sash-and-flush-windows/`.
- A spam-style URL ending `-n-<digits>` returns 410 Gone.
- `/sitemap.xml` lists 18 URLs including `/bay-windows/`, `/about/` and `/gallery/`; `/robots.txt` allows crawling.
- `/areas-we-cover/`, `/double-glazing-repairs/` and `/sash-and-flush-windows/` return 200.
- A test enquiry reaches `info@bicesterwindowsanddoors.co.uk` with the `[Bicester Quote]` subject.
- The live pages are not marked noindex.
- Any 404 or 5xx on a URL from `../live-url-inventory.json` is treated as a failed cutover.
