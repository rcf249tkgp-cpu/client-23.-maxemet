# Maxmet – WordPress theme

The static site in `public/` packaged as a minimal WordPress theme. It looks and works the same: one page, Swedish (`/`) and Finnish (`/?lang=fi`), the same quote form, gallery, lightbox and 404 page. No plugins needed.

```
wordpress-theme/
  dist/maxmet-site.zip     ← upload this in WordPress (1.76 MB, fits a 2 MB upload limit)
  build-photos.py          rebuilds the photos + share image small enough for the zip (not in the zip)
  maxmet-site/             the theme's source (the zip is this folder)
    style.css              theme header (name, version)
    functions.php          loads the CSS/JS and inc/*
    front-page.php         the page (converted 1:1 from public/index.html)
    404.php                "page not found" (from public/404.html)
    index.php              fallback → same page
    inc/images.php         photos: built-in defaults + Media Library choices
    inc/photo-sizes.php    pixel widths of the built-in photos (written by build-photos.py)
    inc/customizer.php     Appearance → Customize: "Maxmet: Photos", "Maxmet: Quote form"
    inc/quote-form.php     the form handler (wp_mail, reply-to, honeypot)
    inc/site.php           clean <head>, security headers, robots.txt, /sitemap.xml, redirects
    assets/                css, js (i18n.js = all text), fonts (Manrope), img (logo, favicon, photos)
```

## Install

1. **Check the upload limit.** In WordPress go to **Media → Add New Media File**. The page says "Maximum upload file size". The zip is 1.76 MB, so a **2 MB** limit is enough.
2. **Download** `dist/maxmet-site.zip`. Keep it as a zip. On a Mac, Safari may unzip it automatically. If you get a folder instead of a zip, download it with Chrome/Firefox, or right-click the folder → Compress.
3. **Upload:** **Appearance → Themes → Add Theme → Upload Theme → Choose File** → `maxmet-site.zip` → **Install Now**. The current theme stays active until you activate this one.

## Preview before activating

On the "Theme installed successfully" page, click **Live Preview**. Or go to **Appearance → Themes**, hover over **Maxmet** and click **Live Preview**.

- The right side shows the real site with the new theme, and visitors can't see it yet. Click around, switch FI | SV, and open the quote form. The icons at the bottom left switch between desktop, tablet and mobile.
- To try photos, open **Maxmet: Photos** (see below).
- **Close with the X** (top left) to leave without changing anything. **Activate & Publish** makes it live.

## Test the form

The form also works inside Live Preview, so you can test it before activating:

1. In Live Preview, click **Begär offert**, fill in the form with your own email address, and send. You should see "Tack för din förfrågan!".
2. Check **haukerudmartin@gmail.com**, including the **Spam** folder. The subject is "Offertförfrågan via maxmet.fi – <name>" ("Tarjouspyyntö maxmet.fi-sivustolta – …" when sent from the FI version).
3. Click **Reply** in Gmail. It should be addressed to the email you typed in the form (reply-to).
4. Repeat in Finnish (switch to FI first).
5. After activating, test once more on the real site in a private/incognito window (logged out).

If you see "Något gick fel…", WordPress could not send the email. That is a hosting mail setting, not the theme. Ask the host, or install an SMTP plugin (e.g. WP Mail SMTP). The theme uses plain `wp_mail`, so an SMTP plugin works with it automatically.

Spam protection: the form has a hidden honeypot field. Bots that fill it get a normal "thank you" answer, but no email is sent.

### Change the recipient (e.g. to info@maxmet.fi)

**Appearance → Customize → Maxmet: Quote form → Send quote requests to** → **Publish**. The default is set in `functions.php` (`MAXMET_DEFAULT_QUOTE_TO`).

## Change photos

**Appearance → Customize → Maxmet: Photos**:
- **Hero photo** and **About photo**: **Select image** → choose or upload in the Media Library → **Choose image**. **Remove** returns to the built-in photo. **Focal point** (e.g. `50% 30%`) keeps part of the photo visible when it is cropped.
- **Gallery photos**: **Choose gallery photos** → click the photos → **Create a new gallery** → drag to reorder → **Insert gallery**. Click it again to add, remove or reorder (**Update gallery**). **Use the built-in photos** goes back to the 14 original photos.
- Text for each photo: in **Media → Library**, the photo's **Alt text** is used on the Swedish page and its **Caption** on the Finnish page. If one is empty, the other is used for both.
- Click **Publish** to make the changes live.

## Good to know

- Other WordPress URLs (old pages, posts, categories) redirect to the front page. Unknown URLs show the branded 404 page. wp-admin works as usual.
- The admin bar is hidden on the site itself, so it looks the same logged in and logged out.
- `robots.txt` points to `/sitemap.xml`, which lists the SV and FI URLs. WordPress's own `wp-sitemap.xml` is turned off.
- **Settings → Reading → "Discourage search engines"** must be unticked for Google to index the site.
- If an SEO plugin (Yoast, Rank Math…) is active, it may add a second canonical/Open Graph tag; the theme already writes these. If a caching plugin is active, clear its cache after activating.
- Fonts and photos are served from the theme itself (no Google Fonts or Unsplash requests). The built-in photos are WebP: hero 640/1920 px, about 640/1280 px, gallery 600 px (grid) and 1200 px (lightbox, long side), quality 76–78.
- One fix compared with the static site: the lightbox now fits the whole photo and its caption on screen (on the static site, tall photos run off the bottom on desktop).

## Updating the theme later

Change the files in `maxmet-site/`, raise `Version` in `style.css`, then rebuild the zip (keep it under 2 MB):

```bash
cd wordpress-theme && rm -f dist/maxmet-site.zip && zip -qr -9 -X dist/maxmet-site.zip maxmet-site && ls -l dist/maxmet-site.zip
```

To regenerate the built-in photos (e.g. other sizes or quality), edit the settings at the top of `build-photos.py` and run `python3 wordpress-theme/build-photos.py` (needs Pillow). Add your own photos in Customize instead; they don't count against the zip size.

Upload it the same way. WordPress asks **Replace active with uploaded**. Photos and settings chosen in Customize are kept.

Text is still edited in `assets/js/i18n.js` (Swedish is also in `front-page.php`), as in the static site.
