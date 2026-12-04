/* Carriers page: the All / A–C / D–H / I–O / P–Z buttons, which show one
   alphabetical group at a time (All is one A to Z grid with no group headings), and the carrier's name in place of a logo
   that doesn't load. */
(function () {
  var groups = document.querySelectorAll('[data-cr-group]');
  var buttons = document.querySelectorAll('[data-cr-filter]');
  var status = document.querySelector('[data-cr-status]');
  var wrap = document.querySelector('[data-cr-groups]');
  function show(key) {
    var n = 0;
    if (wrap) wrap.classList.toggle('is-all', key === 'all');   // one A to Z grid, no group headings
    for (var i = 0; i < groups.length; i++) {
      var on = key === 'all' || groups[i].getAttribute('data-cr-group') === key;
      groups[i].hidden = !on;
      if (on) n += groups[i].querySelectorAll('.cr-card').length;
    }
    for (var j = 0; j < buttons.length; j++)
      buttons[j].setAttribute('aria-pressed', String(buttons[j].getAttribute('data-cr-filter') === key));
    if (status) status.textContent = 'Showing ' + n + ' carriers';
  }
  for (var b = 0; b < buttons.length; b++)
    buttons[b].addEventListener('click', function () { show(this.getAttribute('data-cr-filter')); });

  // A link such as carriers/#travelers (the homepage carrier logos): show the
  // group that holds that card, bring it into view and outline it.
  function reveal() {
    var id = decodeURIComponent(location.hash.slice(1));
    if (!id) return;
    var card = document.getElementById(id);
    if (!card || !card.classList.contains('cr-card')) return;
    var group = card.closest('[data-cr-group]');
    if (group && group.hidden) show('all');
    var old = document.querySelectorAll('.cr-card.is-linked');
    for (var i = 0; i < old.length; i++) old[i].classList.remove('is-linked');
    card.classList.add('is-linked');
    var smooth = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    requestAnimationFrame(function () { card.scrollIntoView({ behavior: smooth ? 'smooth' : 'auto', block: 'center' }); });
  }
  reveal();
  window.addEventListener('hashchange', reveal);
  window.addEventListener('load', function () { if (location.hash) reveal(); });

  var logos = document.querySelectorAll('img[data-cr-logo]');
  function missing(img) { img.parentNode.classList.add('is-missing'); }
  for (var k = 0; k < logos.length; k++) {
    var img = logos[k];
    if (img.complete && img.naturalWidth === 0) missing(img);
    else img.addEventListener('error', missing.bind(null, img), { once: true });
  }
})();
