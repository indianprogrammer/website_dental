(function () {
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var observer = null;

  function revealAll() {
    document.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('is-visible'); });
  }

  function observeReveals(root) {
    if (reduceMotion || !('IntersectionObserver' in window)) { revealAll(); return; }
    if (!observer) {
      observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      }, { rootMargin: '0px 0px -40px 0px', threshold: 0.06 });
    }
    (root || document).querySelectorAll('.reveal:not(.is-visible)').forEach(function (el) { observer.observe(el); });
  }

  function syncHeader() {
    var header = document.querySelector('.site-header');
    if (header) header.classList.toggle('scrolled', window.scrollY > 8);
  }

  document.addEventListener('DOMContentLoaded', function () {
    observeReveals(document);
    syncHeader();
    window.addEventListener('scroll', syncHeader, { passive: true });
  });

  document.body.addEventListener('htmx:afterSwap', function (evt) {
    if (evt.detail.target && evt.detail.target.classList.contains('lead-form')) {
      var el = evt.detail.target;
      if (el.classList.contains('form-error') || el.classList.contains('rounded-2xl')) {
        el.setAttribute('hx-swap', 'outerHTML');
      }
    }
    observeReveals(evt.detail.target);
    syncHeader();
  });

  // Open the device's native map application for clinic directions.
  // Android: geo: URI (intent chooser → Google Maps / Waze / installed map app).
  // iOS / iPadOS: maps.apple.com directions universal link → Apple Maps app.
  // Desktop / other: Google Maps directions in a new tab (default anchor behaviour).
  function isIOS(ua, platform, touchPoints) {
    return /iP(hone|od|ad)/i.test(ua) || (platform === 'MacIntel' && touchPoints > 1);
  }

  function isAndroid(ua) {
    return /Android/i.test(ua);
  }

  document.addEventListener('click', function (evt) {
    var link = evt.target && evt.target.closest ? evt.target.closest('a[data-navigate]') : null;
    if (!link) return;
    var ua = navigator.userAgent || '';
    var platform = navigator.platform || '';
    var touchPoints = navigator.maxTouchPoints || 0;
    var target = null;
    if (isIOS(ua, platform, touchPoints)) {
      target = link.getAttribute('data-nav-ios');
    } else if (isAndroid(ua)) {
      target = link.getAttribute('data-nav-android');
    }
    if (target) {
      evt.preventDefault();
      window.location.href = target;
    }
  });
})();
