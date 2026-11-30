/* bb.q Chicken Europe — "Where is bb.q Chicken?" world map pop-up.
 *
 * Every link to "#world-map" (the Markets section's second button by default) opens a dialog built from
 * <template id="world-map-content"> (templates/world-map.php, texts and countries in Website settings).
 * The map (assets/svg/world-map.svg, one shape per country with data-c="<ISO alpha-3>", dots for the small
 * countries) loads on the first open; the countries in data-countries are coloured. Hovering or focusing a
 * country in the list lights it up on the map; hovering a coloured country shows its name.
 * Same dialog behaviour as the application pop-up (apply.js): focus stays inside, Esc and the backdrop
 * close it, the page behind is inert and doesn't scroll. A page opened at …#world-map opens it straight away.
 */
(function () {
  'use strict';

  var doc = document;
  var html = doc.documentElement;
  var body = doc.body;
  var tpl = doc.getElementById('world-map-content');
  if (!tpl || !('content' in tpl)) return;

  var mqReduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  var ICON_CLOSE = '<svg viewBox="0 0 14 14" fill="none" aria-hidden="true"><path d="M2 2l10 10M12 2 2 12" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';

  var modal, dialog, scroller, figure, canvas, tip;
  var isOpen = false, lastTrigger = null, inerted = [], closeTimer = null, mapLoaded = false;
  var names = {};

  function build() {
    modal = doc.createElement('div');
    modal.className = 'world-modal';
    modal.hidden = true;
    modal.innerHTML =
      '<div class="world-modal__backdrop" data-world-close></div>' +
      '<div class="world-modal__scroller">' +
        '<div class="world-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="world-map-title" tabindex="-1">' +
          '<button class="world-modal__close" type="button" aria-label="Close" data-world-close>' + ICON_CLOSE + '</button>' +
        '</div>' +
      '</div>';
    dialog = modal.querySelector('.world-modal__dialog');
    scroller = modal.querySelector('.world-modal__scroller');
    dialog.appendChild(doc.importNode(tpl.content, true));
    figure = dialog.querySelector('.world-modal__map');
    canvas = dialog.querySelector('.world-modal__canvas');
    tip = dialog.querySelector('.world-modal__tip');
    dialog.querySelectorAll('.world-modal__region li[data-c]').forEach(function (li) {
      names[li.getAttribute('data-c')] = li.textContent.trim();
      li.tabIndex = 0;
    });
    body.appendChild(modal);

    modal.addEventListener('click', function (e) {
      // a click on the dark area around the card (the scroller) closes too
      if (e.target.closest('[data-world-close]') || e.target === scroller) close();
    });

    // list ⇄ map
    var regions = dialog.querySelector('.world-modal__regions');
    if (regions) {
      ['mouseover', 'focusin'].forEach(function (type) {
        regions.addEventListener(type, function (e) {
          var li = e.target.closest('li[data-c]');
          if (li) hot(li.getAttribute('data-c'));
        });
      });
      ['mouseout', 'focusout'].forEach(function (type) {
        regions.addEventListener(type, function (e) {
          var li = e.target.closest('li[data-c]');
          if (li) hot(null);
        });
      });
    }
    canvas.addEventListener('mousemove', function (e) {
      var shape = e.target.closest && e.target.closest('[data-c].is-on');
      if (!shape) { tip.hidden = true; return; }
      var name = names[shape.getAttribute('data-c')];
      if (!name) { tip.hidden = true; return; }
      var box = figure.getBoundingClientRect();
      tip.textContent = name;
      tip.hidden = false;
      tip.style.left = (e.clientX - box.left) + 'px';
      tip.style.top = (e.clientY - box.top) + 'px';
    });
    canvas.addEventListener('mouseleave', function () { tip.hidden = true; });
  }

  function hot(code) {
    if (!mapLoaded) return;
    canvas.querySelectorAll('.is-hot').forEach(function (el) { el.classList.remove('is-hot'); });
    if (code) canvas.querySelectorAll('[data-c="' + code + '"]').forEach(function (el) { el.classList.add('is-hot'); });
  }

  function loadMap() {
    if (mapLoaded || !figure) return;
    var src = figure.getAttribute('data-world-svg');
    if (!src || !window.fetch) return;
    mapLoaded = true;
    fetch(src, { credentials: 'same-origin' }).then(function (r) {
      if (!r.ok) throw new Error(r.status);
      return r.text();
    }).then(function (svg) {
      canvas.innerHTML = svg;
      var on = (figure.getAttribute('data-countries') || '').split(/\s+/).filter(Boolean);
      on.forEach(function (code) {
        canvas.querySelectorAll('[data-c="' + code + '"]').forEach(function (el) { el.classList.add('is-on'); });
      });
      figure.classList.add('is-loaded');
    }).catch(function () {
      mapLoaded = false; // the list still shows every country; try again on the next open
    });
  }

  function isVisible(el) {
    return !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);
  }

  function closeMenus() {
    doc.querySelectorAll('[data-dropdown].is-open').forEach(function (dd) {
      dd.classList.remove('is-open');
      var b = dd.querySelector('[aria-expanded]');
      if (b) b.setAttribute('aria-expanded', 'false');
    });
    var burger = doc.querySelector('[data-burger][aria-expanded="true"]');
    if (burger) burger.click(); // the mobile menu closes the way it normally does
  }

  function open(trigger) {
    if (!modal) build();
    if (isOpen) return;
    isOpen = true;
    lastTrigger = trigger || null;
    clearTimeout(closeTimer);
    closeMenus();
    loadMap();
    modal.hidden = false;
    html.classList.add('world-modal-open');
    inerted = [];
    Array.prototype.forEach.call(body.children, function (el) {
      if (el === modal || el.tagName === 'SCRIPT' || el.inert) return;
      el.inert = true;
      inerted.push(el);
    });
    scroller.scrollTop = 0;
    void modal.offsetWidth; // start the enter transition from the initial state
    modal.classList.add('is-open');
    dialog.focus({ preventScroll: true });
    doc.addEventListener('keydown', onKeydown, true);
  }

  function close() {
    if (!isOpen) return;
    isOpen = false;
    doc.removeEventListener('keydown', onKeydown, true);
    modal.classList.remove('is-open');
    inerted.forEach(function (el) { el.inert = false; });
    inerted = [];
    tip.hidden = true;
    hot(null);
    function finish() {
      modal.hidden = true;
      html.classList.remove('world-modal-open');
    }
    if (mqReduce.matches) finish();
    else closeTimer = setTimeout(finish, 300);
    if (window.location.hash === '#world-map' && window.history.replaceState) {
      window.history.replaceState(null, '', window.location.pathname + window.location.search);
    }
    if (lastTrigger && doc.contains(lastTrigger)) {
      try { lastTrigger.focus({ preventScroll: true }); } catch (e) { /* ignore */ }
    }
  }

  function onKeydown(e) {
    if (e.key === 'Escape' || e.key === 'Esc') {
      e.preventDefault();
      close();
      return;
    }
    if (e.key !== 'Tab') return;
    var items = Array.prototype.filter.call(
      dialog.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'),
      isVisible
    );
    if (!items.length) { e.preventDefault(); return; }
    var first = items[0];
    var last = items[items.length - 1];
    var active = doc.activeElement;
    if (e.shiftKey && (active === first || active === dialog || !dialog.contains(active))) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && (active === last || !dialog.contains(active))) {
      e.preventDefault();
      first.focus();
    }
  }

  // Every link to #world-map (on this page or on another page of the site) opens the pop-up here
  doc.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var link = e.target.closest && e.target.closest('a[href]');
    if (!link) return;
    var href = link.getAttribute('href') || '';
    if (href.slice(-10) !== '#world-map') return;
    var url;
    try { url = new URL(link.href, window.location.href); } catch (err) { return; }
    if (url.origin !== window.location.origin || url.pathname !== window.location.pathname) return; // another page: it opens there
    e.preventDefault();
    open(link);
  });

  // Start loading the map as soon as a pointer or the keyboard reaches a trigger, so it is there on click
  function warm(e) {
    var link = e.target.closest && e.target.closest('a[href$="#world-map"]');
    if (!link) return;
    doc.removeEventListener('pointerover', warm);
    doc.removeEventListener('focusin', warm);
    if (!modal) build();
    loadMap();
  }
  doc.addEventListener('pointerover', warm);
  doc.addEventListener('focusin', warm);

  if (window.location.hash === '#world-map') open(null);
})();
