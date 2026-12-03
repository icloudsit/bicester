# Bicester Windows and Doors deployment package

This repository contains the built static site and a PHP enquiry endpoint. It is prepared for a **staging** deployment first.

## Important

Do not deploy this over the live WordPress `public_html` yet. The existing site has URLs that are not preserved by this build, including `/contact-us/`, `/double-glazing-windows/`, `/upvc-french-doors/` and several product pages. Replacing it without a URL map, redirects and a tested backup would break existing links.

The build is intentionally `noindex,nofollow` and `robots.txt` disallows crawling. The `.htaccess` also sends `X-Robots-Tag: noindex, nofollow`. This is a staging guard, not a production setting.

## What is included

- `index.html` and the service, gallery, about and contact pages.
- `style.css` and `images/`.
- `api/enquiry.php`, which receives the form and sends to `info@bicesterwindowsanddoors.co.uk` using PHP `mail()`.
- `.htaccess`, which routes `/api/enquiry` to the PHP endpoint, forces HTTPS and adds security headers.
- `404.html`.
- `robots.txt` with staging disallow.

## Hostinger staging setup

1. Create a staging subdomain in Hostinger, for example `staging.bicesterwindowsanddoors.co.uk`.
2. Enable the free SSL certificate for that subdomain.
3. In hPanel, open **Advanced → GIT** and create a repository.
4. Connect the GitHub repository `icloudsit/bicester`, branch `main`.
5. Set the install path to the staging subdomain's `public_html`, not the live domain.
6. Deploy and open the staging URL.
7. Test every page, the quote form and a real test enquiry to `info@bicesterwindowsanddoors.co.uk`.
8. Check that `X-Robots-Tag` and `robots.txt` prevent indexing.

## Enquiry endpoint

The form posts to `/api/enquiry`. The `.htaccess` rewrite sends it to `api/enquiry.php`. The PHP endpoint:

- validates the required fields and consent;
- rejects line breaks in header fields and oversized requests;
- uses a honeypot;
- sends to `info@bicesterwindowsanddoors.co.uk`;
- returns a success page only when PHP `mail()` accepts the message;
- returns a clear failure if mail is unavailable.

Hostinger must allow PHP `mail()`. If it does not, the endpoint returns a failure rather than a false success. In that case, replace it with a Hostinger SMTP/PHPMailer adapter and test again.

## Production release

Only after staging approval and the URL/redirect/backup work:

1. Build with the production URL:
   ```powershell
   $env:SITE_URL='https://bicesterwindowsanddoors.co.uk'
   node projects/bicester-windows-and-doors/site-source/build.mjs
   ```
2. Copy the new build over this repository's static files.
3. Regenerate `robots.txt` and `sitemap.xml` from the production build.
4. Remove the `Header always set X-Robots-Tag "noindex, nofollow"` line from `.htaccess`.
5. Verify canonical URLs, sitemap, robots and the form.
6. Take a full backup of the existing WordPress files and database.
7. Deploy to the live domain only with explicit approval.
8. Verify the live site and keep the previous deployment available for rollback.

## Rollback

Hostinger Git deployment can redeploy the previous commit. For the existing WordPress site, the real rollback is the tested file and database backup. Do not rely on Git alone for the old site.

## Security

No SMTP passwords, `.env` files, private run records or customer enquiries are included in this repository. The PHP endpoint does not store enquiry messages on the server.
