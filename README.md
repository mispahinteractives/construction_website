# CRR Enterprises — Construction Company Website

A premium, fully responsive construction company website with a working admin dashboard.
Built with **PHP 8 + MySQL/MariaDB**, plain **HTML5, CSS3 and JavaScript** (no frameworks, no build step).

## Single-page website

The whole public site is one page, `index.php`. The menu scrolls to each section:

| Section | Anchor |
|---|---|
| Home: headline, intro picture, key numbers | `#home` |
| About Us: intro, vision &amp; mission, founder, why choose us | `#about` |
| Services: image cards with key points ("Get a quote" pre-selects the service) | `#services` |
| How we work: four simple steps | `#process` |
| Projects: category/status filter, load more; each project opens a pop-up with its gallery, details and before/after slider | `#projects` (`?project=slug` opens one directly) |
| Contact: validated form, map, WhatsApp, details | `#contact` |

Small construction illustrations (`assets/images/illustrations/`) are scattered in the side
margins of each section with a random size, tilt and position on every visit (`scatter_art()`
in `includes/partials.php`). They are hidden on phones.

`contact.php` only receives the contact form. The old addresses `about.php`, `services.php`,
`projects.php` and `project.php?slug=…` redirect to the matching section. The admin dashboard
is at `admin/`.

### Static `index.html`

`index.html` is a static copy of the page. Open it directly in a browser, or upload it with the
`assets/` and `uploads/` folders to any plain HTML host. Its contact form opens the visitor's
e-mail app, because there is no PHP to save enquiries. It is a snapshot: after changing content in
the admin dashboard, regenerate it (XAMPP must be running):

    /Applications/XAMPP/bin/php tools/export-html.php

On the PHP server, `index.php` is still served first and works as before.

## Admin dashboard (`/admin/`)

- Secure login (hashed passwords, rate-limited attempts, session timeout, CSRF protection)
- Add / edit / delete projects, choose category (or create one), status, location, type, etc.
- Upload multiple photos at once (drag & drop), plus **before** and **after** photos
- Reorder images by dragging, set captions, choose the cover image, delete images
- Gallery manager: browse all images, filter, bulk edit/delete, upload to any project
- Manage services (image, icon, text, features, order, visibility)
- View contact enquiries, mark read/unread, reply by e-mail/WhatsApp, export CSV
- Change name, e-mail and password under **Account**

## Local setup (XAMPP)

1. Place the folder in `htdocs` and start Apache + MySQL.
2. Open `http://localhost/<folder>/install/` and create the admin account
   (or run `php install/index.php --email=you@example.com --password='…'`).
3. Make sure `uploads/` is writable by the web server (`chmod 775` or `777` on local XAMPP).
4. Sign in at `http://localhost/<folder>/admin/`.

The installer locks itself afterwards (`install/.installed`).

## Configuration

Edit `includes/config.php`, or better, create `includes/config.local.php` returning only the keys
you want to override (keep secrets there):

```php
<?php
return [
    'db' => ['name' => 'crr_enterprises', 'user' => 'crr', 'pass' => 'secret'],
    'company' => [
        'phone' => '+91 98765 43210', 'phone_href' => '+919876543210', 'whatsapp' => '919876543210',
        'email' => 'info@yourdomain.com', 'address' => 'Your office address', 'map_query' => 'Your office address',
        'founded' => 2010,
    ],
];
```

**Company details to update before going live:** phone, WhatsApp number, e-mail, address, map location,
founding year, statistics and social links (all under `company`). The founder (J. Regan Jones Arnold) is set
under `company.founder`; add a portrait as `assets/images/team/founder.jpg` and set `photo` to show it instead
of the initials. Instagram is linked; other social icons appear only when a link is filled in.

### Logo

The company logo is `assets/images/logo-original.jpg`. Two transparent versions were made from it:
`logo.png` (dark, for light backgrounds) and `logo-white.png` (white, for the dark header, footer and admin
sidebar). The header switches between them automatically when it turns white on scroll. The favicon
(`favicon.png`) is the gold monogram on charcoal.

The original file is only 150 × 150 px, so for the sharpest result on high-resolution screens replace
`logo.png` / `logo-white.png` with a larger PNG (or SVG) export of the logo — same names, transparent
background. Paths are set in `includes/config.php` (`logo_image`, `logo_image_light`).

## Image storage & optimization

Every upload is validated (type, size, real image check), auto-rotated, re-encoded (strips EXIF and any
hidden payloads) and saved as a large version (max 1920 px) plus a thumbnail (720 px) as progressive JPEG
(WebP when the server's GD supports it). The admin browser also downscales very large photos before upload.

- **Local (default):** files go to `/uploads` (script execution is blocked there).
- **Cloud (Cloudinary):** set the environment variable
  `CLOUDINARY_URL=cloudinary://API_KEY:API_SECRET@CLOUD_NAME` (or fill `storage.cloudinary` and set
  `storage.driver` to `cloudinary`). New uploads then go to Cloudinary's CDN with automatic format/quality.

Images and project data persist in the database and storage — nothing is lost on redeploy as long as the
database and `uploads/` folder (or Cloudinary) are kept.

## Production checklist

- Use a dedicated MySQL user with a strong password (`config.local.php`).
- Serve over HTTPS (session cookies become `Secure` automatically).
- Set `base_url` in config to your domain.
- Optionally enable e-mail notifications for new enquiries (`mail.notify`).
- Replace sample projects/services with real ones from the dashboard (sample images live in
  `assets/images/samples` and are never deleted from disk).

## Structure

```
admin/            dashboard pages (_init.php = auth + layout)
assets/css        style.css (site), admin.css
assets/js         main.js (site), admin.js
assets/images     samples, team photos, favicon
includes/         config, bootstrap, db, helpers, storage, icons, partials, header/footer
install/          installer, schema.sql, sample content
uploads/          uploaded images (local storage)
```
