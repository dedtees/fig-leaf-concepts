// Compare the approved reference with the Beaver Builder stand-in, section by
// section: element boxes (page coordinates) and key computed styles.
// usage: node compare.js [width ...]   (default 1440 834 390)
const { chromium } = require('playwright');
const REF = 'http://127.0.0.1:8765/home/user/fig-leaf-concepts/approved-ref.html';
const MOCK = 'http://127.0.0.1:8765/tmp/mock/home.html';
const T = (a, b) => [a, b];
const PAIRS = [
  ['header', '.site-header', 'header[data-type=header]'],
  ['utility', '.utility', '.fls-utility'],
  ['badge', '.office-badge__toggle', '.office-badge__toggle'],
  ['bell', '.office-bell__toggle', '.office-bell__toggle'],
  ['util-address', '.utility__item:not(.utility__phone):not(.translate__toggle)', '.fls-utility__item--pin'],
  ['util-phone', '.utility__phone', '.fls-utility__item--phone'],
  ['util-lang', '.translate__toggle', '.translate__toggle'],
  ['logo', '.site-header__logo', '.fls-logo img'],
  ['nav-link', '.site-nav__list > li > .site-nav__link', '.fls-mainbar .menu > li:not(.fls-menu-cta) > a, .fls-mainbar .menu > li > .fl-has-submenu-container > a'],
  ['nav-toggle', '.site-nav__sub-toggle', '.fls-mainbar .menu > li .fl-menu-toggle'],
  ['cta', '.site-header__cta', '.fls-header-cta a.fl-button'],
  ['call-btn', '.site-header__call', '.fls-header-call a'],
  ['menu-btn', '.site-header__menu', '.fls-mainbar .fl-menu-mobile-toggle'],
  ['hero', '.hero', '.hero'],
  ['hero-title', '.hero__title', '.hero__title'],
  ['hero-sub', '.hero__subhead', '.hero__subhead'],
  ['hero-cta', '.hero__cta', '.hero__cta'],
  ['scene', '.scene', '.scene'],
  ['coverage', '.hs-coverage', '.hs-coverage'],
  ['stats', '.hs-stats', '.hs-stats'],
  ['stat-val', '.hs-stat__value', '.hs-stat .fl-number-string'],
  ['stat-lbl', '.hs-stat__label', '.hs-stat .fl-number-after-text'],
  ['split-title', '.hs-split__title', '.hs-split__title'],
  ['split-text', '.hs-split__text', '.hs-split__text'],
  ['line', '.hs-line', '.hs-line'],
  ['line-icon', '.hs-line__icon', '.hs-line .hs-line__icon'],
  ['line-title', '.hs-coverage .hs-line__title', '.hs-coverage .hs-line__title'],
  ['line-p', '.hs-line__body p', '.hs-line__body p:first-child'],
  ['line-more', '.hs-line .hs-more', '.hs-line .hs-more'],
  ['bundle', '.hs-bundle', '.hs-bundle'],
  ['bundle-box', '.hs-bundle .hs-split', '.hs-bundle .hs-split'],
  ['bundle-btn', '.hs-bundle .hs-btn', '.hs-bundle .hs-btn a.fl-button'],
  ['about', '.hs-about-section', '.hs-about-section'],
  ['about-media', '.hs-about__media', '.hs-about__media'],
  ['about-tag', '.c11-fade__tag', '.c11-fade__building .fl-photo-caption'],
  ['about-h', '.hs-about__body .hs-heading', '.hs-about__body .hs-heading'],
  ['about-p', '.hs-about__body p', '.hs-about__text p'],
  ['about-btn', '.hs-about__body .hs-btn', '.hs-about__body .hs-btn a.fl-button'],
  ['services', '.hs-services', '.hs-services'],
  ['service', '.hs-service', '.hs-service'],
  ['service-media', '.hs-service__media', '.hs-service__media'],
  ['service-title', '.hs-service .hs-line__title', '.hs-service .hs-line__title'],
  ['service-p', '.hs-service__body p', '.hs-service__body p:first-child'],
  ['reviews', '.hs-reviews', '.hs-reviews'],
  ['score', '.hs-reviews__score', '.hs-reviews__score'],
  ['actions', '.hs-reviews__actions', '.hs-reviews__actions'],
  ['video', '.vr-video', '.vr-video'],
  ['video-frame', '.vr-video__frame', '.vr-video__poster'],
  ['video-cap', '.vr-video__cap', '.vr-video__cap'],
  ['play', '.vr-video__play', '.vr-video__play'],
  ['review', '.hs-review', '.hs-review'],
  ['review-text', '.hs-review__text p', '.hs-review__text p'],
  ['review-author', '.hs-review__author', '.hs-review__author'],
  ['review-more', '.hs-review__more', '.hs-review__more'],
  ['carousel-more', '.vr-carousel__more', '.vr-carousel__more'],
  ['carriers', '.hs-carriers', '.hs-carriers'],
  ['carrier-grid', '.hs-carriers__grid', '.hs-carriers__grid'],
  ['carrier', '.hs-carrier', '.hs-carrier'],
  ['footer', '.hs-footer', 'footer[data-type=footer]'],
  ['f-logo', '.hs-footer__logo', '.hs-footer__logo img'],
  ['f-intro', '.hs-footer__brand > p', '.hs-footer__intro p'],
  ['f-contact', '.hs-footer__contact', '.hs-footer__contact'],
  ['f-head', '.hs-footer__head', '.hs-footer__head'],
  ['f-li', '.hs-footer__col li', '.hs-footer__menu li'],
  ['f-badge', '.hs-footer__badges img', '.hs-footer__badge img'],
  ['f-social', '.hs-footer__social', '.hs-footer__social'],
  ['f-bottom', '.hs-footer__bottom', '.hs-footer__bottom .fl-row-content'],
];
const PROPS = ['fontFamily', 'fontSize', 'fontWeight', 'lineHeight', 'letterSpacing', 'color', 'backgroundColor', 'borderTop', 'borderRadius', 'textTransform', 'paddingTop', 'paddingLeft'];

