// Local end-to-end tests of the quote form against `wrangler dev` (port 8788).
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const BASE = 'http://127.0.0.1:8788';
const REPO = '/home/user/client-23.-maxemet';
const EMAIL_DIR = path.join(REPO, '.wrangler/tmp');
const OUT = process.argv[2];
fs.mkdirSync(OUT, { recursive: true });

const results = [];
const check = (name, ok, detail = '') => { results.push({ name, ok: !!ok, detail }); console.log((ok ? 'PASS ' : 'FAIL ') + name + (detail ? '  — ' + detail : '')); };

function listEml(dir = EMAIL_DIR, acc = []) {
  if (!fs.existsSync(dir)) return acc;
  for (const e of fs.readdirSync(dir, { withFileTypes: true })) {
    const p = path.join(dir, e.name);
    if (e.isDirectory()) listEml(p, acc); else if (p.endsWith('.eml')) acc.push(p);
  }
  return acc;
}
function parseEml(file) {
  const raw = fs.readFileSync(file, 'utf8');
  const [head, ...rest] = raw.split('\r\n\r\n');
  const headers = {};
  head.split('\r\n').forEach((l) => { const i = l.indexOf(':'); headers[l.slice(0, i).toLowerCase()] = l.slice(i + 1).trim(); });
  const decodeWord = (s) => s.replace(/=\?UTF-8\?B\?([^?]+)\?=/g, (_, b) => Buffer.from(b, 'base64').toString('utf8'));
  for (const k of Object.keys(headers)) headers[k] = decodeWord(headers[k]);
  const body = Buffer.from(rest.join('\r\n\r\n').replace(/\s+/g, ''), 'base64').toString('utf8').replace(/\r\n/g, '\n');
  return { raw, headers, body };
}
const post = (fields, headers = {}) => {
  const fd = new FormData();
  for (const [k, v] of Object.entries(fields)) fd.append(k, v);
  return fetch(BASE + '/api/quote', { method: 'POST', body: fd, headers: { Origin: BASE, ...headers } });
};

async function uiSend(browser, lang, data) {
  const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  await page.goto(BASE + (lang === 'fi' ? '/?lang=fi' : '/'));
  await page.locator('[data-quote][data-service]:visible').first().click();
  await page.waitForSelector('#quote-modal[open]');
  const preselected = await page.$eval('#f-type', (s) => s.value);
  // Empty submit → client-side validation message
  await page.click('#quote-form button[type="submit"]');
  const invalidMsg = await page.textContent('#quote-form .form-status');
  await page.screenshot({ path: `${OUT}/${lang}-1-validation.png` });
  await page.fill('#f-name', data.name);
  await page.fill('#quote-form [name="company"]', data.company);
  await page.fill('#quote-form [name="email"]', data.email);
  await page.fill('#quote-form [name="phone"]', data.phone);
  await page.fill('#quote-form [name="message"]', data.message);
  const projectType = await page.$eval('#f-type', (s) => s.value);
  await page.screenshot({ path: `${OUT}/${lang}-2-filled.png` });
  const before = new Set(listEml());
  const [resp] = await Promise.all([page.waitForResponse('**/api/quote'), page.click('#quote-form button[type="submit"]')]);
  await page.waitForSelector('#form-done:not([hidden])');
  const doneTitle = await page.textContent('.form-done-title');
  await page.screenshot({ path: `${OUT}/${lang}-3-success.png` });
  await page.waitForTimeout(500);
  const fresh = listEml().filter((f) => !before.has(f));
  await ctx.close();
  return { status: resp.status(), doneTitle, invalidMsg, preselected, projectType, emails: fresh };
}

