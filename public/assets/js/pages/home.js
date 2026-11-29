/**
 * Script Halaman Landing Page (Homepage) — FooDase.
 * Teroptimasi: 1 passive scroll listener, cached layout geometry (zero layout thrashing),
 * auto-pause Ken Burns saat hero offscreen, dan scroll hint khusus hero section.
 */
$(function () {
  'use strict';

  // Pastikan halaman pelanggan bertema terang bersih
  document.documentElement.classList.remove('dark');
  try {
    localStorage.setItem('foodease_theme', 'light');
  } catch (e) {}

  // Cached DOM references
  const stageEl      = document.getElementById('cafe-stage');
  const heroEl       = document.getElementById('landing-hero');
  const hintEl       = document.getElementById('cafe-hint');
  const titleEl      = document.getElementById('lp-title');
  const navEl        = document.getElementById('lp-nav');
  const navLinks     = Array.prototype.slice.call(document.querySelectorAll('.lp-nav-links a'));
  const menuSecEl    = document.getElementById('lp-menu');
  const trackEl      = document.getElementById('lp-track');
  const mprogBarEl   = document.getElementById('lp-mprog-bar');
  const timelineEl   = document.getElementById('lp-timeline');
  const timelineFill = document.getElementById('lp-timeline-fill');
  const timelineItems = timelineEl
    ? Array.prototype.slice.call(timelineEl.querySelectorAll('li'))
    : [];
  const spyTargets = [
    { id: '#lp-menu',    el: menuSecEl },
    { id: '#lp-steps',   el: document.getElementById('lp-steps') },
    { id: '#lp-outlets', el: document.getElementById('lp-outlets') }
  ];

  // 1. Line-by-Line Title Reveal (rAF agar sinkron dengan frame pertama)
  if (titleEl) {
    requestAnimationFrame(function () {
      requestAnimationFrame(function () {
        titleEl.classList.add('is-revealed');
      });
    });
  }

  // 2. Auto-pause & hide Ken Burns stage saat hero tidak terlihat atau tab tidak aktif
  let isHeroVisible = true;
  function syncStagePlayback() {
    if (!stageEl) return;
    const shouldPause = !isHeroVisible || document.hidden;
    stageEl.classList.toggle('is-paused', shouldPause);
    stageEl.classList.toggle('is-offscreen', !isHeroVisible);
  }

  if (stageEl && heroEl && typeof IntersectionObserver !== 'undefined') {
    const heroObserver = new IntersectionObserver(function (entries) {
      isHeroVisible = entries[0].isIntersecting;
      syncStagePlayback();
    }, { threshold: 0, rootMargin: '120px 0px 120px 0px' });
    heroObserver.observe(heroEl);
  }
  document.addEventListener('visibilitychange', syncStagePlayback);

  // 3. Scroll Reveal Observer [data-rv]
  const rvNodes = document.querySelectorAll('[data-rv]');
  if (rvNodes.length) {
    if (typeof IntersectionObserver !== 'undefined') {
      const rvObserver = new IntersectionObserver(function (entries) {
        for (let i = 0; i < entries.length; i++) {
          if (entries[i].isIntersecting) {
            entries[i].target.classList.add('is-in');
            rvObserver.unobserve(entries[i].target);
          }
        }
      }, { threshold: 0.1, rootMargin: '0px 0px -24px 0px' });

      for (let i = 0; i < rvNodes.length; i++) {
        rvObserver.observe(rvNodes[i]);
      }
    } else {
      for (let i = 0; i < rvNodes.length; i++) {
        rvNodes[i].classList.add('is-in');
      }
    }
  }

  // 4. Cached Layout Metrics (dihitung hanya saat init, load, dan resize)
  const metrics = {
    winHeight: window.innerHeight,
    menuTop: 0,
    menuScrollableDist: 0,
    trackMaxShift: 0,
    timelineTop: 0,
    timelineHeight: 0,
    stepOffsets: [],
    sectionBounds: []
  };

  function getDocumentTop(el) {
    return el.getBoundingClientRect().top + (window.scrollY || window.pageYOffset || 0);
  }

  function measureLayout() {
    metrics.winHeight = window.innerHeight;
    const viewWidth = window.innerWidth;

    if (menuSecEl) {
      metrics.menuTop = getDocumentTop(menuSecEl);
      metrics.menuScrollableDist = Math.max(0, menuSecEl.offsetHeight - metrics.winHeight);
    }

    if (trackEl) {
      const trackWidth = trackEl.scrollWidth || 2400;
      metrics.trackMaxShift = Math.max(0, trackWidth - viewWidth + 80);
    }

    if (timelineEl) {
      metrics.timelineTop = getDocumentTop(timelineEl);
      metrics.timelineHeight = timelineEl.offsetHeight || 1;
      metrics.stepOffsets = timelineItems.map(function (li) {
        return getDocumentTop(li);
      });
    }

    metrics.sectionBounds = spyTargets.map(function (sec) {
      if (!sec.el) return null;
      const top = getDocumentTop(sec.el);
      return { id: sec.id, top: top, bottom: top + sec.el.offsetHeight };
    });
  }

  // 5. Unified Scroll Pipeline (1 passive listener + 1 rAF)
  let targetTrackP = 0;
  let currentTrackP = 0;
  let isTrackRunning = false;
  let isHintHidden = null;
  let isNavScrolled = null;
  let activeSectionId = undefined;
  let lastTimelineProgress = -1;
  const stepActiveStates = timelineItems.map(function () { return false; });

  function renderTrackFrame() {
    currentTrackP += (targetTrackP - currentTrackP) * 0.16;
    if (Math.abs(targetTrackP - currentTrackP) < 0.0005) {
      currentTrackP = targetTrackP;
    }

    if (trackEl) {
      trackEl.style.transform = 'translate3d(' + (-metrics.trackMaxShift * currentTrackP) + 'px, 0, 0)';
    }
    if (mprogBarEl) {
      mprogBarEl.style.transform = 'scaleX(' + currentTrackP + ')';
    }

    if (Math.abs(targetTrackP - currentTrackP) >= 0.0005) {
      requestAnimationFrame(renderTrackFrame);
    } else {
      isTrackRunning = false;
    }
  }

  function processScroll() {
    scrollTicking = false;
    const scrollY = window.scrollY || window.pageYOffset || 0;

    // 5a. Badge scroll hint: hanya tampil di bagian hero sebelum user mulai scroll
    if (hintEl) {
      const hideHint = scrollY > 24;
      if (hideHint !== isHintHidden) {
        isHintHidden = hideHint;
        hintEl.classList.toggle('is-hidden', hideHint);
        hintEl.setAttribute('aria-hidden', hideHint ? 'true' : 'false');
      }
    }

    // 5b. Navbar solid state
    if (navEl) {
      const scrolled = scrollY > 30;
      if (scrolled !== isNavScrolled) {
        isNavScrolled = scrolled;
        navEl.classList.toggle('is-scrolled', scrolled);
        navEl.classList.toggle('solid', scrolled);
      }
    }

    // 5c. Active nav section spy (hanya sentuh DOM bila section aktif berubah)
    if (navLinks.length) {
      const midPoint = scrollY + metrics.winHeight * 0.35;
      let nextActive = null;
      for (let i = 0; i < metrics.sectionBounds.length; i++) {
        const b = metrics.sectionBounds[i];
        if (b && midPoint >= b.top && midPoint < b.bottom) {
          nextActive = b.id;
          break;
        }
      }
      if (nextActive !== activeSectionId) {
        activeSectionId = nextActive;
        for (let i = 0; i < navLinks.length; i++) {
          const link = navLinks[i];
          link.classList.toggle('on', link.getAttribute('href') === activeSectionId);
        }
      }
    }

    // 5d. Pinned sticky menu horizontal track
    if (menuSecEl && metrics.menuScrollableDist > 0) {
      const p = (scrollY - metrics.menuTop) / metrics.menuScrollableDist;
      const clamped = p < 0 ? 0 : (p > 1 ? 1 : p);
      if (clamped !== targetTrackP) {
        targetTrackP = clamped;
        if (!isTrackRunning) {
          isTrackRunning = true;
          requestAnimationFrame(renderTrackFrame);
        }
      }
    }

    // 5e. Timeline fill & active step highlight (zero DOM reads)
    if (timelineEl && timelineFill) {
      const focusPoint = scrollY + metrics.winHeight * 0.55;
      const rawProgress = (focusPoint - metrics.timelineTop) / metrics.timelineHeight;
      const progress = rawProgress < 0 ? 0 : (rawProgress > 1 ? 1 : rawProgress);

      if (Math.abs(progress - lastTimelineProgress) > 0.001) {
        lastTimelineProgress = progress;
        timelineFill.style.transform = 'scaleY(' + progress + ')';
      }

      for (let i = 0; i < timelineItems.length; i++) {
        const shouldBeOn = focusPoint >= metrics.stepOffsets[i];
        if (shouldBeOn !== stepActiveStates[i]) {
          stepActiveStates[i] = shouldBeOn;
          timelineItems[i].classList.toggle('on', shouldBeOn);
        }
      }
    }
  }

  let scrollTicking = false;
  function onScroll() {
    if (!scrollTicking) {
      scrollTicking = true;
      requestAnimationFrame(processScroll);
    }
  }

  let resizeTimer = null;
  function onResize() {
    if (resizeTimer) clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function () {
      measureLayout();
      processScroll();
    }, 120);
  }

  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onResize, { passive: true });
  window.addEventListener('load', function () {
    measureLayout();
    processScroll();
  }, { once: true });

  measureLayout();
  processScroll();

  // 6. Stat Counter Animation (Count-up)
  let statsCounted = false;
  const statsContainer = document.getElementById('lp-outlets-stats') || document.getElementById('lp-outlets');
  if (statsContainer) {
    const counters = Array.prototype.slice.call(document.querySelectorAll('.lp-counter'));

    function runCounters() {
      if (statsCounted || !counters.length) return;
      statsCounted = true;
      const duration = 1200;
      const startTime = performance.now();
      const targets = counters.map(function (el) {
        return parseInt(el.getAttribute('data-target'), 10) || 0;
      });

      function tickCounters(now) {
        const progress = Math.min((now - startTime) / duration, 1);
        const ease = 1 - Math.pow(1 - progress, 3);
        for (let i = 0; i < counters.length; i++) {
          counters[i].textContent = String(progress < 1 ? Math.floor(ease * targets[i]) : targets[i]);
        }
        if (progress < 1) {
          requestAnimationFrame(tickCounters);
        }
      }
      requestAnimationFrame(tickCounters);
    }

    if (typeof IntersectionObserver !== 'undefined') {
      const statsObserver = new IntersectionObserver(function (entries) {
        if (entries[0].isIntersecting) {
          runCounters();
          statsObserver.disconnect();
        }
      }, { threshold: 0.15 });
      statsObserver.observe(statsContainer);
    } else {
      for (let i = 0; i < counters.length; i++) {
        counters[i].textContent = counters[i].getAttribute('data-target') || '0';
      }
    }
  }

  // 7. Native smooth scroll untuk anchor link di dalam homepage
  $(document).on('click', 'a[href^="#"]', function (e) {
    const href = $(this).attr('href');
    if (!href || href === '#') return;
    const targetEl = document.querySelector(href);
    if (targetEl) {
      e.preventDefault();
      const top = Math.max(0, getDocumentTop(targetEl) - 80);
      window.scrollTo({ top: top, behavior: 'smooth' });
    }
  });
});
