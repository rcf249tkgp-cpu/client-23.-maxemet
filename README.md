# Maxmet – website

A one-page static site for Maxmet Ab / Maxmet Oy (metal workshop in Kyrkslätt / Kirkkonummi), in Swedish and Finnish.
It is plain HTML, CSS and JS with no build step and no framework.

```
public/                ← THE WEBSITE (this folder is what Cloudflare publishes)
  index.html           all markup (Swedish text is written in directly, so it works without JS and gets indexed)
  404.html             "page not found" page (SV/FI)
  css/style.css        all styles (mobile-first)
  js/images.js         ← EVERY PHOTO: slot, URL, alt text in SV/FI
  js/i18n.js           ← ALL TEXT in Swedish and Finnish
  js/main.js           language switch, image slots, gallery + lightbox, quote modal, floating call button, scroll fade-ins
  _headers             Cloudflare headers (security + caching)
  robots.txt, sitemap.xml, favicon.svg
wrangler.jsonc         Cloudflare Workers config (serves ./public as static assets, no build step)
package.json           shortcuts: npm run dev / npm run deploy (no dependencies to install)
README.md              this file (not published)
```

## Run locally

Use Cloudflare's own local server (`wrangler dev`), which applies `_headers` and the 404 page exactly like production:

```bash
npm run dev
```

Then open http://localhost:8788. Any static server works too:

```bash
python3 -m http.server 8000 --directory public
```

## Deploy to Cloudflare

The site runs as a **Cloudflare Worker with static assets** (Worker name `client-23--maxemet`). `wrangler.jsonc` tells Cloudflare to serve the `public/` folder as it is. There is no build step and nothing to install.

### Automatic deploys (current setup)

The Worker is connected to this GitHub repo through **Workers Builds**, and every push to the configured branch redeploys. The build settings in the Cloudflare dashboard (**Workers & Pages → client-23--maxemet → Settings → Build**) should be:
- **Build command:** empty.
- **Deploy command:** `npx wrangler deploy` (the default).
- **Root directory:** `/`.

The deploy uses `wrangler.jsonc`: the Worker script `src/worker.js` (quote form at `/api/quote`), the static site in `./public`, the `send_email` binding and the rate limiter (see "Quote form" below).

If you rename the Worker in the dashboard, change `name` here too. Otherwise the build fails with a name mismatch.

### Manual deploy from your computer

```bash
npx wrangler@4 login
```

```bash
npm run deploy
```

### Custom domain

Go to **Worker → Settings → Domains & Routes → Add → Custom domain**, e.g. `maxmet.fi` and `www.maxmet.fi`. Then replace the `https://maxmet.fi/` placeholders (see the table below) with the real domain.

### What Cloudflare will do (checked locally with `wrangler dev`)
- `/` serves the site. `/index.html` redirects to `/`, and `?lang=fi` works.
- Unknown URLs return a real **404** with the branded `404.html` page (`not_found_handling: "404-page"`), which is marked noindex.
- Security headers are added to every page: HSTS, nosniff, frame protection, Referrer-Policy, Permissions-Policy.
- CSS/JS are cached for 10 minutes. The file names have no version, so a short cache means changes show up right after a deploy.
- `README.md`, `wrangler.jsonc` and `package.json` are **not** published, because only `public/` is.

## Company and contact details (confirmed)

| | |
|---|---|
| Company | Maxmet Ab (Finnish pages: Maxmet Oy) – Aktiebolag / Osakeyhtiö |
| FO-nummer / Y-tunnus | 3663632-6 |
| Location | Kyrkslätt (SV) / Kirkkonummi (FI) – municipality only, **never publish a street address** |
| Founded | 2026 |
| Contact person | Niko Savunen |
| Phone | 040 738 8640 (`tel:+358407388640`) |
| Email | info@maxmet.fi |

They appear in `public/index.html` (header, hero, contact section, footer, JSON-LD), `public/404.html` (phone) and `public/js/i18n.js` (company name, company form, location label). To change the phone number everywhere:

```bash
grep -rn "358407388640\|040 738 8640" public/
```

## Still to fill in before launch (search for `TODO`)

| What | Where |
|---|---|
| Final service list | the services section in `public/index.html` + `services.*` keys in `public/js/i18n.js` |
| Form recipient | Worker secret `QUOTE_TO` in the Cloudflare dashboard (see "Quote form" below) |
| Domain (`https://maxmet.fi/` placeholder) | `public/index.html` head (canonical, hreflang, og:url, JSON-LD), `public/js/main.js` (`SITE_URL`), `public/robots.txt`, `public/sitemap.xml` |
| Photos | `public/js/images.js` (`TEMP` lines) and `og:image` in `public/index.html` |

## Languages

The site is in **Swedish (default, `/`) and Finnish (`/?lang=fi`)** only.