(async () => {
  const browser = await chromium.launch();

  // ---- 1. Static site is still served by the Worker
  let r = await fetch(BASE + '/'); check('GET / → 200 (site served as before)', r.status === 200);
  r = await fetch(BASE + '/no-such-page'); const t404 = await r.text();
  check('Unknown URL → 404 page with 404 status', r.status === 404 && /<html/i.test(t404));
  r = await fetch(BASE + '/robots.txt'); check('GET /robots.txt → 200', r.status === 200);

  // ---- 2. SV + FI through the real form UI
  const cases = {
    sv: { name: 'Åsa Öberg', company: 'Bygg & Fönster Ab', email: 'asa.oberg@example.com', phone: '040 123 4567',
      message: 'Hej!\nVi behöver ett nytt räcke till terrassen, ca 12 m.\nKan ni komma och mäta nästa vecka?' },
    fi: { name: 'Jääskeläinen Päivi', company: 'Rakennus Oy', email: 'paivi.j@example.fi', phone: '+358 50 765 4321',
      message: 'Hei!\nTarvitsemme portaat ja kaiteet omakotitaloon.\nVoitteko antaa tarjouksen?' },
  };
  for (const lang of ['sv', 'fi']) {
    const d = cases[lang];
    const u = await uiSend(browser, lang, d);
    const L = lang.toUpperCase();
    check(`${L}: empty submit shows validation message`, !!u.invalidMsg.trim(), JSON.stringify(u.invalidMsg));
    check(`${L}: service button pre-selects project type`, !!u.preselected, JSON.stringify(u.preselected));
    check(`${L}: POST /api/quote → 200 and success view`, u.status === 200 && !!u.doneTitle, JSON.stringify(u.doneTitle));
    check(`${L}: exactly one email sent`, u.emails.length === 1, String(u.emails.length));
    if (!u.emails.length) continue;
    const m = parseEml(u.emails[0]);
    fs.copyFileSync(u.emails[0], `${OUT}/${lang}-email.eml`);
    fs.writeFileSync(`${OUT}/${lang}-email.txt`, Object.entries(m.headers).map(([k, v]) => k + ': ' + v).join('\n') + '\n\n' + m.body);
    check(`${L}: To = QUOTE_TO`, m.headers.to === '<test-recipient@example.com>', m.headers.to);
    check(`${L}: From = offert@forms.maxmet.fi`, m.headers.from.includes('<offert@forms.maxmet.fi>'), m.headers.from);
    check(`${L}: Reply-To = customer`, m.headers['reply-to'] === `${d.name} <${d.email}>`, m.headers['reply-to']);
    check(`${L}: Subject has name + company`, m.headers.subject === `Offertförfrågan: ${d.name}, ${d.company}`, m.headers.subject);
    const want = { Namn: d.name, 'Företag': d.company, 'E-post': d.email, Telefon: d.phone, 'Typ av projekt': u.projectType,
      'Språk på sidan': lang === 'fi' ? 'Finska' : 'Svenska' };
    for (const [k, v] of Object.entries(want)) check(`${L}: email field "${k}"`, new RegExp('^' + k + ':\\s+' + v.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '$', 'm').test(m.body), v);
    check(`${L}: email contains full message (line breaks kept)`, m.body.includes(d.message));
  }

  // ---- 3. Honeypot
  let before = listEml().length;
  r = await post({ name: 'Bot', email: 'bot@example.com', message: 'spam', _gotcha: 'http://spam.example' }, { 'CF-Connecting-IP': '10.0.0.1' });
  const hp = await r.json(); await new Promise((s) => setTimeout(s, 500));
  check('Honeypot filled → answers ok, sends nothing', r.status === 200 && hp.ok && listEml().length === before, `status ${r.status}, emails +${listEml().length - before}`);

  // ---- 4. Other server-side checks
  r = await post({ name: 'X', email: 'not-an-email', message: 'hi' }, { 'CF-Connecting-IP': '10.0.0.2' });
  check('Invalid email → 400', r.status === 400);
  r = await post({ name: '', email: 'a@example.com', message: 'hi' }, { 'CF-Connecting-IP': '10.0.0.2' });
  check('Missing name → 400', r.status === 400);
  r = await post({ name: 'X', email: 'a@example.com', message: 'x'.repeat(5001) }, { 'CF-Connecting-IP': '10.0.0.2' });
  check('Message over 5000 chars → 400', r.status === 400);
  r = await post({ name: 'X\r\nBcc: evil@example.com', email: 'a@example.com', message: 'hi' }, { 'CF-Connecting-IP': '10.0.0.3' });
  await new Promise((s) => setTimeout(s, 500));
  const inj = parseEml(listEml().sort((a, b) => fs.statSync(b).mtimeMs - fs.statSync(a).mtimeMs)[0]);
  check('Newline in name cannot add headers (no Bcc)', r.status === 200 && !/^bcc:/im.test(inj.raw.split('\r\n\r\n')[0]));
  r = await fetch(BASE + '/api/quote', { method: 'POST', body: new URLSearchParams({ name: 'X', email: 'a@example.com', message: 'hi' }), headers: { Origin: 'https://evil.example' } });
  check('Post from another site → 403', r.status === 403);
  r = await fetch(BASE + '/api/quote', { method: 'POST', body: new URLSearchParams({ name: 'X', email: 'a@example.com', message: 'hi' }) });
  check('Post without Origin → 403', r.status === 403);
  r = await fetch(BASE + '/api/quote'); check('GET /api/quote → 405', r.status === 405);

  // ---- 5. Rate limit: 5 per minute per IP
  const codes = [];
  for (let i = 0; i < 7; i++) {
    r = await post({ name: 'Rate ' + i, email: 'rate@example.com', message: 'test ' + i }, { 'CF-Connecting-IP': '10.9.9.9' });
    codes.push(r.status);
  }
  check('Rate limit: sends 1–5 OK, 6th and 7th → 429', codes.slice(0, 5).every((c) => c === 200) && codes[5] === 429 && codes[6] === 429, codes.join(','));
  r = await post({ name: 'Other IP', email: 'o@example.com', message: 'hi' }, { 'CF-Connecting-IP': '10.9.9.10' });
  check('Rate limit is per IP (another IP still OK)', r.status === 200);

  // ---- 6. Error message in the UI when the server answers 429 (rate limited), SV + FI
  for (const lang of ['sv', 'fi']) {
    const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, reducedMotion: 'reduce' });
    const page = await ctx.newPage();
    await page.goto(BASE + (lang === 'fi' ? '/?lang=fi' : '/'));
    await page.locator('[data-quote]:visible').first().click();
    await page.waitForSelector('#quote-modal[open]');
    await page.fill('#f-name', 'Test'); await page.fill('#quote-form [name="email"]', 't@example.com'); await page.fill('#quote-form [name="message"]', 'Test');
    let last = 200, n = 0;
    while (last !== 429 && n < 10) {
      const [resp] = await Promise.all([page.waitForResponse('**/api/quote'), page.click('#quote-form button[type="submit"]')]);
      last = resp.status(); n++;
      if (last === 200) { await page.click('#form-done button, #form-done [data-close]').catch(() => {}); await page.waitForTimeout(300);
        if (!(await page.$('#quote-modal[open]'))) { await page.locator('[data-quote]:visible').first().click(); }
        await page.fill('#f-name', 'Test'); await page.fill('#quote-form [name="email"]', 't@example.com'); await page.fill('#quote-form [name="message"]', 'Test'); }
    }
    await page.waitForTimeout(200);
    const msg = await page.textContent('#quote-form .form-status');
    await page.screenshot({ path: `${OUT}/${lang}-4-error-rate-limited.png` });
    check(`${lang.toUpperCase()}: UI shows error message when rate limited (after ${n} sends)`, last === 429 && msg.trim().length > 0, JSON.stringify(msg));
    await ctx.close();
    if (lang === 'sv') await new Promise((s) => setTimeout(s, 61000)); // let the browser's IP window reset
  }

  await browser.close();
  fs.writeFileSync(`${OUT}/results.json`, JSON.stringify(results, null, 2));
  const failed = results.filter((x) => !x.ok).length;
  console.log(`\n${results.length - failed}/${results.length} passed`);
  process.exit(failed ? 1 : 0);
})();
