#!/usr/bin/env node
/* Checks that the site is fully translated (sv + fi). No dependencies.
   - every key exists in both dictionaries, none empty
   - every data-i18n / data-i18n-attr key used in the HTML exists
   - every image has alt text in both languages
   - flags visible text in index.html that has no translation key
   Exits with code 1 on any problem. Run: npm run check:i18n */
const fs = require('fs');
const path = require('path');
const root = path.join(__dirname, '..', 'public');
global.window = {};
require(path.join(root, 'js/i18n.js'));
require(path.join(root, 'js/images.js'));
const I18N = window.MAXMET_I18N, IMAGES = window.MAXMET_IMAGES, LANGS = ['sv', 'fi'];
const problems = [];

for (const a of LANGS) for (const b of LANGS) if (a !== b)
  for (const k of Object.keys(I18N[a])) if (!(k in I18N[b])) problems.push(`key "${k}" exists in ${a} but is missing in ${b}`);
for (const l of LANGS) for (const [k, v] of Object.entries(I18N[l])) if (!String(v).trim()) problems.push(`key "${k}" is empty in ${l}`);

const html = fs.readFileSync(path.join(root, 'index.html'), 'utf8');
const used = new Set();
for (const m of html.matchAll(/data-i18n="([^"]+)"/g)) used.add(m[1]);
for (const m of html.matchAll(/data-i18n-attr="([^"]+)"/g)) m[1].split(';').forEach(p => used.add(p.split(':')[1]));
for (const m of fs.readFileSync(path.join(root, 'js/main.js'), 'utf8').matchAll(/\bt\('([\w.]+)'\)/g)) used.add(m[1]);
for (const k of used) for (const l of LANGS) if (!(k in I18N[l])) problems.push(`"${k}" is used but missing in ${l}`);

const imgs = [IMAGES.hero, IMAGES.about, ...(IMAGES.gallery || [])].filter(Boolean);
imgs.forEach((img, i) => LANGS.forEach(l => { if (!img.alt || !img.alt[l]) problems.push(`image ${i} (${img.src}) has no ${l} alt text`); }));

// Visible text in <body> that is not inside an element with data-i18n
const body = html.slice(html.indexOf('<body'), html.lastIndexOf('</body>'))
  .replace(/<!--[\s\S]*?-->/g, '').replace(/<(script|style|svg)[\s\S]*?<\/\1>/g, '');
const allowed = /^(MAXMET|Maxmet|Niko Salmbal|040 738 8640|info@maxmet\.fi|3663632-6|2026|0[1-6]|[1-3]|FI|SV|\*|·|\(|\)|©|\.|© 2026|\(\+\d+\))$/;
const re = /<([a-z0-9]+)([^>]*)>([^<]+)</gi;
for (const m of body.matchAll(re)) {
  const text = m[3].replace(/\s+/g, ' ').trim();
  if (!text || allowed.test(text) || /data-i18n="/.test(m[2])) continue;
  problems.push(`untranslated text in index.html: <${m[1]}> "${text}"`);
}

if (problems.length) {
  console.error(`i18n check failed (${problems.length}):\n  - ` + problems.join('\n  - '));
  process.exit(1);
}
console.log(`i18n OK: ${Object.keys(I18N.sv).length} keys in sv + fi, ${used.size} used, ${imgs.length} images with sv + fi alt text.`);
