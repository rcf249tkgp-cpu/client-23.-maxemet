<?php
/**
 * The one-page site (Swedish in the HTML; js/main.js switches to Finnish with ?lang=fi).
 * Converted 1:1 from public/index.html of the static site. Visible text lives in assets/js/i18n.js.
 */
defined( 'ABSPATH' ) || exit;

$maxmet_sv_url = home_url( '/' );
$maxmet_fi_url = add_query_arg( 'lang', 'fi', $maxmet_sv_url );
$maxmet_images = maxmet_images();
list( $maxmet_og_img, $maxmet_og_w, $maxmet_og_h ) = maxmet_share_image();

$maxmet_jsonld = array(
	'@context'           => 'https://schema.org',
	'@type'              => 'LocalBusiness',
	'@id'                => $maxmet_sv_url . '#business',
	'name'               => 'Maxmet Ab',
	'legalName'          => 'Maxmet Ab',
	'alternateName'      => array( 'Maxmet Oy', 'Maxmet' ),
	'taxID'              => '3663632-6',
	'identifier'         => array( '@type' => 'PropertyValue', 'propertyID' => 'Y-tunnus / FO-nummer', 'value' => '3663632-6' ),
	'description'        => 'Metallverkstad i Kyrkslätt: specialtillverkning, svetsning, plåtarbeten, räcken och trappor, reparationer och småserier.',
	'url'                => $maxmet_sv_url,
	'image'              => $maxmet_og_img,
	'telephone'          => '+358407388640',
	'email'              => 'info@maxmet.fi',
	'foundingDate'       => '2026',
	'address'            => array( '@type' => 'PostalAddress', 'addressLocality' => 'Kyrkslätt', 'addressCountry' => 'FI' ),
	'contactPoint'       => array(
		'@type'             => 'ContactPoint',
		'contactType'       => 'customer service',
		'telephone'         => '+358407388640',
		'email'             => 'info@maxmet.fi',
		'availableLanguage' => array( 'sv', 'fi' ),
	),
	'areaServed'         => array( 'Kyrkslätt', 'Kirkkonummi', 'Esbo', 'Espoo', 'Uusimaa' ),
	'knowsLanguage'      => array( 'sv', 'fi' ),
	'makesOffer'         => array_map(
		function ( $name ) {
			return array( '@type' => 'Offer', 'itemOffered' => array( '@type' => 'Service', 'name' => $name ) );
		},
		array( 'Specialtillverkning i metall', 'Svetsning', 'Plåtarbeten', 'Räcken och trappor', 'Reparationer', 'Småserieproduktion' )
	),
);
$maxmet_json = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
?><!doctype html>
<html lang="sv">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Maxmet Ab – Metallarbeten och svetsning i Kyrkslätt</title>
  <meta name="description" content="Maxmet är en metallverkstad i Kyrkslätt. Specialtillverkning, svetsning, plåtarbeten, räcken och trappor, reparationer och småserier. Begär offert.">
  <meta name="theme-color" content="#121417">
  <!-- canonical, og:url and og:locale are switched to the ?lang=fi URL by js/main.js when Finnish is shown -->
  <link rel="canonical" href="<?php echo esc_url( $maxmet_sv_url ); ?>">
  <link rel="alternate" hreflang="sv" href="<?php echo esc_url( $maxmet_sv_url ); ?>">
  <link rel="alternate" hreflang="fi" href="<?php echo esc_url( $maxmet_fi_url ); ?>">
  <link rel="alternate" hreflang="x-default" href="<?php echo esc_url( $maxmet_sv_url ); ?>">
  <link rel="icon" href="<?php echo esc_url( maxmet_asset( 'img/favicon.svg' ) ); ?>" type="image/svg+xml">

  <!-- Open Graph -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Maxmet">
  <meta property="og:title" content="Maxmet Ab – Metallarbeten och svetsning i Kyrkslätt">
  <meta property="og:description" content="Metallverkstad i Kyrkslätt. Specialtillverkning, svetsning, plåtarbeten, räcken och trappor.">
  <meta property="og:url" content="<?php echo esc_url( $maxmet_sv_url ); ?>">
  <meta property="og:locale" content="sv_FI">
  <meta property="og:locale:alternate" content="fi_FI">
  <meta property="og:image" content="<?php echo esc_url( $maxmet_og_img ); ?>">
  <meta property="og:image:width" content="<?php echo (int) $maxmet_og_w; ?>">
  <meta property="og:image:height" content="<?php echo (int) $maxmet_og_h; ?>">
  <meta name="twitter:card" content="summary_large_image">

  <!-- Structured data -->
  <script type="application/ld+json"><?php echo wp_json_encode( $maxmet_jsonld, $maxmet_json | JSON_PRETTY_PRINT ); ?></script>

  <link rel="preload" href="<?php echo esc_url( maxmet_asset( 'fonts/manrope-latin.woff2' ) ); ?>" as="font" type="font/woff2" crossorigin>
  <?php wp_head(); ?>

  <script>document.documentElement.classList.add('js')</script>
  <script>
    /* Photos (Appearance → Customize → Maxmet: Photos, or the theme's built-in photos) */
    window.MAXMET_IMAGES = <?php echo wp_json_encode( $maxmet_images, $maxmet_json ); ?>;
    window.MAXMET_SITE = <?php echo wp_json_encode( array( 'url' => $maxmet_sv_url ), $maxmet_json ); ?>;
    /* Builds responsive image URLs (Unsplash gets resized versions, other files are used as-is)
       and preloads the hero image so it starts downloading immediately. */
    window.MAXMET_SRCSET = function (src, widths) {
      if (!/images\.unsplash\.com/.test(src)) return null;
      return widths.map(function (w) { return src + '?auto=format&fit=crop&w=' + w + '&q=70 ' + w + 'w'; }).join(', ');
    };
    window.MAXMET_SRC = function (src, w) {
      return /images\.unsplash\.com/.test(src) ? src + '?auto=format&fit=crop&w=' + w + '&q=70' : src;
    };
    window.MAXMET_HERO_WIDTHS = [640, 960, 1280, 1600, 2000, 2400];
    (function () {
      var h = window.MAXMET_IMAGES && MAXMET_IMAGES.hero; if (!h) return;
      var l = document.createElement('link'); l.rel = 'preload'; l.as = 'image'; l.setAttribute('fetchpriority', 'high');
      var ss = h.srcset || MAXMET_SRCSET(h.src, MAXMET_HERO_WIDTHS);
      if (ss) { l.setAttribute('imagesrcset', ss); l.setAttribute('imagesizes', '100vw'); } else { l.href = h.src; }
      document.head.appendChild(l);
    })();
  </script>
