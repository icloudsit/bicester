# Bicester Windows and Doors deployment

This repository contains the production static site and PHP enquiry endpoint for `bicesterwindowsanddoors.co.uk`.

**Status: prepared, not deployed.** Publication to the live domain requires explicit owner approval of the exact package, the URL map and the rollback plan. No Hostinger deployment has been performed from this repository.

## Deployment

- GitHub: `https://github.com/icloudsit/bicester.git`
- Branch: `main`
- Hostinger install path: the live domain's `public_html`
- The repository root contains `index.html`; Hostinger should deploy the repository root directly.

## Included

- Home, windows, doors, gallery, about, contact and privacy pages.
- `style.css`, images, logo, FENSA badge and Google review badge.
- `sitemap.xml` and `robots.txt` allowing indexing.
- Legacy URL redirects in `.htaccess` for the existing WordPress routes.
- `api/enquiry.php` for the quote form.
- `404.html`.
- Security headers and HTTPS redirect in `.htaccess`.

## Legacy URL redirects

The `.htaccess` redirects established routes including:

- `/contact-us/` to `/contact/`
- `/double-glazing-windows/` to `/double-glazing/`
- `/upvc-french-doors/` to `/french-doors/`
- `/upvc-sash-windows/`, `/tilt-and-turn-upvc-window/`, `/flush-casement-windows/` and `/upvc-fitters-bicester/` to `/upvc-windows/`
- `/upvc-front-doors/` to `/doors/`
- `/solidor-doors/` and `/spitfire-doors/` to `/composite-doors/`
- `/composite-windows/` to `/windows/`
- `/timber-doors/` to `/doors/`
- `/roof-lanterns/` and `/conservatories/` to `/`
- `/oxfordshire/` to `/about/`
- Old sitemap URLs to `/sitemap.xml`

The redirect map is checked against the recorded live URL inventory in `../live-url-inventory.json` (captured from the public WordPress sitemap on 2026-12-03). All 21 recorded page URLs are either preserved unchanged or redirected to an existing page. That inventory is sitemap-derived: it is not proof of index status, and any route found by a later crawl must be added before publication.

## Media from the old WordPress site

The static package does not include the existing WordPress uploads. URLs such as `/wp-content/uploads/2026/11/example.webp` appear in the sitemap, in Google Images and possibly in external links. Before replacing the live site:

1. Keep the existing `public_html/wp-content/uploads/` directory in place, or copy it into the new web root.
2. Confirm a sample of old image URLs still returns 200 after deployment.
3. Do not delete `wp-content`, `wp-includes` or the old theme files until the uploads check has passed.

Otherwise those media URLs will start returning 404.

## Form endpoint

The form posts to `/api/enquiry`. `.htaccess` rewrites that to `api/enquiry.php`. The endpoint:

- validates fields, consent, sizes and header safety;
- uses a honeypot;
- sends to `info@bicesterwindowsanddoors.co.uk` via PHP `mail()`;
- returns success only when `mail()` accepts the message;
- returns a clear failure otherwise.

No SMTP password is stored in this repository.

## Hostinger setup

1. In hPanel, open the live domain's dashboard.
2. Go to **Advanced → GIT** or use the GitHub action on the website card.
3. Connect `https://github.com/icloudsit/bicester.git`, branch `main`.
4. Set the install path to the live domain's `public_html`.
5. Deploy.
6. Test the home page, service pages, legacy redirects, sitemap and form.

## Verified before deployment

- Production build generated canonical URLs, `robots.txt` allowing indexing and a 15-URL sitemap.
- `npm run check-deploy`: PASS. 21 recorded live URLs (6 preserved, 15 redirected), 18 redirect rules with no chains, 15 canonical pages matching 15 sitemap URLs, no noindex outside `404.html`, all internal links and images resolve, endpoint guards present.
- `npm test`: 18 passed, 0 failed, including the deployment-package checks.
- PHP 8.3 lint passed when the package was assembled. PHP is not on the current PATH, so lint was not re-run in the latest session.
- Local PHP endpoint tests: home 200, GET endpoint 405, invalid 400, honeypot 200, mail failure 502.
- File archive of the old WordPress `public_html` is stored outside the web root at `/domains/bicesterwindowsanddoors.co.uk/bicester-wordpress-public-html-2026-12-03.zip`.

Not verified: Apache processing of `.htaccess`, TLS, live status codes, PHP `mail()` delivery to the inbox, and restore from the archive. These need a test on the target host or an authorised staging copy.

## Rollback

The previous WordPress file archive is available through Hostinger File Manager. The database backup is held by the owner. Hostinger Git can redeploy a previous commit if needed.

The archive contains files only. Restoring it does not restore the WordPress database; the database backup is separate and has not been restore-tested.

## Post-deployment checks

- `https://bicesterwindowsanddoors.co.uk/` loads over HTTPS.
- `/contact-us/` redirects to `/contact/`.
- `/double-glazing-windows/` redirects to `/double-glazing/`.
- `/sitemap.xml` and `/robots.txt` are correct.
- A sample old media URL under `/wp-content/uploads/` still returns 200.
- A test enquiry reaches `info@bicesterwindowsanddoors.co.uk`.
- The live pages are not marked noindex.
- Any 404 or 5xx on a URL from `../live-url-inventory.json` is treated as a failed cutover.
