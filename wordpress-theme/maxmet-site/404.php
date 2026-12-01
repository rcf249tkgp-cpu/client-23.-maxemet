<?php
/** "Page not found" (SV/FI) – converted from public/404.html. WordPress sends the 404 status. */
defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html lang="sv">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Sidan hittades inte · Sivua ei löytynyt – Maxmet</title>
  <meta name="robots" content="noindex">
  <meta name="theme-color" content="#121417">
  <link rel="icon" href="<?php echo esc_url( maxmet_asset( 'img/favicon.svg' ) ); ?>" type="image/svg+xml">
  <link rel="preload" href="<?php echo esc_url( maxmet_asset( 'fonts/manrope-latin.woff2' ) ); ?>" as="font" type="font/woff2" crossorigin>
  <?php wp_head(); ?>
  <style>
    .nf { min-height: 100vh; min-height: 100svh; display: grid; place-items: center; padding: 48px 0; }
    .nf-inner { max-width: 640px; }
    .nf .logo { margin-bottom: 48px; }
    .nf .nf-code { font-size: clamp(4.5rem, 20vw, 8rem); font-weight: 800; line-height: 1; letter-spacing: -0.04em; color: transparent; -webkit-text-stroke: 1.5px var(--accent); margin-bottom: 20px; }
    .nf h1 { font-size: clamp(1.75rem, 6vw, 2.5rem); margin-bottom: 14px; }
    .nf p { color: var(--text-2); }
    .nf p + p { margin-top: 4px; }
    .nf-actions { display: grid; gap: 12px; margin-top: 32px; }
    @media (min-width: 480px) { .nf-actions { display: flex; flex-wrap: wrap; } }
  </style>
</head>
<body>
<?php wp_body_open(); ?>
  <svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <defs>
      <symbol id="i-phone" viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/></symbol>
      <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
    </defs>
  </svg>
  <main class="nf">
    <div class="container nf-inner">
      <a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Maxmet">
        <img class="logo-img" src="<?php echo esc_url( maxmet_asset( 'img/maxmet-logo-white.png' ) ); ?>" alt="Maxmet AB">
      </a>
      <p class="nf-code" aria-hidden="true">404</p>
      <h1>Sidan hittades inte</h1>
      <p lang="fi">Sivua ei löytynyt.</p>
      <div class="nf-actions">
        <a class="btn btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span>Till startsidan · <span lang="fi">Etusivulle</span></span><svg class="icon icon-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
        <a class="btn btn-outline" href="tel:+358407388640"><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg><span>040 738 8640</span></a>
      </div>
    </div>
  </main>
  <?php wp_footer(); ?>
</body>
</html>