- The FI | SV switch sits in the header on every screen size. The links work without JavaScript; with JavaScript the page switches in place and remembers the choice.
- On a first visit, browsers set to Finnish get Finnish; everyone else gets Swedish.
- `<html lang>`, the title, the meta description, `canonical`, `og:url` and `og:locale` follow the language shown, so they match the `hreflang` tags in `index.html` and `sitemap.xml`.

### Quote form (pop-up)
The form lives in a modal (`#quote-modal` in `public/index.html`), not on the page. Fields: Namn*, Företag, E-post*, Telefon, Typ av projekt (select), Meddelande*. Every element with `data-quote` opens it; service rows also carry `data-service`, which pre-selects that service as "Typ av projekt" (never overriding a choice already made).
- **Sending:** the form posts to `/api/quote`. The Worker `src/worker.js` checks the fields and emails them through **Cloudflare Email Routing** (the `send_email` binding in `wrangler.jsonc`). The visitor sees the success view or an error message in the current language.
- **The email** comes from `offert@forms.maxmet.fi` (Email Routing is enabled on the subdomain `forms.maxmet.fi` only, so the MX records and inbox of `maxmet.fi` are untouched). It lists all fields, and **Reply-To is the customer's address**, so pressing Reply answers the customer.
- **Recipient = the Worker secret `QUOTE_TO`.** To change it: (1) Cloudflare → maxmet.fi → Email → Email Routing → Destination addresses → add the new address and click the link in the verification email; (2) Workers & Pages → client-23--maxemet → Settings → Variables and Secrets → edit `QUOTE_TO`. No code change or deploy needed. If `QUOTE_TO` is missing or not verified, the visitor sees the error message.
- **Spam protection:** a hidden honeypot field (`_gotcha`; if filled, the Worker answers OK but sends nothing), posts only from the site's own pages, length limits, and at most 5 sends per minute per IP (Cloudflare rate limiting).
- **File uploads are not offered.** The Worker only sends text.
- Phones: bottom sheet, closes with the X, a swipe down on its header, a tap on the dimmed background or Esc. Page scroll is locked and focus stays inside while it is open.

## Replacing photos

Open `public/js/images.js` and change the `src` of a slot. Each `// REPLACE WITH MAXMET PHOTO` line marks a stock photo that should be replaced.

- Use a full URL or a local file, e.g. put photos in `public/img/` and use `src: "img/railing-1.jpg"`.
- Any size or orientation works, phone photos included. Every frame has a fixed aspect ratio and crops with `object-fit: cover`.
- If an important part of a photo gets cropped away, add `position: "50% 30%"` to that slot (horizontal %, vertical %).
- The gallery takes any number of photos. Add or remove entries in the `gallery` array.
- Recommended size for local photos: about 2000 px wide for the hero and 1200–1600 px for the rest. Save as JPG or WebP at roughly 75–80 % quality.
- Remember to update the alt text (`sv`, `fi`).
- Also replace the share image (`og:image`) in `public/index.html` with a 1200×630 photo.

## Layout notes

- **Header:** logo, FI | SV, and light ring-style phone + menu buttons on phones; on desktop the nav, the number, one "Begär offert" button and FI | SV. It shrinks slightly on scroll.
- **Hero:** one primary button ("Begär offert") plus a plain "eller ring 040 738 8640" link; a small one-line info row (Kyrkslätt · Grundat 2026 · Företag & privat).
- **Services:** a compact list; each row opens the quote modal.
- **Gallery:** phones get a swipe row with every photo and a thin progress line; desktop gets an even 3-column grid (4:3) with the first 6 photos, captions on hover and "Visa fler bilder" for the rest.
- **Floating button (phones under 768px):** a small pill (phone icon + "Begär offert") bottom right, above the iPhone home bar. It appears after the hero and hides over the contact section and while the menu or modal is open.

## Editing text

All visible text lives in `public/js/i18n.js` (`sv` and `fi`, same keys in both). Swedish is also written directly in `public/index.html` for SEO and no-JS visitors, so when you change Swedish copy, update both places. Image alt texts are in `public/js/images.js`.

- `npm run check:i18n` fails if a key is missing or empty in either language, if the HTML uses a key that doesn't exist, if an image lacks sv/fi alt text, or if `index.html` contains visible text without a translation key. `npm run dev` and `npm run deploy` run it first.
- In the browser, a missing key is reported as a `[i18n] missing …` console warning instead of silently showing the other language.
- After changing CSS/JS, bump the `?v=` number on the `<link>`/`<script>` tags in `index.html` (and `404.html`) so browsers don't combine new HTML with cached old files.

## Quality checks (last run)

- **Lighthouse (mobile):** Performance 98, Accessibility 100, Best Practices 100, SEO 100. Layout shift 0.
- **Phone widths:** tested at 360, 390 and 430px plus 1280px desktop. No horizontal scroll; every tap target is at least 44px.
- **Form fields:** 48px tall with 16px text, so iOS doesn't zoom in; `type="email"` / `type="tel"` bring up the right keyboards.
- **Motion:** respects `prefers-reduced-motion`.
