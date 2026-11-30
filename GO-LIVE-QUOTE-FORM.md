# Quote form go-live checklist

The `quote-form` branch is ready. It is up to date with `main`, all 45 local tests pass, and the page and form are pixel-identical to `main` on desktop and mobile in SV and FI. Results are in `screenshots/quote-form/`.

**Order matters.** Every push to `main` redeploys automatically through Workers Builds. Do steps 1–5 first. Merge only at step 6.

> ⚠️ The Cloudflare menu paths below were written without access to Cloudflare's current docs. Labels may differ slightly. If a screen asks you to **add, change or delete MX or TXT records on `maxmet.fi` itself**, stop there.

## 1. Niko invites you
- [ ] Niko logs in to the Cloudflare account that has (or will have) `maxmet.fi`, then goes to **Manage Account → Members → Invite**.
- [ ] Niko enters your email and picks the role **Administrator** (covers Workers, DNS and Email Routing). Then you accept the invite email.
- [ ] If `maxmet.fi` is **not on Cloudflare yet**: add the site in Niko's account. Before Niko changes nameservers at the registrar, check that Cloudflare imported **every** existing record, especially MX, SPF (TXT `v=spf1…`), DKIM and DMARC. Otherwise `info@maxmet.fi` stops receiving mail.

## 2. Put the domain and the Worker in the same account
Email Routing only sends from a domain in the **same account** as the Worker.

**Recommended (A): everything in Niko's account.** The client owns the domain, the site and the billing. You work there as a member, and DNS and email stay where they are.
- [ ] In Niko's account: **Workers & Pages → Create → Import a repository**, then pick `rcf249tkgp-cpu/client-23.-maxemet`, branch `main`, name `client-23--maxemet`, build command empty, deploy command `npx wrangler deploy`. This deploys the current live site, without the form.
- [ ] Check that the new `*.workers.dev` URL shows the site.
- [ ] Optional, now or later: **Settings → Domains & Routes → Add → Custom domain** `maxmet.fi` and `www.maxmet.fi`. This only touches A/AAAA/CNAME records, not MX.
- [ ] Disconnect the Git build of the old Worker in your own account (**Settings → Build → disconnect**), or delete that Worker. If you don't, the merge also deploys there, where the form can't send.

Alternative (B): move `maxmet.fi` into your account. Not recommended. The client's domain and email DNS would depend on your account, and it needs registrar access and a nameserver change.

## 3. Email Routing on `forms.maxmet.fi` only
- [ ] **maxmet.fi → Email → Email Routing → Settings → Subdomains → Add subdomain**: `forms` (gives `forms.maxmet.fi`).
- [ ] Let Cloudflare add the records it proposes, **only if they are on `forms.maxmet.fi`** (MX + TXT/SPF for the subdomain).
- [ ] ⚠️ **Do not touch the MX or TXT records of `maxmet.fi`.** Skip or cancel any "Get started" / "Enable Email Routing" wizard for the main domain, and anything offering to add or delete MX on `maxmet.fi`. Those records deliver `info@maxmet.fi`, and changing them breaks the inbox.
- [ ] If the dashboard won't let you add the subdomain without enabling the main domain first, **stop and ask me**. Don't enable it on the main domain.
- [ ] Check **DNS → Records**: the MX/TXT records of `maxmet.fi` are unchanged.

## 4. Verify your Gmail as a destination
- [ ] **Email → Email Routing → Destination addresses → Add destination address**, then enter your Gmail.
- [ ] Click the link in Cloudflare's verification email (check spam too). The status must say **Verified**.

## 5. Set `QUOTE_TO`
The Worker must exist (step 2) before you can add the secret.
- [ ] **Workers & Pages → client-23--maxemet → Settings → Variables and Secrets → Add**: type **Secret** (not Text), name `QUOTE_TO`, value = your Gmail.
- [ ] It must be **Secret**. A plain Text variable gets wiped by the next deploy.

## 6. Merge and final test
- [ ] Tell me "merge". I merge `quote-form` into `main` and push. Workers Builds deploys, and you wait for the build to show **Success**.
- [ ] On the live site, send the form in **SV** (`/`) and in **FI** (`/?lang=fi`) with your own details.
- [ ] Gmail: both arrive (check spam). Sender is `offert@forms.maxmet.fi`, every field is filled in, and **Reply** goes to the address you typed in the form.
- [ ] Check that `info@maxmet.fi` still receives normal mail (send it a test from Gmail).
- [ ] If something fails, the visitor sees the error message. Check **Workers & Pages → client-23--maxemet → Logs**: `QUOTE_TO secret is missing or invalid` means step 5; `send_email failed` means steps 3–4.

## 7. Switch to `info@maxmet.fi` afterwards
- [ ] **Destination addresses → Add** `info@maxmet.fi`. Niko clicks the verification link in that inbox, and the status must say **Verified**.
- [ ] **client-23--maxemet → Settings → Variables and Secrets → QUOTE_TO → Edit**, value `info@maxmet.fi`. It applies right away, with no code change or merge.
- [ ] Send one more test from the site and confirm Niko received it.
- [ ] Optional: remove your Gmail from Destination addresses.
