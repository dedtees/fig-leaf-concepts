/* Fig Leaf child theme: the approved design's behaviour on native Beaver
   Builder rows. Nothing here changes words, links or photos; editors manage
   those in the builder. It only adds the approved motion and the small
   pieces of markup that are decoration, keyed to the class names below.

     .hs-reveal              fades up as it scrolls into view
     .fl-grid-host (row)     faint grid lines behind the row, with parallax
     .c11-leaves-host (row)  drifting fig leaves behind the row
     .fls-anim-icon (Photo)  an animated SVG icon, drawn inline
     .c11-fade (column)      two Photo modules that take turns
     .vr-video (column)      Photo module linked to YouTube: play button,
                             then the privacy-enhanced player on click
     .hs-carrier (Photo)     falls back to the carrier's name
     .fls-menu-label         a menu heading that opens its list
     .translate__toggle      Google Translate, loaded only when opened
     floating "Get a Quote" and "Back to top" buttons (every page)

   No dependencies. */
(function () {
	'use strict';

	var root = document.documentElement;
	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var canObserve = 'IntersectionObserver' in window;
	var each = function (sel, fn, scope) { Array.prototype.forEach.call((scope || document).querySelectorAll(sel), fn); };

	/* ---- decoration: grid lines and leaves -------------------------------- */
	each('.fl-row.fl-grid-host', function (row) {
		if (row.querySelector(':scope > .fl-grid')) return;
		var grid = document.createElement('div');
		grid.className = 'fl-grid';
		grid.setAttribute('aria-hidden', 'true');
		grid.innerHTML = '<span class="fl-grid__lines" data-hs-px="0.15"></span>';
		row.insertBefore(grid, row.firstChild);
	});
	each('.fl-row.c11-leaves-host', function (row) {
		if (row.querySelector(':scope > .c11-leaves')) return;
		var leaves = document.createElement('div');
		leaves.className = 'c11-leaves';
		leaves.setAttribute('aria-hidden', 'true');
		leaves.innerHTML = '<span class="c11-leaf c11-leaf--a" data-hs-px="0.35"></span><span class="c11-leaf c11-leaf--b" data-hs-px="-0.2"></span>' +
			'<span class="c11-leaf c11-leaf--c" data-hs-px="0.25"></span><span class="c11-leaf c11-leaf--d" data-hs-px="-0.35"></span>';
		row.insertBefore(leaves, row.firstChild);
	});

	/* ---- animated icons: the Photo module's SVG, drawn inline -------------- */
	each('.fls-anim-icon img', function (img) {
		var src = img.currentSrc || img.src;
		if (!/\.svg(\?|$)/i.test(src) || !window.fetch) return;
		fetch(src, { credentials: 'same-origin' }).then(function (r) { return r.ok ? r.text() : ''; }).then(function (text) {
			if (!text || text.indexOf('<svg') < 0) return;
			var holder = document.createElement('div');
			holder.innerHTML = text.slice(text.indexOf('<svg'));
			var svg = holder.querySelector('svg');
			if (!svg) return;
			svg.removeAttribute('width');
			svg.removeAttribute('height');
			svg.setAttribute('aria-hidden', 'true');
			svg.setAttribute('focusable', 'false');
			// ids inside each icon stay unique on the page
			var n = Math.random().toString(36).slice(2, 7);
			each('[id]', function (el) {
				var old = el.id;
				el.id = old + '-' + n;
				each('[clip-path="url(#' + old + ')"], [mask="url(#' + old + ')"], [fill="url(#' + old + ')"]', function (u) {
					['clip-path', 'mask', 'fill'].forEach(function (a) {
						if (u.getAttribute(a) === 'url(#' + old + ')') u.setAttribute(a, 'url(#' + el.id + ')');
					});
				}, svg);
				each('use', function (u) {
					if (u.getAttribute('href') === '#' + old) u.setAttribute('href', '#' + el.id);
				}, svg);
			}, svg);
			img.replaceWith(svg);
		}).catch(function () {});
	});

	/* ---- image fallbacks ---------------------------------------------------- */
	function fallback(img) {
		if (img.dataset.failed) return;
		img.dataset.failed = '1';
		var carrier = img.closest('.hs-carrier');
		if (carrier) {
			if (!carrier.querySelector('.hs-carrier__name')) {
				var name = document.createElement('span');
				name.className = 'hs-carrier__name';
				name.textContent = img.alt;
				img.parentNode.appendChild(name);
			}
			carrier.classList.add('is-fallback');
			return;
		}
		var media = img.closest('.hs-service__media, .hs-about__media');
		if (media) media.classList.add('is-fallback');
		img.classList.add('hs-img-missing');
	}
	each('.hs-carrier img, .hs-service__media img, .hs-about__media img', function (img) {
		if (img.complete && img.naturalWidth === 0 && (img.currentSrc || img.src)) fallback(img);
		else img.addEventListener('error', function () { fallback(img); }, { once: true });
	});

	/* ---- parallax (grid lines and leaves) ----------------------------------- */
	function parallax() {
		var els = Array.prototype.slice.call(document.querySelectorAll('[data-hs-px]'));
		if (!els.length || reduceMotion) return;
		var small = window.matchMedia('(max-width: 760px)');
		var items = els.map(function (el) {
			return { el: el, host: el.closest('.hs-about__media, .hs-service__media, .fl-row, section') || el.parentElement, speed: parseFloat(el.dataset.hsPx) || 0 };
		});
		var queued = false;
		var update = function () {
			queued = false;
			var vh = window.innerHeight;
			var damp = small.matches ? 0.5 : 1;
			for (var n = 0; n < items.length; n++) {
				var it = items[n];
				var box = it.host.getBoundingClientRect();
				if (box.bottom < -vh * 0.5 || box.top > vh * 1.5) continue;
				var offset = box.top + box.height / 2 - vh / 2;
				it.el.style.transform = 'translate3d(0,' + (-offset * it.speed * damp).toFixed(1) + 'px,0)';
			}
		};
		var queue = function () { if (!queued) { queued = true; requestAnimationFrame(update); } };
		root.classList.add('hs-px-on');
		window.addEventListener('scroll', queue, { passive: true });
		window.addEventListener('resize', queue);
		update();
	}
	parallax();

	/* ---- About: the old building, then the team ----------------------------- */
	each('.c11-fade', function (media) {
		var FIRST_MS = 2200;  // the building shows this long before the team fades in
		var EACH_MS = 5000;   // then each picture shows this long
		var timer = 0, started = false;
		function flip() { media.classList.toggle('is-team'); timer = setTimeout(flip, EACH_MS); }
		function start() { if (!timer) timer = setTimeout(flip, started ? EACH_MS : FIRST_MS); started = true; }
		function stop() { clearTimeout(timer); timer = 0; }
		if (!canObserve) { start(); return; }
		new IntersectionObserver(function (entries) {
			entries.forEach(function (e) { if (e.isIntersecting) start(); else stop(); });
		}, { threshold: 0.4 }).observe(media);
	});

	/* ---- video testimonial --------------------------------------------------
	   The Photo module links to the video on YouTube (that link is the
	   fallback). With JavaScript, a play button sits on the poster and the
	   privacy-enhanced youtube-nocookie.com player loads only on click. To
	   change the video, change the Photo module's link. */
	function youtubeId(url) {
		var m = /(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/))([\w-]{11})/.exec(url || '');
		return m ? m[1] : '';
	}
	each('.vr-video', function (card) {
		var frame = card.querySelector('.vr-video__poster');
		var link = frame && frame.querySelector('a[href]');
		var poster = frame && frame.querySelector('img');
		var id = link && youtubeId(link.href);
		if (!frame || !id) return;
		var content = frame.querySelector('.fl-photo-content') || frame;

		// the video's own thumbnail, as the approved design shows it; the
		// library photo stays if YouTube has none
		if (poster) {
			var tries = ['maxresdefault', 'hqdefault'], local = poster.currentSrc || poster.src, localSet = poster.getAttribute('srcset');
			var next = function () {
				var name = tries.shift();
				if (!name) { poster.onerror = null; poster.onload = null; poster.src = local; if (localSet) poster.setAttribute('srcset', localSet); return; }
				poster.removeAttribute('srcset');
				poster.src = 'https://i.ytimg.com/vi/' + id + '/' + name + '.jpg';
			};
			poster.onload = function () { if (poster.naturalWidth <= 120) next(); else { poster.onload = null; poster.onerror = null; } };
			poster.onerror = next;
			next();
		}

		var play = document.createElement('button');
		play.type = 'button';
		play.className = 'vr-video__play';
		play.setAttribute('aria-label', 'Play the video testimonial');
		play.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13l11-6.5z" fill="currentColor"/></svg>';
		link.setAttribute('tabindex', '-1');
		link.setAttribute('aria-hidden', 'true');
		link.addEventListener('click', function (e) { e.preventDefault(); play.click(); });
		content.appendChild(play);

		play.addEventListener('click', function () {
			var iframe = document.createElement('iframe');
			iframe.className = 'vr-video__media';
			iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) + '?autoplay=1&rel=0&playsinline=1';
			iframe.title = 'Video testimonial from a Fig Leaf client';
			iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
			iframe.allowFullscreen = true;
			iframe.referrerPolicy = 'strict-origin-when-cross-origin';
			content.appendChild(iframe);
			card.classList.add('is-playing');
			iframe.focus();
		});
	});

	/* ---- menu headings that open a list (Personal / Business Insurance) ---- */
	each('.fls-menu-label', function (li) {
		var label = li.querySelector('a');
		if (!label) return;
		label.setAttribute('role', 'button');
		label.addEventListener('click', function (e) {
			e.preventDefault();
			var toggle = li.querySelector('.fl-menu-toggle');
			if (toggle && window.getComputedStyle(toggle).display !== 'none') toggle.click();
		});
	});

	/* ---- language (Google Translate loads only when opened) ----------------- */
	each('.translate', function (box) {
		var toggle = box.querySelector('.translate__toggle');
		var panel = box.querySelector('.translate__panel');
		var target = box.querySelector('.translate__element');
		if (!toggle || !panel || !target) return;
		if (!target.id) target.id = 'fls-translate-element';
		var loaded = false;
		window.figleafTranslateInit = function () {
			/* global google */
			new google.translate.TranslateElement({ pageLanguage: 'en', layout: google.translate.TranslateElement.InlineLayout.SIMPLE }, target.id);
		};
		function set(open) {
			toggle.setAttribute('aria-expanded', String(open));
			panel.hidden = !open;
			if (open && !loaded) {
				loaded = true;
				var s = document.createElement('script');
				s.src = 'https://translate.google.com/translate_a/element.js?cb=figleafTranslateInit';
				s.async = true;
				s.onerror = function () {
					var msg = panel.querySelector('.translate__loading');
					if (msg) msg.textContent = 'Translation is unavailable right now.';
				};
				document.head.appendChild(s);
			}
		}
		toggle.addEventListener('click', function () { set(toggle.getAttribute('aria-expanded') !== 'true'); });
		document.addEventListener('click', function (e) { if (!panel.hidden && !box.contains(e.target)) set(false); });
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && !panel.hidden) { set(false); toggle.focus(); }
		});
	});

	/* ---- floating Get a Quote and Back to top -------------------------------
	   Get a Quote goes where the header's Get a Quote button goes. */
	(function () {
		if (document.querySelector('.fla')) return;
		var cta = document.querySelector('.fls-header-cta a[href]');
		var href = cta ? cta.getAttribute('href') : '/crq-form/';
		var box = document.createElement('div');
		box.className = 'fla fla--b';
		box.setAttribute('role', 'complementary');
		box.setAttribute('aria-label', 'Quick actions');
		box.innerHTML = '<a class="fla__quote"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3.5h8M7 3.5h10a1.5 1.5 0 0 1 1.5 1.5v14.5A1.5 1.5 0 0 1 17 21H7a1.5 1.5 0 0 1-1.5-1.5V5A1.5 1.5 0 0 1 7 3.5z"/><path d="M9 9h6M9 13h6M9 17h3"/></svg>Get a Quote</a>' +
			'<button type="button" class="fla__top" aria-label="Back to top"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M5.5 11.5 12 5l6.5 6.5"/></svg></button>';
		var quote = box.querySelector('.fla__quote');
		quote.setAttribute('href', href);
		document.body.appendChild(box);
		document.body.classList.add('fla-bar');

		var top = box.querySelector('.fla__top');
		var ticking = false;
		function update() {
			ticking = false;
			var y = window.pageYOffset || root.scrollTop;
			top.classList.toggle('is-shown', y > Math.min(600, window.innerHeight * 0.8));
		}
		window.addEventListener('scroll', function () {
			if (!ticking) { ticking = true; window.requestAnimationFrame(update); }
		}, { passive: true });
		update();
		top.addEventListener('click', function (e) {
			window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
			if (e.detail !== 0) return;
			var first = document.querySelector('.fl-screen-reader-text, header a[href]');
			if (first) { try { first.focus({ preventScroll: true }); } catch (err) { first.focus(); } }
		});

		// a Get a Quote that points at a form on this page steps aside while it is on screen
		var form = href.charAt(0) === '#' ? document.getElementById(href.slice(1)) : null;
		if (form && canObserve) {
			new IntersectionObserver(function (entries) {
				var on = entries[0].isIntersecting;
				quote.classList.toggle('is-away', on);
				if (on) quote.setAttribute('tabindex', '-1'); else quote.removeAttribute('tabindex');
			}, { threshold: 0.25 }).observe(form);
		}
	}());

	/* ---- reveal on scroll ---------------------------------------------------- */
	if (!canObserve || reduceMotion) return;
	var reveals = document.querySelectorAll('.hs-reveal');
	if (!reveals.length) return;
	root.classList.add('hs-js');
	var revealObserver = new IntersectionObserver(function (entries) {
		entries.forEach(function (entry) {
			if (!entry.isIntersecting) return;
			revealObserver.unobserve(entry.target);
			// stagger items that come into view together, like a row of cards
			var siblings = entry.target.parentElement ? entry.target.parentElement.children : [];
			var index = Array.prototype.indexOf.call(siblings, entry.target);
			entry.target.style.transitionDelay = Math.min(index % 6, 5) * 70 + 'ms';
			entry.target.classList.add('is-in');
		});
	}, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
	for (var r = 0; r < reveals.length; r++) revealObserver.observe(reveals[r]);
	window.addEventListener('load', function () {
		for (var k = 0; k < reveals.length; k++) {
			if (reveals[k].getBoundingClientRect().bottom < 0) reveals[k].classList.add('is-in');
		}
	});
}());
