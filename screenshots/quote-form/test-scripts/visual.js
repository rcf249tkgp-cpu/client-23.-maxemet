// Pixel-compare the page and the quote form: main (live, port 8790) vs quote-form branch (port 8788).
const { chromium } = require('playwright');
const fs = require('fs');
const { PNG } = require('pngjs');
const pixelmatch = require('pixelmatch');
const OUT = process.argv[2];
fs.mkdirSync(OUT, { recursive: true });
const SERVERS = { main: 'http://127.0.0.1:8790', branch: 'http://127.0.0.1:8788' };
const VIEWS = {
  desktop: { viewport: { width: 1440, height: 900 } },
  mobile: { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true },
};
const STATES = ['page-full', 'form-open', 'form-errors', 'form-bottom'];

async function shoot(browser, base, view, lang) {
  const ctx = await browser.newContext({ ...VIEWS[view], deviceScaleFactor: 1, reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  await page.goto(base + (lang === 'fi' ? '/?lang=fi' : '/'), { waitUntil: 'networkidle' });
  await page.addStyleTag({ content: '*,*::before,*::after{transition:none!important;animation:none!important;caret-color:transparent!important}' });
  await page.waitForTimeout(400);
  const shots = {};
  shots['page-full'] = await page.screenshot({ fullPage: true });
  await page.locator('[data-quote]:visible').first().click();
  await page.waitForSelector('#quote-modal[open]');
  await page.waitForTimeout(300);
  shots['form-open'] = await page.screenshot();
  await page.click('#quote-form button[type="submit"]');
  await page.evaluate(() => document.activeElement && document.activeElement.blur());
  await page.waitForTimeout(200);
  shots['form-errors'] = await page.screenshot();
  await page.evaluate(() => { const b = document.querySelector('#quote-modal .modal-body'); b.scrollTop = b.scrollHeight; });
  await page.waitForTimeout(200);
  shots['form-bottom'] = await page.screenshot();
  await ctx.close();
  return shots;
}

(async () => {
  const browser = await chromium.launch();
  const rows = [];
  for (const view of Object.keys(VIEWS)) for (const lang of ['sv', 'fi']) {
    const a = await shoot(browser, SERVERS.main, view, lang);
    const b = await shoot(browser, SERVERS.branch, view, lang);
    for (const s of STATES) {
      const A = PNG.sync.read(a[s]), B = PNG.sync.read(b[s]);
      let diff = 'size differs';
      if (A.width === B.width && A.height === B.height) {
        const d = new PNG({ width: A.width, height: A.height });
        diff = pixelmatch(A.data, B.data, d.data, A.width, A.height, { threshold: 0 });
        if (diff) fs.writeFileSync(`${OUT}/DIFF-${view}-${lang}-${s}.png`, PNG.sync.write(d));
      }
      fs.writeFileSync(`${OUT}/${view}-${lang}-${s}-branch.png`, b[s]);
      if (s !== 'page-full') fs.writeFileSync(`${OUT}/${view}-${lang}-${s}-main.png`, a[s]);
      rows.push({ view, lang, state: s, size: `${B.width}x${B.height}`, diffPixels: diff });
      console.log(`${diff === 0 ? 'IDENTICAL' : 'DIFFERENT'}  ${view} ${lang} ${s} (${B.width}x${B.height}) diff=${diff}`);
    }
  }
  await browser.close();
  fs.writeFileSync(`${OUT}/visual.json`, JSON.stringify(rows, null, 2));
})();
