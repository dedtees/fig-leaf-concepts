/* Fig Leaf: small enhancements on top of regular WordPress blocks.
   - Homepage hero cards: hover, tap or focus a card to open it; they also rotate on their own.
   - Carriers page: A–C, D–H, I–O, P–Z filter buttons, built from the carrier cards.
   - Video testimonial: plays in place (privacy-enhanced YouTube) instead of leaving the page.
   - Quote form: shows the boat fields only when Boat Insurance is picked. */
(function () {
	'use strict';
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* ---------- Hero cards ---------- */
	document.querySelectorAll('.fl-hero-cards').forEach(function (wrap) {
		var cards = Array.prototype.slice.call(wrap.querySelectorAll('.fl-hero-card'));
		if (!cards.length) return;
		var hero = wrap.closest('.fl-home-hero');
		var word = hero ? hero.querySelector('.fl-hero__title mark') : null;
		var timer = null;
		var current = 0;

		function wordFor(card) {
			var tag = card.querySelector('.fl-card-tag');
			var w = tag ? tag.textContent.trim().toLowerCase() : '';
			return w === 'auto' ? 'car' : w;
		}
		function show(i) {
			current = i;
			cards.forEach(function (c, n) {
				c.classList.toggle('is-active', n === i);
				c.setAttribute('aria-expanded', n === i ? 'true' : 'false');
			});
			if (word) {
				var w = wordFor(cards[i]);
				if (w) word.textContent = w + '.';
			}
		}
		function start() {
			if (reduce || timer) return;
			timer = window.setInterval(function () { show((current + 1) % cards.length); }, 5000);
		}
		function stop() { window.clearInterval(timer); timer = null; }

		cards.forEach(function (card, i) {
			card.setAttribute('tabindex', '0');
			card.setAttribute('role', 'button');
			card.addEventListener('mouseenter', function () { show(i); });
			card.addEventListener('focusin', function () { show(i); });
			card.addEventListener('click', function (e) {
				if (!card.classList.contains('is-active')) { e.preventDefault(); show(i); }
			});
			card.addEventListener('keydown', function (e) {
				if ((e.key === 'Enter' || e.key === ' ') && e.target === card) {
					e.preventDefault();
					var link = card.querySelector('.fl-card-link a');
					if (card.classList.contains('is-active') && link) link.click(); else show(i);
				}
			});
		});
		wrap.addEventListener('mouseenter', stop);
		wrap.addEventListener('mouseleave', start);
		wrap.addEventListener('focusin', stop);
		show(0);
		start();
	});

	/* ---------- Carrier filter ---------- */
	document.querySelectorAll('.fl-carriers').forEach(function (grid) {
		var cards = Array.prototype.slice.call(grid.querySelectorAll('.fl-carrier'));
		if (cards.length < 6) return;
		var ranges = [['All carriers', null], ['A–C', 'abc'], ['D–H', 'defgh'], ['I–O', 'ijklmno'], ['P–Z', 'pqrstuvwxyz']];
		function letter(card) {
			var h = card.querySelector('h3, h2, h4');
			var name = h ? h.textContent.trim().replace(/^the\s+/i, '') : '';
			return name.charAt(0).toLowerCase();
		}
		var bar = document.createElement('div');
		bar.className = 'fl-carrier-filter';
		bar.setAttribute('role', 'group');
		bar.setAttribute('aria-label', 'Show carriers by name');
		var status = document.createElement('p');
		status.className = 'screen-reader-text';
		status.setAttribute('aria-live', 'polite');
		var buttons = ranges.map(function (r, idx) {
			var count = cards.filter(function (c) { return !r[1] || r[1].indexOf(letter(c)) > -1; }).length;
			var b = document.createElement('button');
			b.type = 'button';
			b.setAttribute('aria-pressed', idx === 0 ? 'true' : 'false');
			b.innerHTML = r[0] + ' <span>' + count + '</span>';
			b.addEventListener('click', function () {
				buttons.forEach(function (o) { o.setAttribute('aria-pressed', o === b ? 'true' : 'false'); });
				var shown = 0;
				cards.forEach(function (c) {
					var on = !r[1] || r[1].indexOf(letter(c)) > -1;
					c.hidden = !on;
					if (on) shown++;
				});
				status.textContent = 'Showing ' + shown + ' carriers';
			});
			if (!count && idx) b.disabled = true;
			bar.appendChild(b);
			return b;
		});
		grid.parentNode.insertBefore(bar, grid);
		grid.parentNode.insertBefore(status, grid);
	});

	/* ---------- Video testimonial ---------- */
	document.querySelectorAll('.fl-video__poster a').forEach(function (a) {
		var m = a.href.match(/(?:embed\/|watch\?v=|youtu\.be\/)([\w-]{6,})/);
		if (!m) return;
		a.addEventListener('click', function (e) {
			e.preventDefault();
			var f = document.createElement('iframe');
			f.src = 'https://www.youtube-nocookie.com/embed/' + m[1] + '?autoplay=1&rel=0&playsinline=1';
			f.title = 'Video testimonial from a Fig Leaf client';
			f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
			f.allowFullscreen = true;
			a.parentNode.replaceChild(f, a);
		});
	});

	/* ---------- Quote form: boat fields ---------- */
	document.querySelectorAll('.fl-form').forEach(function (form) {
		var type = form.querySelector('[data-fl-type]');
		var boat = form.querySelector('[data-fl-boat]');
		if (!type || !boat) return;
		function sync() { boat.hidden = type.value !== 'Boat Insurance'; }
		type.addEventListener('change', sync);
		sync();
	});
})();
