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

  // Multi-plane 3D parallax + pointer tilt. Active only with JS and motion allowed.
  var parallaxItems = [];
  var parallaxTicking = false;
  var motionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
  var coarseQuery = window.matchMedia ? window.matchMedia('(pointer: coarse)') : null;

  function parallaxAllowed() {
    return !(motionQuery && motionQuery.matches);
  }

  function tiltAllowed() {
    return parallaxAllowed() && (!coarseQuery || !coarseQuery.matches);
  }

  function collectParallax(root) {
    parallaxItems = [];
    (root || document).querySelectorAll('[data-parallax]').forEach(function (el) {
      var speed = parseFloat(el.getAttribute('data-parallax'));
      var kind = el.classList.contains('bg-photo-layer') ? 'layer'
        : el.classList.contains('parallax-atmosphere') ? 'atmosphere' : 'layer';
      parallaxItems.push({
        el: el,
        picture: kind === 'layer' ? el.querySelector('picture') : null,
        kind: kind,
        speed: isNaN(speed) ? 0.32 : speed
      });
    });
    (root || document).querySelectorAll('[data-depth]').forEach(function (el) {
      var speed = parseFloat(el.getAttribute('data-depth'));
      parallaxItems.push({ el: el, kind: 'depth', speed: isNaN(speed) ? 0.14 : speed });
    });
    updateParallax();
  }

  function updateParallax() {
    parallaxTicking = false;
    if (!document.documentElement.classList.contains('js-parallax')) return;
    var vh = window.innerHeight || document.documentElement.clientHeight;
    var narrow = (window.innerWidth || 0) < 768;
    var damp = narrow ? 0.5 : 1;
    parallaxItems.forEach(function (item) {
      var host = item.kind === 'depth' ? item.el : item.el.parentElement;
      if (!host) return;
      if (item.kind === 'layer' && !item.picture) return;
      var rect = host.getBoundingClientRect();
      if (rect.bottom < -160 || rect.top > vh + 160) return;
      var centerDelta = rect.top + rect.height / 2 - vh / 2;
      // Background planes and foreground content travel in opposite directions for real depth.
      var direction = item.kind === 'depth' ? 1 : -1;
      var limit = item.kind === 'depth'
        ? Math.min(rect.height, vh) * 0.055
        : rect.height * (item.kind === 'atmosphere' ? 0.24 : 0.20);
      var offset = centerDelta * item.speed * damp * direction;
      offset = Math.max(-limit, Math.min(limit, offset));
      if (item.kind === 'layer') {
        item.picture.style.setProperty('--parallax-y', offset.toFixed(1) + 'px');
        var tilt = Math.max(-1.6, Math.min(1.6, centerDelta / vh * 1.8 * damp));
        item.picture.style.setProperty('--parallax-rx', tilt.toFixed(2) + 'deg');
      } else if (item.kind === 'atmosphere') {
        item.el.style.setProperty('--parallax-y', offset.toFixed(1) + 'px');
      } else {
        item.el.style.setProperty('--depth-y', offset.toFixed(1) + 'px');
      }
    });
  }

  function requestParallax() {
    if (parallaxTicking || !document.documentElement.classList.contains('js-parallax')) return;
    parallaxTicking = true;
    window.requestAnimationFrame(updateParallax);
  }

  function clearMotionVars() {
    parallaxItems.forEach(function (item) {
      if (item.kind === 'layer' && item.picture) {
        item.picture.style.removeProperty('--parallax-y');
        item.picture.style.removeProperty('--parallax-rx');
      } else if (item.kind === 'atmosphere') {
        item.el.style.removeProperty('--parallax-y');
      } else {
        item.el.style.removeProperty('--depth-y');
      }
    });
    document.querySelectorAll('[data-tilt]').forEach(function (el) {
      ['--tilt-x', '--tilt-y', '--tilt-lift', '--glare', '--glare-x', '--glare-y'].forEach(function (prop) {
        el.style.removeProperty(prop);
      });
    });
  }

  function syncMotionMode() {
    document.documentElement.classList.toggle('js-parallax', parallaxAllowed());
    document.documentElement.classList.toggle('js-tilt', tiltAllowed());
    if (!parallaxAllowed() || !tiltAllowed()) clearMotionVars();
    if (parallaxAllowed()) updateParallax();
  }

  function bindTilt(root) {
    (root || document).querySelectorAll('[data-tilt]:not([data-tilt-bound])').forEach(function (el) {
      el.setAttribute('data-tilt-bound', '1');
      el.addEventListener('pointermove', function (evt) {
        if (!tiltAllowed() || evt.pointerType === 'touch') return;
        var rect = el.getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        var nx = ((evt.clientX - rect.left) / rect.width - 0.5) * 2;
        var ny = ((evt.clientY - rect.top) / rect.height - 0.5) * 2;
        el.style.setProperty('--tilt-x', (-ny * 7).toFixed(2) + 'deg');
        el.style.setProperty('--tilt-y', (nx * 8).toFixed(2) + 'deg');
        el.style.setProperty('--glare-x', ((nx + 1) * 50).toFixed(1) + '%');
        el.style.setProperty('--glare-y', ((ny + 1) * 50).toFixed(1) + '%');
        el.style.setProperty('--glare', '0.9');
      });
      el.addEventListener('pointerleave', function () {
        el.style.setProperty('--tilt-x', '0deg');
        el.style.setProperty('--tilt-y', '0deg');
        el.style.setProperty('--glare', '0');
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    observeReveals(document);
    syncHeader();
    syncMotionMode();
    collectParallax(document);
    bindTilt(document);
    window.addEventListener('scroll', function () { syncHeader(); requestParallax(); }, { passive: true });
    window.addEventListener('resize', requestParallax, { passive: true });
    [motionQuery, coarseQuery].forEach(function (mq) {
      if (!mq) return;
      if (mq.addEventListener) mq.addEventListener('change', syncMotionMode);
      else if (mq.addListener) mq.addListener(syncMotionMode);
    });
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
    bindTilt(evt.detail.target);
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
