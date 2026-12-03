# Bicester Windows and Doors deployment

This repository contains the production static site and PHP enquiry endpoint for `bicesterwindowsanddoors.co.uk`.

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
- PHP 8.3 lint passed.
- Local PHP endpoint tests: home 200, GET endpoint 405, invalid 400, honeypot 200, mail failure 502.
- File archive of the old WordPress `public_html` is stored outside the web root at `/domains/bicesterwindowsanddoors.co.uk/bicester-wordpress-public-html-2026-12-03.zip`.

## Rollback

The previous WordPress file archive is available through Hostinger File Manager. The database backup is held by the owner. Hostinger Git can redeploy a previous commit if needed.

## Post-deployment checks

- `https://bicesterwindowsanddoors.co.uk/` loads over HTTPS.
- `/contact-us/` redirects to `/contact/`.
- `/double-glazing-windows/` redirects to `/double-glazing/`.
- `/sitemap.xml` and `/robots.txt` are correct.
- A test enquiry reaches `info@bicesterwindowsanddoors.co.uk`.
- The live pages are not marked noindex.