</head>
<body>
<?php wp_body_open(); ?>
  <a class="skip-link" href="#main" data-i18n="skip">Hoppa till innehållet</a>

  <!-- Icon sprite -->
  <svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <defs>
      <symbol id="i-phone" viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/></symbol>
      <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></symbol>
      <symbol id="i-pin" viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/></symbol>
      <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></symbol>
      <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
      <symbol id="i-arrow-ur" viewBox="0 0 24 24"><path d="M7 17 17 7M8 7h9v9"/></symbol>
      <symbol id="i-chev-l" viewBox="0 0 24 24"><path d="m15 5-7 7 7 7"/></symbol>
      <symbol id="i-chev-r" viewBox="0 0 24 24"><path d="m9 5 7 7-7 7"/></symbol>
      <symbol id="i-close" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
      <symbol id="i-check" viewBox="0 0 24 24"><path d="m5 12.5 4.5 4.5L19 7.5"/></symbol>
    </defs>
  </svg>

  <!-- ============ HEADER ============ -->
  <header class="site-header" id="top">
    <div class="container header-inner">
      <a class="logo" href="#top" aria-label="Maxmet">
        <img class="logo-img" src="<?php echo esc_url( maxmet_asset( 'img/maxmet-logo-white.png' ) ); ?>" alt="Maxmet AB">
      </a>

      <nav class="nav" id="site-nav" aria-label="Huvudmeny" data-i18n-attr="aria-label:nav.main">
        <ol class="nav-list">
          <li><a href="#about"><span class="nav-num" aria-hidden="true">01</span><span data-i18n="nav.about">Om oss</span></a></li>
          <li><a href="#services"><span class="nav-num" aria-hidden="true">02</span><span data-i18n="nav.services">Tjänster</span></a></li>
          <li><a href="#gallery"><span class="nav-num" aria-hidden="true">03</span><span data-i18n="nav.gallery">Galleri</span></a></li>
          <li><a href="#process"><span class="nav-num" aria-hidden="true">04</span><span data-i18n="nav.process">Så fungerar det</span></a></li>
          <li><a href="#contact"><span class="nav-num" aria-hidden="true">05</span><span data-i18n="nav.contact">Kontakt</span></a></li>
        </ol>
        <div class="nav-foot">
          <a class="btn btn-quote btn-block" href="#contact" data-quote><span data-i18n="nav.cta">Begär offert</span><svg class="icon icon-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
          <a class="btn btn-ghost btn-block" href="tel:+358407388640"><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg>040 738 8640</a>
        </div>
      </nav>

      <div class="header-tools">
        <a class="header-phone" href="tel:+358407388640"><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg><span>040 738 8640</span></a>
        <a class="btn btn-quote btn-sm header-cta" href="#contact" data-quote><span data-i18n="nav.cta">Begär offert</span><svg class="icon icon-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
        <div class="lang-switch" role="group" aria-label="Språk" data-i18n-attr="aria-label:nav.lang">
          <a href="<?php echo esc_url( $maxmet_fi_url ); ?>" hreflang="fi" lang="fi" data-lang="fi" title="Suomeksi">FI</a>
          <a href="<?php echo esc_url( $maxmet_sv_url ); ?>" hreflang="sv" lang="sv" data-lang="sv" title="På svenska" aria-current="true">SV</a>
        </div>
        <a class="icon-btn header-call" href="tel:+358407388640" aria-label="Ring oss" data-i18n-attr="aria-label:call.us"><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg></a>
        <button class="icon-btn menu-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
          <span class="sr-only" data-i18n="nav.menu">Meny</span>
          <span class="menu-bars" aria-hidden="true"></span>
        </button>
      </div>
    </div>
  </header>

  <main id="main">
    <!-- ============ HERO ============ -->
    <section class="hero" aria-labelledby="hero-title">
      <div class="hero-media" data-slot="hero" data-sizes="100vw" data-eager></div>
      <div class="hero-overlay" aria-hidden="true"></div>
      <span class="hero-side" aria-hidden="true" data-i18n="hero.side">Maxmet — Sedan 2026</span>
      <div class="container hero-content">
        <p class="eyebrow" data-i18n="hero.eyebrow">Metallverkstad i Kyrkslätt</p>
        <h1 id="hero-title" data-i18n="hero.title">Svetsning och specialtillverkning i metall.</h1>
        <p class="hero-lead" data-i18n="hero.lead">Från enstaka delar och reparationer till räcken, trappor och småserier – för företag och privatpersoner.</p>
        <div class="hero-actions">
          <a class="btn btn-quote" href="#contact" data-quote><span data-i18n="nav.cta">Begär offert</span><svg class="icon icon-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
          <a class="text-link hero-call" href="tel:+358407388640"><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg><span>040 738 8640</span></a>
        </div>
        <dl class="hero-meta">
          <div><dt data-i18n="hero.metaLoc">Ort</dt><dd data-i18n="loc">Kyrkslätt</dd></div>
          <div><dt data-i18n="hero.metaFounded">Grundat</dt><dd>2026</dd></div>
          <div><dt data-i18n="hero.metaFor">Kunder</dt><dd data-i18n="hero.metaForVal">Företag &amp; privat</dd></div>
        </dl>
      </div>
    </section>

    <!-- ============ ABOUT ============ -->
    <section class="section about" id="about" aria-labelledby="about-title">
      <div class="container about-grid">
        <div class="about-media frame reveal" data-slot="about" data-sizes="(min-width: 900px) 40vw, 100vw"></div>
        <div class="about-body">
          <p class="eyebrow reveal"><span class="eyebrow-num" aria-hidden="true">01</span><span data-i18n="about.eyebrow">Om oss</span></p>
          <h2 id="about-title" class="reveal" data-i18n="about.title">En verkstad med gammaldags noggrannhet</h2>
          <p class="lead reveal" data-i18n="about.text">Maxmet är en metallverkstad i Kyrkslätt. Vi arbetar för både företag och privatpersoner – en enkel konsol får samma omsorg som ett helt trappräcke.</p>
          <div class="about-cols">
            <div class="reveal">
              <h3 class="minor-head" data-i18n="about.specHead">Specialisering</h3>
              <dl class="spec">
                <div><dt data-i18n="about.spec1.k">Material</dt><dd data-i18n="about.spec1.v">Stål, rostfritt och aluminium</dd></div>
                <div><dt data-i18n="about.spec2.k">Svetsning</dt><dd data-i18n="about.spec2.v">MIG/MAG och TIG</dd></div>
                <div><dt data-i18n="about.spec3.k">Bearbetning</dt><dd data-i18n="about.spec3.v">Kapning, bockning och montering</dd></div>
                <div><dt data-i18n="about.spec4.k">Område</dt><dd data-i18n="about.spec4.v">Kyrkslätt med omnejd</dd></div>
              </dl>
            </div>
            <div class="reveal">
              <h3 class="minor-head" data-i18n="about.approachHead">Arbetssätt</h3>
              <ol class="facts">
                <li><h4 data-i18n="about.t1.title">Direkt kontakt</h4><p data-i18n="about.t1.text">Du pratar med den som gör jobbet.</p></li>
                <li><h4 data-i18n="about.t2.title">Skräddarsytt</h4><p data-i18n="about.t2.text">Efter dina mått och ritningar – eller så tar vi fram lösningen tillsammans.</p></li>
                <li><h4 data-i18n="about.t3.title">Tydligt</h4><p data-i18n="about.t3.text">Offert med pris och överenskommen tidtabell innan vi börjar.</p></li>
              </ol>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ============ SERVICES ============ -->
    <section class="section services" id="services" aria-labelledby="services-title">
      <div class="container">
        <header class="section-head">
          <p class="eyebrow reveal"><span class="eyebrow-num" aria-hidden="true">02</span><span data-i18n="services.eyebrow">Tjänster</span></p>
          <h2 id="services-title" class="reveal" data-i18n="services.title">Det vi gör</h2>
          <p class="section-note reveal" data-i18n="services.lead">Tryck på en tjänst för att begära offert.</p>
        </header>
        <!-- Each row opens the quote form with the service pre-filled -->
        <ul class="service-list">
          <li class="reveal"><a class="service" href="#contact" data-quote data-service="services.custom.title">
            <span class="service-num" aria-hidden="true">01</span>
            <span class="service-body"><span class="service-title" data-i18n="services.custom.title">Specialtillverkning</span><span class="service-text" data-i18n="services.custom.text">Unika metalldelar och konstruktioner enligt ritning, mått eller idé.</span></span>
            <svg class="icon service-go" aria-hidden="true"><use href="#i-arrow-ur"/></svg></a></li>
          <li class="reveal"><a class="service" href="#contact" data-quote data-service="services.welding.title">
            <span class="service-num" aria-hidden="true">02</span>
            <span class="service-body"><span class="service-title" data-i18n="services.welding.title">Svetsning</span><span class="service-text" data-i18n="services.welding.text">MIG/MAG- och TIG-svetsning i stål, rostfritt och aluminium.</span></span>
            <svg class="icon service-go" aria-hidden="true"><use href="#i-arrow-ur"/></svg></a></li>
          <li class="reveal"><a class="service" href="#contact" data-quote data-service="services.sheet.title">
            <span class="service-num" aria-hidden="true">03</span>
            <span class="service-body"><span class="service-title" data-i18n="services.sheet.title">Plåtarbeten</span><span class="service-text" data-i18n="services.sheet.text">Kapning, bockning och montering av plåtdetaljer.</span></span>
            <svg class="icon service-go" aria-hidden="true"><use href="#i-arrow-ur"/></svg></a></li>
          <li class="reveal"><a class="service" href="#contact" data-quote data-service="services.railings.title">
            <span class="service-num" aria-hidden="true">04</span>
            <span class="service-body"><span class="service-title" data-i18n="services.railings.title">Räcken och trappor</span><span class="service-text" data-i18n="services.railings.text">Räcken, trappor och plattformar för hem, gård och fastighet.</span></span>
            <svg class="icon service-go" aria-hidden="true"><use href="#i-arrow-ur"/></svg></a></li>
          <li class="reveal"><a class="service" href="#contact" data-quote data-service="services.repairs.title">
            <span class="service-num" aria-hidden="true">05</span>
            <span class="service-body"><span class="service-title" data-i18n="services.repairs.title">Reparationer</span><span class="service-text" data-i18n="services.repairs.text">Vi lagar, förstärker och bygger om metallkonstruktioner och utrustning.</span></span>
            <svg class="icon service-go" aria-hidden="true"><use href="#i-arrow-ur"/></svg></a></li>
          <li class="reveal"><a class="service" href="#contact" data-quote data-service="services.batch.title">
            <span class="service-num" aria-hidden="true">06</span>
            <span class="service-body"><span class="service-title" data-i18n="services.batch.title">Småserier</span><span class="service-text" data-i18n="services.batch.text">Jämn kvalitet i små och medelstora serier av samma detalj.</span></span>
            <svg class="icon service-go" aria-hidden="true"><use href="#i-arrow-ur"/></svg></a></li>
        </ul>
      </div>
    </section>

    <!-- ============ GALLERY ============ -->
    <section class="section gallery" id="gallery" aria-labelledby="gallery-title">
      <div class="container">
        <header class="section-head">
            <p class="eyebrow reveal"><span class="eyebrow-num" aria-hidden="true">03</span><span data-i18n="gallery.eyebrow">Galleri</span></p>
            <h2 id="gallery-title" class="reveal" data-i18n="gallery.title">Från verkstadsgolvet</h2>
        </header>
      </div>
      <!-- Filled from the gallery photos (Appearance → Customize → Maxmet: Photos). Phones: swipe row with every photo. Desktop: first 6 in the grid, the rest behind "Visa fler". -->
      <div class="gallery-wrap container">
        <ul class="gallery-grid" id="gallery-grid"></ul>
        <div class="gallery-foot" aria-hidden="true">
          <div class="gallery-progress"><span></span></div>
          <p class="gallery-hint" data-i18n="gallery.hint">Svep för fler</p>
        </div>
        <button class="btn btn-ghost gallery-more" type="button" id="gallery-more" hidden><span data-i18n="gallery.more">Visa fler bilder</span> <span class="gallery-more-count"></span></button>
      </div>
    </section>

    <!-- ============ HOW IT WORKS ============ -->
    <section class="section process" id="process" aria-labelledby="process-title">
      <div class="container">
        <header class="section-head">
          <p class="eyebrow reveal"><span class="eyebrow-num" aria-hidden="true">04</span><span data-i18n="process.eyebrow">Så fungerar det</span></p>
          <h2 id="process-title" class="reveal" data-i18n="process.title">Tre steg till färdigt resultat</h2>
        </header>
        <ol class="steps reveal">
          <li class="step">
            <span class="step-num" aria-hidden="true">1</span>
            <div><h3 data-i18n="process.s1.title">Kontakt</h3><p data-i18n="process.s1.text">Berätta vad du behöver – gärna med skiss, mått eller foto.</p></div>
          </li>
          <li class="step">
            <span class="step-num" aria-hidden="true">2</span>
            <div><h3 data-i18n="process.s2.title">Offert</h3><p data-i18n="process.s2.text">Du får ett tydligt pris och en tidtabell.</p></div>
          </li>
          <li class="step">
            <span class="step-num" aria-hidden="true">3</span>
            <div><h3 data-i18n="process.s3.title">Leverans</h3><p data-i18n="process.s3.text">Vi tillverkar enligt överenskommelse. Du hämtar eller vi levererar.</p></div>
          </li>
        </ol>
      </div>
    </section>

    <!-- ============ CONTACT ============ -->
    <section class="section contact" id="contact" aria-labelledby="contact-title">
      <div class="container contact-grid">
        <div class="contact-intro">
          <p class="eyebrow reveal"><span class="eyebrow-num" aria-hidden="true">05</span><span data-i18n="contact.eyebrow">Kontakt</span></p>
          <h2 id="contact-title" class="reveal" data-i18n="contact.title">Berätta om ditt projekt</h2>
          <p class="lead reveal" data-i18n="contact.lead">Ring, mejla eller skicka en förfrågan så återkommer vi med en offert.</p>
          <div class="contact-actions reveal">
            <a class="btn btn-quote" href="mailto:info@maxmet.fi" data-quote><span data-i18n="nav.cta">Begär offert</span><svg class="icon icon-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
          </div>
        </div>
        <dl class="contact-list reveal">
          <div>
            <dt><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg><span data-i18n="contact.phone">Telefon</span></dt>
            <dd><a href="tel:+358407388640">040 738 8640</a></dd>
          </div>
          <div>
            <dt><svg class="icon" aria-hidden="true"><use href="#i-mail"/></svg><span data-i18n="contact.email">E-post</span></dt>
            <dd><a href="mailto:info@maxmet.fi">info@maxmet.fi</a></dd>
          </div>
          <div>
            <dt><svg class="icon" aria-hidden="true"><use href="#i-user"/></svg><span data-i18n="contact.person">Kontaktperson</span></dt>
            <dd>Niko Savunen</dd>
          </div>
          <div>
            <dt><svg class="icon" aria-hidden="true"><use href="#i-pin"/></svg><span data-i18n="contact.location">Ort</span></dt>
            <dd data-i18n="loc">Kyrkslätt</dd>
          </div>
        </dl>
      </div>
    </section>
  </main>

  <!-- ============ FOOTER ============ -->
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-brand">
          <a class="logo" href="#top" aria-label="Maxmet">
            <img class="logo-img" src="<?php echo esc_url( maxmet_asset( 'img/maxmet-logo-white.png' ) ); ?>" alt="Maxmet AB">
          </a>
          <p><span data-i18n="footer.company">Maxmet Ab</span> · <span data-i18n="footer.form">Aktiebolag</span></p>
        </div>
        <div>
          <h2 class="footer-head" data-i18n="footer.contactHead">Kontakt</h2>
          <ul class="footer-list">
            <li>Niko Savunen</li>
            <li><a href="tel:+358407388640">040 738 8640</a></li>
            <li><a href="mailto:info@maxmet.fi">info@maxmet.fi</a></li>
            <li data-i18n="loc">Kyrkslätt</li>
          </ul>
        </div>
        <div>
          <h2 class="footer-head" data-i18n="footer.companyHead">Företag</h2>
          <ul class="footer-list">
            <li><span data-i18n="footer.idLabel">FO-nummer</span> 3663632-6</li>
            <li data-i18n="footer.founded">Grundat 2026</li>
          </ul>
          <div class="lang-switch lang-switch-footer" role="group" aria-label="Språk" data-i18n-attr="aria-label:nav.lang">
            <a href="<?php echo esc_url( $maxmet_fi_url ); ?>" hreflang="fi" lang="fi" data-lang="fi" title="Suomeksi">FI</a>
            <a href="<?php echo esc_url( $maxmet_sv_url ); ?>" hreflang="sv" lang="sv" data-lang="sv" title="På svenska" aria-current="true">SV</a>
          </div>
        </div>
      </div>
      <div class="footer-bottom">
        <p>© 2026 <span data-i18n="footer.company">Maxmet Ab</span>. <span data-i18n="footer.rights">Alla rättigheter förbehållna.</span></p>
        <a href="#top" data-i18n="footer.top">Till början</a>
      </div>
    </div>
  </footer>

  <!-- ============ FLOATING CALL / QUOTE (phones) ============ -->
  <div class="fab" id="fab" aria-hidden="true">
    <a class="fab-call" href="tel:+358407388640" tabindex="-1" aria-label="Ring oss" data-i18n-attr="aria-label:call.us"><svg class="icon" aria-hidden="true"><use href="#i-phone"/></svg></a>
    <a class="fab-quote" href="#contact" tabindex="-1" data-quote><span data-i18n="nav.cta">Begär offert</span><svg class="icon icon-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
  </div>

  <!-- ============ QUOTE MODAL ============ -->
  <dialog class="modal" id="quote-modal" aria-labelledby="quote-title" aria-describedby="quote-intro">
    <div class="modal-sheet">
      <div class="modal-head">
        <span class="modal-grip" aria-hidden="true"></span>
        <h2 id="quote-title" data-i18n="form.title">Begär offert</h2>
        <button class="icon-btn modal-close" type="button" aria-label="Stäng" data-i18n-attr="aria-label:form.close"><svg class="icon" aria-hidden="true"><use href="#i-close"/></svg></button>
      </div>
      <div class="modal-body">
        <!-- Sent with wp_mail by inc/quote-form.php; the recipient is set in Appearance → Customize → Maxmet: Quote form -->
        <form class="quote-form" id="quote-form" action="<?php echo esc_url( maxmet_quote_action_url() ); ?>" method="POST" novalidate>
          <p class="modal-intro" id="quote-intro" data-i18n="form.intro">Berätta kort vad du behöver så återkommer vi med pris och tidtabell.</p>
          <div class="field">
            <label for="f-name"><span data-i18n="form.name">Namn</span> <span class="req" aria-hidden="true">*</span></label>
            <input id="f-name" name="name" type="text" autocomplete="name" autocapitalize="words" enterkeyhint="next" required>
          </div>
          <div class="field">
            <label for="f-org"><span data-i18n="form.company">Företag</span> <span class="opt">(<span data-i18n="form.optional">valfritt</span>)</span></label>
            <input id="f-org" name="company" type="text" autocomplete="organization" enterkeyhint="next">
          </div>
          <div class="field">
            <label for="f-email"><span data-i18n="form.email">E-post</span> <span class="req" aria-hidden="true">*</span></label>
            <input id="f-email" name="email" type="email" inputmode="email" autocomplete="email" autocapitalize="off" spellcheck="false" enterkeyhint="next" required>
          </div>
          <div class="field">
            <label for="f-phone"><span data-i18n="form.phone">Telefon</span> <span class="opt">(<span data-i18n="form.optional">valfritt</span>)</span></label>
            <input id="f-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" enterkeyhint="next">
          </div>
          <div class="field">
            <label for="f-type"><span data-i18n="form.type">Typ av projekt</span></label>
            <div class="select">
              <select id="f-type" name="project_type">
                <option value="" data-i18n="form.typePh">Välj…</option>
                <option data-i18n="services.custom.title">Specialtillverkning</option>
                <option data-i18n="services.welding.title">Svetsning</option>
                <option data-i18n="services.sheet.title">Plåtarbeten</option>
                <option data-i18n="services.railings.title">Räcken och trappor</option>
                <option data-i18n="services.repairs.title">Reparationer</option>
                <option data-i18n="services.batch.title">Småserier</option>
                <option data-i18n="form.typeOther">Annat</option>
              </select>
            </div>
          </div>
          <div class="field">
            <label for="f-message"><span data-i18n="form.message">Meddelande</span> <span class="req" aria-hidden="true">*</span></label>
            <textarea id="f-message" name="message" rows="5" required placeholder="Mått, material, antal och önskad tidtabell hjälper oss." data-i18n-attr="placeholder:form.messagePh"></textarea>
          </div>
          <!-- Spam honeypot: leave empty -->
          <div class="hp" aria-hidden="true">
            <label for="f-hp" data-i18n="form.hp">Lämna tomt</label>
            <input id="f-hp" name="_gotcha" type="text" tabindex="-1" autocomplete="off">
          </div>
          <input type="hidden" name="language" value="sv">
          <input type="hidden" name="action" value="maxmet_quote">
          <p class="form-status" role="alert"></p>
          <button class="btn btn-primary btn-block" type="submit">
            <span data-i18n="form.submit">Skicka förfrågan</span><svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg>
          </button>
          <p class="form-note" data-i18n="form.privacy">Vi använder uppgifterna endast för att besvara din förfrågan.</p>
        </form>

        <div class="form-done" id="form-done" hidden tabindex="-1">
          <span class="form-done-icon" aria-hidden="true"><svg class="icon"><use href="#i-check"/></svg></span>
          <h3 class="form-done-title"></h3>
          <p class="form-done-text"></p>
          <p class="form-done-alt"><a href="mailto:info@maxmet.fi">info@maxmet.fi</a> · <a href="tel:+358407388640">040 738 8640</a></p>
          <button class="btn btn-ghost" type="button" data-close data-i18n="form.done">Stäng</button>
        </div>
      </div>
    </div>
  </dialog>

  <!-- ============ LIGHTBOX ============ -->
  <dialog class="lightbox" id="lightbox" aria-label="Bildvisning" data-i18n-attr="aria-label:lightbox.label">
    <figure class="lightbox-figure">
      <img class="lightbox-img" alt="" decoding="async">
      <figcaption class="lightbox-caption"><span class="lightbox-text"></span><span class="lightbox-count"></span></figcaption>
    </figure>
    <button class="lb-btn lb-close" type="button" aria-label="Stäng" data-i18n-attr="aria-label:lightbox.close"><svg class="icon" aria-hidden="true"><use href="#i-close"/></svg></button>
    <button class="lb-btn lb-prev" type="button" aria-label="Föregående bild" data-i18n-attr="aria-label:lightbox.prev"><svg class="icon" aria-hidden="true"><use href="#i-chev-l"/></svg></button>
    <button class="lb-btn lb-next" type="button" aria-label="Nästa bild" data-i18n-attr="aria-label:lightbox.next"><svg class="icon" aria-hidden="true"><use href="#i-chev-r"/></svg></button>
  </dialog>
  <?php wp_footer(); ?>
</body>
</html>