async function grab(page, url, w, side) {
  await page.goto(url, { waitUntil: 'load' });
  await page.waitForTimeout(800);
  await page.evaluate(async () => { for (let y = 0; y < document.documentElement.scrollHeight; y += 600) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 60)); } window.scrollTo(0, 0); });
  await page.waitForTimeout(900);
  await page.evaluate(() => {
    document.querySelectorAll('.hs-reveal').forEach(e => { e.classList.add('is-in'); e.style.transition = 'none'; e.style.transitionDelay = '0s'; });
    document.querySelectorAll('[data-hs-px]').forEach(e => { e.style.transform = 'none'; });
    document.querySelectorAll('.fla').forEach(e => e.style.display = 'none');
  });
  await page.waitForTimeout(400);
  return page.evaluate(([pairs, props, side]) => {
    const out = {};
    for (const p of pairs) {
      const sel = side === 0 ? p[1] : p[2];
      let els = [];
      try { els = [...document.querySelectorAll(sel)]; } catch (e) { }
      els = els.filter(e => { const r = e.getBoundingClientRect(); return r.width || r.height; });
      out[p[0]] = els.slice(0, 30).map(e => {
        const r = e.getBoundingClientRect(); const cs = getComputedStyle(e);
        const st = {}; for (const k of props) st[k] = cs[k];
        return { x: Math.round(r.left), y: Math.round(r.top + scrollY), w: Math.round(r.width), h: Math.round(r.height), st, text: (e.textContent || '').trim().slice(0, 30) };
      });
    }
    return out;
  }, [PAIRS, PROPS, side]);
}

(async () => {
  const widths = process.argv.slice(2).map(Number).filter(Boolean);
  const b = await chromium.launch();
  for (const w of (widths.length ? widths : [1440, 834, 390])) {
    const pr = await b.newPage({ viewport: { width: w, height: 900 } });
    const pm = await b.newPage({ viewport: { width: w, height: 900 } });
    const R = await grab(pr, REF, w, 0);
    const M = await grab(pm, MOCK, w, 1);
    await pr.screenshot({ path: `/tmp/cmp/out/ref-${w}.png`, fullPage: true });
    await pm.screenshot({ path: `/tmp/cmp/out/mock-${w}.png`, fullPage: true });
    console.log(`\n===== ${w}px  ref page h=${await pr.evaluate(() => document.documentElement.scrollHeight)} mock page h=${await pm.evaluate(() => document.documentElement.scrollHeight)}`);
    for (const p of PAIRS) {
      const a = R[p[0]], m = M[p[0]];
      if (!a.length && !m.length) continue;
      if (a.length !== m.length) console.log(`  ${p[0]}: count ref ${a.length} mock ${m.length}`);
      const n = Math.min(a.length, m.length);
      for (let i = 0; i < n; i++) {
        const d = [];
        for (const k of ['x', 'y', 'w', 'h']) if (Math.abs(a[i][k] - m[i][k]) > 1) d.push(`${k} ${a[i][k]}→${m[i][k]}`);
        for (const k of PROPS) if (a[i].st[k] !== m[i].st[k]) d.push(`${k} [${a[i].st[k]}]→[${m[i].st[k]}]`);
        if (d.length) console.log(`  ${p[0]}[${i}] ${d.join('; ')}`);
        if (i >= 2 && d.length === 0) break;
      }
    }
    await pr.close(); await pm.close();
  }
  await b.close();
})();
