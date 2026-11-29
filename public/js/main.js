/* ==========================================================================
   MAXMET – main script (no dependencies)
   ========================================================================== */
(function () {
  'use strict';

  var IMAGES = window.MAXMET_IMAGES || {};
  var I18N = window.MAXMET_I18N || {};
  var LANGS = ['sv', 'fi'];
  var DEFAULT_LANG = 'sv';
  var OG_LOCALE = { sv: 'sv_FI', fi: 'fi_FI' };
  var SITE_URL = 'https://maxmet.fi/'; // TODO: real domain (same as in index.html)
  var EMAIL = 'info@maxmet.fi';
  var GALLERY_VISIBLE = 6;
  var CARD_WIDTHS = [400, 600, 800, 1200];
  var GALLERY_WIDTHS = [300, 450, 600, 900];
  var LIGHTBOX_W = 1800;

  var lang = DEFAULT_LANG;
  var root = document.documentElement;

  /* All visible text comes from js/i18n.js. A missing key is never hidden:
     it is reported in the console (and by `npm run check:i18n`). */
  var warned = {};
  function warnMissing(what) {
    if (warned[what]) return;
    warned[what] = true;
    if (window.console) console.warn('[i18n] missing ' + what);
  }
  function t(key) {
    var dict = I18N[lang] || {};
    if (dict[key] != null) return dict[key];
    warnMissing('"' + key + '" in "' + lang + '"');
    var fb = (I18N[DEFAULT_LANG] || {})[key];
    return fb != null ? fb : key;
  }
  function altOf(img) {
    if (!img || !img.alt) return '';
    if (typeof img.alt === 'string') return img.alt;
    if (img.alt[lang]) return img.alt[lang];
    warnMissing('image alt for ' + img.src + ' in "' + lang + '"');
    return img.alt[DEFAULT_LANG] || '';
  }
  // Both dictionaries must have the same keys
  LANGS.forEach(function (a) {
    LANGS.forEach(function (b) {
      if (a !== b) Object.keys(I18N[a] || {}).forEach(function (k) { if ((I18N[b] || {})[k] == null) warnMissing('"' + k + '" in "' + b + '"'); });
    });
  });
  function getPath(obj, path) {
    return path.split('.').reduce(function (o, k) { return o ? o[k] : undefined; }, obj);
  }

  /* Scroll lock shared by the menu, the quote modal and the lightbox */
  var locks = {};
  function lock(name, on) {
    if (on) locks[name] = true; else delete locks[name];
    root.classList.toggle('is-locked', Object.keys(locks).length > 0);
  }

  /* ---------------- Images ---------------- */
  function buildImg(cfg, opts) {
    var img = document.createElement('img');
    var srcset = window.MAXMET_SRCSET(cfg.src, opts.widths);
    img.src = window.MAXMET_SRC(cfg.src, opts.fallbackW);
    if (srcset) { img.srcset = srcset; img.sizes = opts.sizes || '100vw'; }
    img.alt = altOf(cfg);
    img.decoding = 'async';
    if (opts.eager) {
      img.loading = 'eager';
      img.setAttribute('fetchpriority', 'high');
    } else {
      img.loading = 'lazy';
    }
    if (cfg.position) img.style.setProperty('--pos', cfg.position);
    img._cfg = cfg;
    var done = function () { img.classList.add('is-loaded'); };
    if (img.complete) done(); else { img.addEventListener('load', done); img.addEventListener('error', done); }
    return img;
  }

  function renderSlots() {
    document.querySelectorAll('[data-slot]').forEach(function (el) {
      var cfg = getPath(IMAGES, el.getAttribute('data-slot'));
      if (!cfg || !cfg.src) return;
      var eager = el.hasAttribute('data-eager');
      el.appendChild(buildImg(cfg, {
        widths: eager ? window.MAXMET_HERO_WIDTHS : CARD_WIDTHS,
        fallbackW: eager ? 1600 : 800,
        sizes: el.getAttribute('data-sizes'),
        eager: eager
      }));
    });
  }

  /* ---------------- Gallery + lightbox ---------------- */
  var gallery = (IMAGES.gallery || []).filter(function (g) { return g && g.src; });
  var lb = document.getElementById('lightbox');
  var lbImg = lb && lb.querySelector('.lightbox-img');
  var lbText = lb && lb.querySelector('.lightbox-text');
  var lbCount = lb && lb.querySelector('.lightbox-count');
  var current = 0;
  var lastFocus = null;

  function renderGallery() {
    var grid = document.getElementById('gallery-grid');
    var more = document.getElementById('gallery-more');
    if (!grid) return;
    if (!gallery.length) { document.getElementById('gallery').hidden = true; return; }
    var frag = document.createDocumentFragment();
    gallery.forEach(function (cfg, i) {
      var li = document.createElement('li');
      li.className = 'gallery-item';
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('data-index', i);
      var frame = document.createElement('div');
      frame.className = 'frame';
      frame.appendChild(buildImg(cfg, {
        widths: GALLERY_WIDTHS, fallbackW: 600,
        sizes: '(min-width: 1180px) 376px, (min-width: 768px) 33vw, (min-width: 480px) 46vw, 78vw'
      }));
      btn.appendChild(frame);
      var cap = document.createElement('span');
      cap.className = 'gallery-cap';
      cap.setAttribute('aria-hidden', 'true');
      btn.appendChild(cap);
      btn.addEventListener('click', function () { openLightbox(i); });
      li.appendChild(btn);
      frag.appendChild(li);
    });
    grid.appendChild(frag);
    updateGalleryLabels();
    if (lb && gallery.length < 2) lb.classList.add('is-single');

    // Desktop shows the first 6 in the grid; phones swipe through all of them
    var extra = gallery.length - GALLERY_VISIBLE;
    if (more && extra > 0) {
      more.hidden = false;
      more.querySelector('.gallery-more-count').textContent = '(+' + extra + ')';
      more.addEventListener('click', function () {
        grid.classList.add('is-expanded');
        more.hidden = true;
        var first = grid.children[GALLERY_VISIBLE];
        if (first) first.querySelector('button').focus();
      });
    }

    // Thin progress line under the swipe row (phones)
    var bar = document.querySelector('.gallery-progress span');
    if (bar) {
      var ticking = false;
      var update = function () {
        ticking = false;
        var max = grid.scrollWidth - grid.clientWidth;
        var w = max > 0 ? grid.clientWidth / grid.scrollWidth : 1;
        var x = max > 0 ? (grid.scrollLeft / max) * (1 / w - 1) : 0;
        bar.style.setProperty('--w', w.toFixed(4));
        bar.style.setProperty('--x', x.toFixed(4));
      };
      grid.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
      window.addEventListener('resize', update, { passive: true });
      update();
    }
  }

  function updateGalleryLabels() {
    document.querySelectorAll('#gallery-grid button').forEach(function (b) {
      var cfg = gallery[+b.getAttribute('data-index')];
      b.setAttribute('aria-label', t('gallery.open') + ': ' + altOf(cfg));
      var cap = b.querySelector('.gallery-cap');
      if (cap) cap.textContent = altOf(cfg);
    });
  }

  function showSlide(i) {
    var n = gallery.length;
    current = (i + n) % n;
    var cfg = gallery[current];
    lbImg.classList.add('is-loading');
    lbImg.onload = lbImg.onerror = function () { lbImg.classList.remove('is-loading'); };
    lbImg.src = window.MAXMET_SRC(cfg.src, LIGHTBOX_W);
    lbImg.alt = altOf(cfg);
    lbText.textContent = altOf(cfg);
    lbCount.textContent = (current + 1) + ' / ' + n;
    [current + 1, current - 1].forEach(function (k) {
      var c = gallery[(k + n) % n];
      if (c) { var p = new Image(); p.src = window.MAXMET_SRC(c.src, LIGHTBOX_W); }
    });
  }

  function openLightbox(i) {
    if (!lb || typeof lb.showModal !== 'function') {
      window.open(window.MAXMET_SRC(gallery[i].src, LIGHTBOX_W), '_blank', 'noopener');
      return;
    }
    lastFocus = document.activeElement;
    showSlide(i);
    lb.showModal();
    lock('lightbox', true);
  }
  function closeLightbox() { if (lb.open) lb.close(); }

  function initLightbox() {
    if (!lb) return;
    lb.querySelector('.lb-close').addEventListener('click', closeLightbox);
    lb.querySelector('.lb-prev').addEventListener('click', function () { showSlide(current - 1); });
    lb.querySelector('.lb-next').addEventListener('click', function () { showSlide(current + 1); });
    lb.addEventListener('close', function () {
      lock('lightbox', false);
      if (lastFocus) lastFocus.focus();
    });
    lb.addEventListener('click', function (e) {
      if (e.target === lb || e.target.classList.contains('lightbox-figure')) closeLightbox();
    });
    lb.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { e.preventDefault(); showSlide(current - 1); }
      else if (e.key === 'ArrowRight') { e.preventDefault(); showSlide(current + 1); }
    });
    var startX = 0, startY = 0, tracking = false;
    var fig = lb.querySelector('.lightbox-figure');
    fig.addEventListener('touchstart', function (e) {
      if (e.touches.length !== 1) return;
      tracking = true; startX = e.touches[0].clientX; startY = e.touches[0].clientY;
    }, { passive: true });
    fig.addEventListener('touchend', function (e) {
      if (!tracking) return; tracking = false;
      var dx = e.changedTouches[0].clientX - startX;
      var dy = e.changedTouches[0].clientY - startY;
      if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy) * 1.3 && gallery.length > 1) {
        showSlide(current + (dx < 0 ? 1 : -1));
      } else if (dy > 90 && Math.abs(dy) > Math.abs(dx) * 1.5) {
        closeLightbox(); // swipe down to close
      }
    }, { passive: true });
  }

  /* ---------------- i18n ---------------- */
  function setMeta(sel, attr, val) {
    var el = document.querySelector(sel);
    if (el && val != null) el.setAttribute(attr, val);
  }

  function applyLang(next, persist) {
    if (LANGS.indexOf(next) === -1) next = DEFAULT_LANG;
    lang = next;
    root.lang = lang;

    document.querySelectorAll('[data-i18n]').forEach(function (el) {
      var v = t(el.getAttribute('data-i18n'));
      if (v != null) el.textContent = v;
    });
    document.querySelectorAll('[data-i18n-attr]').forEach(function (el) {
      el.getAttribute('data-i18n-attr').split(';').forEach(function (pair) {
        var p = pair.split(':'); var v = t(p[1]);
        if (p[0] && v != null) el.setAttribute(p[0].trim(), v);
      });
    });
    document.title = t('meta.title');
    setMeta('meta[name="description"]', 'content', t('meta.description'));
    // Each language has its own URL (sv = /, fi = /?lang=fi) – keep canonical + Open Graph in step with hreflang
    var pageUrl = lang === DEFAULT_LANG ? SITE_URL : SITE_URL + '?lang=' + lang;
    setMeta('link[rel="canonical"]', 'href', pageUrl);
    setMeta('meta[property="og:url"]', 'content', pageUrl);
    setMeta('meta[property="og:title"]', 'content', t('meta.title'));
    setMeta('meta[property="og:description"]', 'content', t('meta.description'));
    setMeta('meta[property="og:locale"]', 'content', OG_LOCALE[lang]);
    setMeta('meta[property="og:locale:alternate"]', 'content', OG_LOCALE[lang === 'fi' ? 'sv' : 'fi']);

    document.querySelectorAll('img').forEach(function (img) { if (img._cfg) img.alt = altOf(img._cfg); });
    updateGalleryLabels();
    if (lb && lb.open) showSlide(current);

    document.querySelectorAll('.lang-switch [data-lang]').forEach(function (a) {
      if (a.getAttribute('data-lang') === lang) a.setAttribute('aria-current', 'true');
      else a.removeAttribute('aria-current');
    });
    var typeSel = document.getElementById('f-type');
    if (typeSel) for (var i = 1; i < typeSel.options.length; i++) typeSel.options[i].value = typeSel.options[i].textContent;
    var hidden = document.querySelector('#quote-form input[name="language"]');
    if (hidden) hidden.value = lang;

    if (persist) {
      try { localStorage.setItem('maxmet-lang', lang); } catch (e) { /* ignore */ }
      try {
        var url = new URL(location.href);
        if (lang === DEFAULT_LANG) url.searchParams.delete('lang'); else url.searchParams.set('lang', lang);
        history.replaceState(null, '', url);
      } catch (e) { /* ignore */ }
    }
  }

  function initialLang() {
    try {
      var q = new URLSearchParams(location.search).get('lang');
      if (q && LANGS.indexOf(q) > -1) return q;
    } catch (e) { /* ignore */ }
    try {
      var s = localStorage.getItem('maxmet-lang');
      if (s && LANGS.indexOf(s) > -1) return s;
    } catch (e) { /* ignore */ }
    // First visit: Finnish browsers get Finnish, everyone else Swedish
    var nl = (navigator.languages && navigator.languages[0]) || navigator.language || '';
    if (/^fi\b/i.test(nl)) return 'fi';
    return DEFAULT_LANG;
  }

  /* ---------------- Header / nav ---------------- */
  var setMenu = function () {};
  function initHeader() {
    var header = document.querySelector('.site-header');
    var nav = document.getElementById('site-nav');
    var toggle = document.querySelector('.menu-toggle');

    var onScroll = function () {
      header.classList.toggle('is-scrolled', window.scrollY > 24);
      if (window.scrollY < window.innerHeight * 0.4) {
        document.querySelectorAll('.nav-list a[aria-current]').forEach(function (a) { a.removeAttribute('aria-current'); });
      }
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    setMenu = function (open) {
      toggle.setAttribute('aria-expanded', String(open));
      nav.classList.toggle('is-open', open);
      header.classList.toggle('menu-open', open);
      lock('menu', open);
      document.dispatchEvent(new CustomEvent('maxmet:overlay', { detail: { menu: open } }));
    };
    toggle.addEventListener('click', function () { setMenu(toggle.getAttribute('aria-expanded') !== 'true'); });
    nav.addEventListener('click', function (e) { if (e.target.closest('a')) setMenu(false); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && nav.classList.contains('is-open')) { setMenu(false); toggle.focus(); }
    });
    window.matchMedia('(min-width: 1100px)').addEventListener('change', function (m) { if (m.matches) setMenu(false); });

    document.querySelectorAll('.lang-switch [data-lang]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        e.preventDefault();
        applyLang(a.getAttribute('data-lang'), true);
      });
    });

    if ('IntersectionObserver' in window) {
      var links = {};
      document.querySelectorAll('.nav-list a').forEach(function (a) { links[a.getAttribute('href').slice(1)] = a; });
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting && links[en.target.id]) {
            Object.keys(links).forEach(function (k) { links[k].removeAttribute('aria-current'); });
            links[en.target.id].setAttribute('aria-current', 'true');
          }
        });
      }, { rootMargin: '-45% 0px -50% 0px' });
      Object.keys(links).forEach(function (id) { var s = document.getElementById(id); if (s) io.observe(s); });
    }
  }

  /* ---------------- Back to top (logos + "Till början") ----------------
     Smooth scroll to the very top, closing the mobile menu first, and
     without leaving "#top" in the address bar. */
  function initTopLinks() {
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    document.querySelectorAll('a[href="#top"]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        e.preventDefault();
        setMenu(false);
        window.scrollTo({ top: 0, behavior: reduced.matches ? 'auto' : 'smooth' });
        if (location.hash) {
          try { history.replaceState(null, '', location.pathname + location.search); } catch (err) { /* ignore */ }
        }
      });
    });
  }

  /* ---------------- Reveal on scroll ---------------- */
  function initReveal() {
    var els = document.querySelectorAll('.reveal');
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      els.forEach(function (el) { el.classList.add('is-visible'); });
      return;
    }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('is-visible'); io.unobserve(en.target); }
      });
    }, { rootMargin: '0px 0px -6% 0px', threshold: 0.06 });
    els.forEach(function (el) {
      var idx = Array.prototype.indexOf.call(el.parentNode.children, el);
      if (idx > 0 && idx < 8) el.style.transitionDelay = (idx * 50) + 'ms';
      io.observe(el);
    });
  }

  /* ---------------- Quote modal ---------------- */
  function initQuoteModal() {
    var modal = document.getElementById('quote-modal');
    var form = document.getElementById('quote-form');
    var done = document.getElementById('form-done');
    if (!modal || typeof modal.showModal !== 'function') return; // old browsers: links fall back to #contact / mailto
    var typeSel = document.getElementById('f-type');
    var syncType = function () { typeSel.classList.toggle('is-empty', !typeSel.value); };
    typeSel.addEventListener('change', syncType);
    var status = form.querySelector('.form-status');
    var btn = form.querySelector('button[type="submit"]');
    var btnLabel = btn.querySelector('[data-i18n]');
    var opener = null;
    var closing = false;
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

    function resetState() {
      if (!done.hidden) form.reset();
      done.hidden = true;
      form.hidden = false;
      status.textContent = '';
      form.querySelectorAll('.is-invalid').forEach(function (f) { f.classList.remove('is-invalid'); });
      form.querySelectorAll('[aria-invalid]').forEach(function (f) { f.removeAttribute('aria-invalid'); });
    }

    function open(serviceKey) {
      if (modal.open) return;
      opener = document.activeElement;
      resetState();
      // A service row pre-selects its project type (never overrides a choice already made)
      if (serviceKey && !typeSel.value) {
        var opt = typeSel.querySelector('option[data-i18n="' + serviceKey + '"]');
        if (opt) typeSel.value = opt.value;
      }
      syncType();
      setMenu(false);
      modal.showModal();
      modal.querySelector('.modal-body').scrollTop = 0;
      lock('modal', true);
      document.dispatchEvent(new CustomEvent('maxmet:overlay', { detail: { modal: true } }));
    }

    function close() {
      if (!modal.open || closing) return;
      if (reduced.matches) { modal.close(); return; }
      closing = true;
      modal.classList.add('is-closing');
      var finish = function () {
        modal.removeEventListener('animationend', finish);
        modal.classList.remove('is-closing');
        modal.style.transform = '';
        closing = false;
        modal.close();
      };
      modal.addEventListener('animationend', finish);
      setTimeout(function () { if (closing) finish(); }, 400);
    }

    modal.addEventListener('close', function () {
      lock('modal', false);
      document.dispatchEvent(new CustomEvent('maxmet:overlay', { detail: { modal: false } }));
      if (opener && opener.focus) opener.focus({ preventScroll: true });
    });
    modal.addEventListener('cancel', function (e) { e.preventDefault(); close(); }); // Esc
    modal.addEventListener('click', function (e) {
      if (e.target === modal) close(); // tap on the dimmed backdrop
      if (e.target.closest('.modal-close, [data-close]')) close();
    });

    // Swipe the sheet down by its header to close (phones)
    var head = modal.querySelector('.modal-head');
    var y0 = null, dy = 0;
    head.addEventListener('touchstart', function (e) {
      if (e.target.closest('button')) return;
      y0 = e.touches[0].clientY; dy = 0; modal.style.transition = 'none';
    }, { passive: true });
    head.addEventListener('touchmove', function (e) {
      if (y0 == null) return;
      dy = Math.max(0, e.touches[0].clientY - y0);
      modal.style.transform = 'translateY(' + dy + 'px)';
    }, { passive: true });
    head.addEventListener('touchend', function () {
      if (y0 == null) return;
      y0 = null; modal.style.transition = '';
      if (dy > 90) { close(); } else { modal.style.transform = ''; }
    });

    // Every "Begär offert" link/button opens the modal
    document.addEventListener('click', function (e) {
      var trigger = e.target.closest('[data-quote]');
      if (!trigger) return;
      e.preventDefault();
      open(trigger.getAttribute('data-service'));
    });

    // ----- Form -----
    function showDone(titleKey, textKey) {
      form.hidden = true;
      done.hidden = false;
      done.querySelector('.form-done-title').textContent = t(titleKey);
      done.querySelector('.form-done-text').textContent = t(textKey);
      done.focus();
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var firstBad = null;
      form.querySelectorAll('[required]').forEach(function (f) {
        var valid = f.checkValidity() && f.value.trim() !== '';
        f.closest('.field').classList.toggle('is-invalid', !valid);
        if (valid) f.removeAttribute('aria-invalid'); else f.setAttribute('aria-invalid', 'true');
        if (!valid && !firstBad) firstBad = f;
      });
      if (firstBad) { status.textContent = t('form.invalid'); firstBad.focus(); return; }
      status.textContent = '';

      // Until a real endpoint is set, hand the message to the visitor's email app
      if (/YOUR_FORM_ID/.test(form.action)) {
        var d = new FormData(form);
        var lines = [d.get('name'), d.get('company'), d.get('email'), d.get('phone')].filter(function (v) { return v && String(v).trim(); });
        var body = (d.get('project_type') ? t('form.type') + ': ' + d.get('project_type') + '\n\n' : '') +
          d.get('message') + '\n\n—\n' + lines.join('\n');
        location.href = 'mailto:' + EMAIL + '?subject=' + encodeURIComponent(t('form.mailSubject')) + '&body=' + encodeURIComponent(body);
        showDone('form.mailtoTitle', 'form.mailto');
        return;
      }

      btn.disabled = true;
      btnLabel.textContent = t('form.sending');
      fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { Accept: 'application/json' }
      }).then(function (r) {
        if (!r.ok) throw new Error(r.status);
        showDone('form.successTitle', 'form.success');
      }).catch(function () {
        status.textContent = t('form.error');
      }).then(function () {
        btn.disabled = false;
        btnLabel.textContent = t('form.submit');
      });
    });

    form.addEventListener('input', function (e) {
      var field = e.target.closest('.field');
      if (field && field.classList.contains('is-invalid') && e.target.checkValidity() && e.target.value.trim()) {
        field.classList.remove('is-invalid');
        e.target.removeAttribute('aria-invalid');
      }
    });
  }

  /* ---------------- Floating call / quote (phones) ----------------
     Appears after the hero, hides over the contact section and while
     the menu or the quote modal is open. */
  function initFab() {
    var fab = document.getElementById('fab');
    var hero = document.querySelector('.hero');
    var contact = document.getElementById('contact');
    if (!fab || !hero || !contact || !('IntersectionObserver' in window)) return;
    var pastHero = false, contactInView = false, menuOpen = false, modalOpen = false;
    var links = fab.querySelectorAll('a');
    function update() {
      var show = pastHero && !contactInView && !menuOpen && !modalOpen;
      fab.classList.toggle('is-visible', show);
      fab.setAttribute('aria-hidden', String(!show));
      links.forEach(function (a) { if (show) a.removeAttribute('tabindex'); else a.setAttribute('tabindex', '-1'); });
    }
    new IntersectionObserver(function (e) {
      pastHero = !e[0].isIntersecting && e[0].boundingClientRect.top < 0; update();
    }, { rootMargin: '0px 0px -40% 0px' }).observe(hero);
    new IntersectionObserver(function (e) {
      contactInView = e[0].isIntersecting; update();
    }, { rootMargin: '0px 0px -10% 0px' }).observe(contact);
    document.addEventListener('maxmet:overlay', function (e) {
      if ('menu' in e.detail) menuOpen = e.detail.menu;
      if ('modal' in e.detail) modalOpen = e.detail.modal;
      update();
    });
  }

  /* ---------------- Boot ---------------- */
  renderSlots();
  renderGallery();
  initLightbox();
  initHeader();
  initTopLinks();
  initQuoteModal();
  initFab();
  applyLang(initialLang(), false);
  initReveal();
})();
