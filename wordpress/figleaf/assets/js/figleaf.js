/* Fig Leaf: small enhancements on top of regular WordPress blocks.
   - Homepage hero cards: hover, tap or focus a card to open it; they also rotate on their own.
   - Carriers page: A–C, D–H, I–O, P–Z filter buttons, built from the carrier cards.
   - Video testimonial: plays in place (privacy-enhanced YouTube) instead of leaving the page.
   - Quote form: shows the boat fields only when Boat Insurance is picked.
   - Sections with the fl-leaves class: fig leaves drift against the scroll, and the grid with them.
   - Stats (fl-stat__value): the bold number counts up when it scrolls into view.
     The number is read from the text, so "20+", "1,000s" or "5" can be edited as normal text. */
(function (run) {
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run);
	else run();
})(function () {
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

	/* ---------- Drifting fig leaves ---------- */
	// Every section with the "fl-leaves" class gets four leaf shapes. Each one
	// moves at its own speed as the page scrolls, measured from the middle of
	// the section: positive speeds lag behind, negative ones rush ahead.
	var LEAVES = [['a', 0.35], ['b', -0.2], ['c', 0.25], ['d', -0.35]];
	var drift = [];
	document.querySelectorAll('.fl-leaves').forEach(function (section) {
		var layer = document.createElement('div');
		layer.className = 'fl-leaves__layer';
		layer.setAttribute('aria-hidden', 'true');
		LEAVES.forEach(function (l) {
			var leaf = document.createElement('span');
			leaf.className = 'fl-leaf fl-leaf--' + l[0];
			layer.appendChild(leaf);
			drift.push({ el: leaf, host: section, speed: l[1] });
		});
		section.appendChild(layer);
		section.classList.add('has-leaf-layer');
		if (section.classList.contains('fl-grid-bg')) drift.push({ host: section, speed: 0.15, grid: true });
	});
	if (drift.length && !reduce) {
		var small = window.matchMedia('(max-width: 760px)');
		var queued = false;
		var update = function () {
			queued = false;
			var vh = window.innerHeight;
			var damp = small.matches ? 0.5 : 1;
			drift.forEach(function (it) {
				var box = it.host.getBoundingClientRect();
				if (box.bottom < -vh * 0.5 || box.top > vh * 1.5) return;
				var y = (-(box.top + box.height / 2 - vh / 2) * it.speed * damp).toFixed(1);
				if (it.grid) it.host.style.backgroundPosition = 'center ' + y + 'px';
				else it.el.style.transform = 'translate3d(0,' + y + 'px,0)';
			});
		};
		var queue = function () { if (!queued) { queued = true; requestAnimationFrame(update); } };
		window.addEventListener('scroll', queue, { passive: true });
		window.addEventListener('resize', queue);
		update();
	}

	/* ---------- Counting stats ---------- */
	// Reads the number from the bold text ("20+", "1,000s", "5"), counts up
	// from zero when it comes into view, and keeps whatever is around it.
	var counters = [];
	var digitNode = function (root) {
		var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
		for (var n = walker.nextNode(); n; n = walker.nextNode()) if (/\d/.test(n.nodeValue)) return n;
		return null;
	};
	document.querySelectorAll('.fl-stat__value, .fl-count').forEach(function (box) {
		var node = digitNode(box);
		if (!node) return;
		var m = node.nodeValue.match(/^(\D*?)(\d[\d,]*(?:\.\d+)?)([\s\S]*)$/);
		if (!m) return;
		var num = m[2].replace(/,/g, '');
		counters.push({
			el: node.parentNode, node: node, before: m[1], after: m[3], target: parseFloat(num),
			decimals: num.indexOf('.') > -1 ? num.split('.')[1].length : 0,
			commas: m[2].indexOf(',') > -1, text: node.nodeValue
		});
	});
	function countUp(c) {
		var start = null;
		var format = function (n) {
			return c.before + n.toLocaleString('en-US', { minimumFractionDigits: c.decimals, maximumFractionDigits: c.decimals, useGrouping: c.commas }) + c.after;
		};
		var frame = function (t) {
			if (start === null) start = t;
			var p = Math.min(1, (t - start) / 1400);
			c.node.nodeValue = p < 1 ? format(c.target * (1 - Math.pow(1 - p, 3))) : c.text;
			if (p < 1) requestAnimationFrame(frame);
		};
		c.node.nodeValue = format(0);
		requestAnimationFrame(frame);
	}
	if (counters.length && !reduce && 'IntersectionObserver' in window) {
		var countObserver = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (!entry.isIntersecting) return;
				countObserver.unobserve(entry.target);
				counters.forEach(function (c) { if (c.el === entry.target && !c.done) { c.done = true; countUp(c); } });
			});
		}, { threshold: 0.6 });
		counters.forEach(function (c) {
			// keep the box from changing width while the digits run
			if (!c.el.classList.contains('fl-stat__value')) {
				c.el.style.display = 'inline-block';
				c.el.style.minWidth = c.el.getBoundingClientRect().width + 'px';
			}
			countObserver.observe(c.el);
		});
	}
});
