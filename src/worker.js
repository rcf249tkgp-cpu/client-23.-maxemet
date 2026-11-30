// Maxmet website Worker.
// - POST /api/quote: the "Begär offert" form. Sends the request as an email
//   through Cloudflare Email Routing (send_email binding). No third-party services.
// - Everything else: the static site in ./public, exactly as before.
//
// Recipient: the Worker secret QUOTE_TO (Cloudflare dashboard → Workers & Pages →
// client-23--maxemet → Settings → Variables and Secrets). It must be a verified
// destination address in Email Routing. Change it there; no code change needed.
import { EmailMessage } from 'cloudflare:email';

// Sender: must be on a domain/subdomain with Email Routing enabled in this account.
const FROM_ADDRESS = 'offert@forms.maxmet.fi';
const FROM_NAME = 'Maxmet webbformulär';

const MAX_BODY_BYTES = 50 * 1024;
const LIMITS = { name: 120, company: 160, email: 200, phone: 60, project_type: 120, message: 5000 };
const EMAIL_RE = /^[^\s@<>()",;:\\[\]]+@[^\s@<>()",;:\\[\]]+\.[^\s@<>()",;:\\[\]]{2,}$/;

export default {
  async fetch(request, env) {
    const url = new URL(request.url);
    if (url.pathname === '/api/quote') return handleQuote(request, env, url);
    return env.ASSETS.fetch(request);
  },
};

async function handleQuote(request, env, url) {
  if (request.method !== 'POST') return json({ ok: false, error: 'method' }, 405, { Allow: 'POST' });

  // Only accept posts from this site's own pages
  const origin = request.headers.get('Origin');
  if (!origin || new URL(origin).host !== url.host) return json({ ok: false, error: 'origin' }, 403);

  if (Number(request.headers.get('Content-Length') || 0) > MAX_BODY_BYTES) return json({ ok: false, error: 'size' }, 413);

  // Rate limit: a few sends per minute per visitor
  if (env.QUOTE_LIMITER) {
    const ip = request.headers.get('CF-Connecting-IP') || 'unknown';
    const { success } = await env.QUOTE_LIMITER.limit({ key: ip });
    if (!success) return json({ ok: false, error: 'rate' }, 429);
  }

  let form;
  try { form = await request.formData(); } catch { return json({ ok: false, error: 'body' }, 400); }

  // Honeypot: real visitors never see this field. Pretend success, send nothing.
  if (String(form.get('_gotcha') || '').trim() !== '') return json({ ok: true });

  const f = {};
  for (const key of Object.keys(LIMITS)) {
    let v = String(form.get(key) || '').replace(/\r\n?/g, '\n').trim();
    v = key === 'message' ? v.replace(/[^\S\n]+\n/g, '\n') : v.replace(/\s+/g, ' ');
    v = v.replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F\u007F]/g, '');
    if (v.length > LIMITS[key]) return json({ ok: false, error: 'length', field: key }, 400);
    f[key] = v;
  }
  if (!f.name || !f.message || !EMAIL_RE.test(f.email)) return json({ ok: false, error: 'invalid' }, 400);
  const lang = form.get('language') === 'fi' ? 'fi' : 'sv';

  const to = String(env.QUOTE_TO || '').trim();
  if (!EMAIL_RE.test(to)) {
    console.error('QUOTE_TO secret is missing or invalid');
    return json({ ok: false, error: 'config' }, 500);
  }

  const raw = buildEmail({ to, f, lang });
  try {
    await env.QUOTE_MAIL.send(new EmailMessage(FROM_ADDRESS, to, raw));
  } catch (err) {
    console.error('send_email failed:', err && err.message);
    return json({ ok: false, error: 'send' }, 502);
  }
  return json({ ok: true });
}

function buildEmail({ to, f, lang }) {
  const sent = new Intl.DateTimeFormat('sv-FI', {
    timeZone: 'Europe/Helsinki', dateStyle: 'short', timeStyle: 'short',
  }).format(new Date());
  const dash = '–';
  const rows = [
    ['Namn', f.name],
    ['Företag', f.company || dash],
    ['E-post', f.email],
    ['Telefon', f.phone || dash],
    ['Typ av projekt', f.project_type || dash],
    ['Språk på sidan', lang === 'fi' ? 'Finska' : 'Svenska'],
    ['Skickat', sent + ' (finsk tid)'],
  ];
  const pad = Math.max(...rows.map((r) => r[0].length)) + 2;
  const text = [
    'Ny offertförfrågan från webbplatsen',
    '',
    ...rows.map(([k, v]) => (k + ':').padEnd(pad) + v),
    '',
    'Meddelande:',
    f.message,
    '',
    '—',
    'Svara på detta mejl så går svaret direkt till kunden (' + f.email + ').',
    '',
  ].join('\n');

  const domain = FROM_ADDRESS.split('@')[1];
  const headers = [
    'From: ' + encodeWord(FROM_NAME) + ' <' + FROM_ADDRESS + '>',
    'To: <' + to + '>',
    'Reply-To: ' + encodeWord(f.name) + ' <' + f.email + '>',
    'Subject: ' + encodeWord('Offertförfrågan: ' + f.name + (f.company ? ', ' + f.company : '')),
    'Date: ' + new Date().toUTCString().replace('GMT', '+0000'),
    'Message-ID: <' + crypto.randomUUID() + '@' + domain + '>',
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=utf-8',
    'Content-Transfer-Encoding: base64',
  ];
  return headers.join('\r\n') + '\r\n\r\n' + base64Lines(text) + '\r\n';
}

// RFC 2047 encoded-word, so names with å/ä/ö are safe in headers
function encodeWord(s) {
  return /^[A-Za-z0-9 '-]*$/.test(s) ? s : '=?UTF-8?B?' + b64(s) + '?=';
}

function b64(s) {
  const bytes = new TextEncoder().encode(s);
  let bin = '';
  for (let i = 0; i < bytes.length; i++) bin += String.fromCharCode(bytes[i]);
  return btoa(bin);
}

function base64Lines(s) {
  return b64(s.replace(/\n/g, '\r\n')).replace(/.{76}/g, '$&\r\n');
}

function json(data, status = 200, extra = {}) {
  return new Response(JSON.stringify(data), {
    status,
    headers: { 'Content-Type': 'application/json; charset=utf-8', 'Cache-Control': 'no-store', ...extra },
  });
}
