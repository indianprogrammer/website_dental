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

  // Subtle depth parallax on full-bleed photographic background layers.
  // Only active when JS is running and the visitor allows motion.
  var parallaxItems = [];
  var parallaxTicking = false;
  var motionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;

  function parallaxAllowed() {
    return !(motionQuery && motionQuery.matches);
  }

  function collectParallax(root) {
    parallaxItems = [];
    (root || document).querySelectorAll('.bg-photo-layer[data-parallax]').forEach(function (layer) {
      var speed = parseFloat(layer.getAttribute('data-parallax'));
      parallaxItems.push({
        layer: layer,
        picture: layer.querySelector('picture'),
        speed: isNaN(speed) ? 0.18 : speed
      });
    });
    updateParallax();
  }

  function updateParallax() {
    parallaxTicking = false;
    if (!document.documentElement.classList.contains('js-parallax')) return;
    var vh = window.innerHeight || document.documentElement.clientHeight;
    var damp = (window.innerWidth || 0) < 768 ? 0.55 : 1;
    parallaxItems.forEach(function (item) {
      var host = item.layer.parentElement;
      if (!host || !item.picture) return;
      var rect = host.getBoundingClientRect();
      if (rect.bottom < -120 || rect.top > vh + 120) return;
      var offset = (rect.top + rect.height / 2 - vh / 2) * -item.speed * damp;
      var limit = rect.height * 0.1;
      offset = Math.max(-limit, Math.min(limit, offset));
      item.picture.style.setProperty('--parallax-y', offset.toFixed(1) + 'px');
    });
  }

  function requestParallax() {
    if (parallaxTicking || !document.documentElement.classList.contains('js-parallax')) return;
    parallaxTicking = true;
    window.requestAnimationFrame(updateParallax);
  }

  function syncParallaxMode() {
    var allowed = parallaxAllowed();
    document.documentElement.classList.toggle('js-parallax', allowed);
    if (!allowed) {
      parallaxItems.forEach(function (item) {
        if (item.picture) item.picture.style.removeProperty('--parallax-y');
      });
    } else {
      updateParallax();
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    observeReveals(document);
    syncHeader();
    syncParallaxMode();
    collectParallax(document);
    window.addEventListener('scroll', function () { syncHeader(); requestParallax(); }, { passive: true });
    window.addEventListener('resize', requestParallax, { passive: true });
    if (motionQuery) {
      if (motionQuery.addEventListener) motionQuery.addEventListener('change', syncParallaxMode);
      else if (motionQuery.addListener) motionQuery.addListener(syncParallaxMode);
    }
  });

  document.body.addEventListener('htmx:afterSwap', function (evt) {
    if (evt.detail.target && evt.detail.target.classList.contains('lead-form')) {
      var el = evt.detail.target;
      if (el.classList.contains('form-error') || el.classList.contains('rounded-2xl')) {
        el.setAttribute('hx-swap', 'outerHTML');
      }
    }
    observeReveals(evt.detail.target);
    collectParallax(document);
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
