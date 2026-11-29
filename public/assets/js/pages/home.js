/**
 * Script Halaman Landing Page (Homepage) — FooDase.
 *
 * Optimasi performa & anti-skip:
 * - 100% native compositor scroll (tanpa wheel hijacking -> zero lag).
 * - 1 passive scroll listener + 1 unified requestAnimationFrame loop (tidur saat idle -> 0% CPU).
 * - Cached layout geometry (zero layout thrashing / forced reflow saat scroll).
 * - Interpolasi frame-rate independent pada Menu Track & Timeline agar tetap terlihat halus
 *   dan berurutan meski user scroll cepat.
 * - Guaranteed reveal [data-rv] & counter trigger berbasis cached offset agar tidak ada yang terskip.
 * - Auto-pause & hide Ken Burns stage saat hero offscreen atau tab tidak aktif.
 */
$(function () {
  'use strict';

  // Pastikan halaman pelanggan bertema terang bersih
  document.documentElement.classList.remove('dark');
  try {
    localStorage.setItem('foodease_theme', 'light');
  } catch (e) {}

  const prefersReducedMotion = !!(
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches
  );

  // Cached DOM references
  const stageEl        = document.getElementById('cafe-stage');
  const heroEl         = document.getElementById('landing-hero');
  const hintEl         = document.getElementById('cafe-hint');
  const titleEl        = document.getElementById('lp-title');
  const navEl          = document.getElementById('lp-nav');
  const navLinks       = Array.prototype.slice.call(document.querySelectorAll('.lp-nav-links a'));
  const menuSecEl      = document.getElementById('lp-menu');
  const trackEl        = document.getElementById('lp-track');
  const mprogBarEl     = document.getElementById('lp-mprog-bar');
  const timelineEl     = document.getElementById('lp-timeline');
  const timelineFill   = document.getElementById('lp-timeline-fill');
  const timelineItems  = timelineEl
    ? Array.prototype.slice.call(timelineEl.querySelectorAll('li'))
    : [];
  const rvNodes        = Array.prototype.slice.call(document.querySelectorAll('[data-rv]'));
  const statsContainer = document.getElementById('lp-outlets-stats') || document.getElementById('lp-outlets');
  const counterNodes   = Array.prototype.slice.call(document.querySelectorAll('.lp-counter'));

  const spyTargets = [
    { id: '#lp-menu',    el: menuSecEl },
    { id: '#lp-steps',   el: document.getElementById('lp-steps') },
    { id: '#lp-outlets', el: document.getElementById('lp-outlets') }
  ];

  // 1. Line-by-Line Title Reveal
  if (titleEl) {
    if (prefersReducedMotion) {
      titleEl.classList.add('is-revealed');
    } else {
      requestAnimationFrame(function () {
        requestAnimationFrame(function () {
          titleEl.classList.add('is-revealed');
        });
      });
    }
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

  // 3. Scroll Reveal [data-rv] — IntersectionObserver + guaranteed scroll fallback
  const rvRevealed = rvNodes.map(function () { return false; });

  function revealNode(idx) {
    if (rvRevealed[idx]) return;
    rvRevealed[idx] = true;
    rvNodes[idx].classList.add('is-in');
  }

  if (rvNodes.length) {
    if (prefersReducedMotion || typeof IntersectionObserver === 'undefined') {
      for (let i = 0; i < rvNodes.length; i++) {
        revealNode(i);
      }
    } else {
      const rvObserver = new IntersectionObserver(function (entries) {
        for (let i = 0; i < entries.length; i++) {
          if (entries[i].isIntersecting) {
            const idx = rvNodes.indexOf(entries[i].target);
            if (idx !== -1) revealNode(idx);
            rvObserver.unobserve(entries[i].target);
          }
        }
      }, { threshold: 0.01, rootMargin: '60px 0px 60px 0px' });

      for (let i = 0; i < rvNodes.length; i++) {
        rvObserver.observe(rvNodes[i]);
      }
    }
  }

  // 4. Stat Counter Animation (Count-up)
  let statsCounted = false;
  function runCounters() {
    if (statsCounted || !counterNodes.length) return;
    statsCounted = true;

    if (prefersReducedMotion) {
      for (let i = 0; i < counterNodes.length; i++) {
        counterNodes[i].textContent = counterNodes[i].getAttribute('data-target') || '0';
      }
      return;
    }

    const duration = 1200;
    const startTime = performance.now();
    const targets = counterNodes.map(function (el) {
      return parseInt(el.getAttribute('data-target'), 10) || 0;
    });

    function tickCounters(now) {
      const progress = Math.min((now - startTime) / duration, 1);
      const ease = 1 - Math.pow(1 - progress, 3);
      for (let i = 0; i < counterNodes.length; i++) {
        counterNodes[i].textContent = String(
          progress < 1 ? Math.floor(ease * targets[i]) : targets[i]
        );
      }
      if (progress < 1) {
        requestAnimationFrame(tickCounters);
      }
    }
    requestAnimationFrame(tickCounters);
  }

  if (statsContainer && typeof IntersectionObserver !== 'undefined') {
    const statsObserver = new IntersectionObserver(function (entries) {
      if (entries[0].isIntersecting) {
        runCounters();
        statsObserver.disconnect();
      }
    }, { threshold: 0.05 });
    statsObserver.observe(statsContainer);
  }

  // 5. Cached Layout Metrics (dihitung hanya saat init, load, dan resize)
  const metrics = {
    winHeight: window.innerHeight,
    menuTop: 0,
    menuScrollableDist: 0,
    trackMaxShift: 0,
    timelineTop: 0,
    timelineHeight: 1,
    stepProgressThresholds: [],
    rvOffsets: [],
    statsTop: Infinity,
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
      metrics.timelineHeight = Math.max(1, timelineEl.offsetHeight);
      metrics.stepProgressThresholds = timelineItems.map(function (li) {
        const rel = (getDocumentTop(li) - metrics.timelineTop) / metrics.timelineHeight;
        return Math.max(0, Math.min(1, rel));
      });
    }

    metrics.rvOffsets = rvNodes.map(function (el) {
      return getDocumentTop(el);
    });

    metrics.statsTop = statsContainer ? getDocumentTop(statsContainer) : Infinity;

    metrics.sectionBounds = spyTargets.map(function (sec) {
      if (!sec.el) return null;
      const top = getDocumentTop(sec.el);
      return { id: sec.id, top: top, bottom: top + sec.el.offsetHeight };
    });
  }

  // 6. Native Passive Scroll + Frame-Rate Independent Interpolated Animations
  const TRACK_DAMPING    = 10;
  const TIMELINE_DAMPING = 9;

  let targetTrackP       = 0;
  let currentTrackP      = 0;
  let targetTimelineP    = 0;
  let currentTimelineP   = 0;
  let lastRenderedTrackP = -1;
  let lastRenderedTlP    = -1;

  let isHintHidden       = null;
  let isNavScrolled      = null;
  let activeSectionId    = undefined;
  const stepActiveStates = timelineItems.map(function () { return false; });

  let scrollDirty        = false;
  let isLoopRunning      = false;
  let lastFrameTime      = 0;

  function clamp(val, min, max) {
    return val < min ? min : (val > max ? max : val);
  }

  function damp(current, target, lambda, dt) {
    return current + (target - current) * (1 - Math.exp(-lambda * dt));
  }

  function syncScrollState() {
    const scrollY = window.scrollY || window.pageYOffset || 0;

    // 6a. Badge scroll hint: hanya tampil di bagian hero sebelum mulai scroll
    if (hintEl) {
      const hideHint = scrollY > 24;
      if (hideHint !== isHintHidden) {
        isHintHidden = hideHint;
        hintEl.classList.toggle('is-hidden', hideHint);
        hintEl.setAttribute('aria-hidden', hideHint ? 'true' : 'false');
      }
    }

    // 6b. Navbar scrolled state
    if (navEl) {
      const scrolled = scrollY > 30;
      if (scrolled !== isNavScrolled) {
        isNavScrolled = scrolled;
        navEl.classList.toggle('is-scrolled', scrolled);
        navEl.classList.toggle('solid', scrolled);
      }
    }

    // 6c. Active nav section spy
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
          navLinks[i].classList.toggle('on', navLinks[i].getAttribute('href') === activeSectionId);
        }
      }
    }

    // 6d. Guaranteed reveal [data-rv]: pastikan tidak ada elemen terskip saat scroll cepat
    const revealHorizon = scrollY + metrics.winHeight * 0.96;
    for (let i = 0; i < metrics.rvOffsets.length; i++) {
      if (!rvRevealed[i] && metrics.rvOffsets[i] <= revealHorizon) {
        revealNode(i);
      }
    }

    // 6e. Guaranteed counter trigger saat user scroll cepat ke section outlets
    if (!statsCounted && metrics.statsTop <= scrollY + metrics.winHeight * 0.95) {
      runCounters();
    }

    // 6f. Target progress Sticky Menu Track
    if (menuSecEl && metrics.menuScrollableDist > 0) {
      targetTrackP = clamp((scrollY - metrics.menuTop) / metrics.menuScrollableDist, 0, 1);
    }

    // 6g. Target progress Timeline
    if (timelineEl) {
      const focusPoint = scrollY + metrics.winHeight * 0.58;
      targetTimelineP = clamp((focusPoint - metrics.timelineTop) / metrics.timelineHeight, 0, 1);
    }
  }

  function startLoop() {
    if (isLoopRunning) return;
    isLoopRunning = true;
    lastFrameTime = performance.now();
    requestAnimationFrame(tick);
  }

  function tick(now) {
    const dt = Math.min(Math.max((now - lastFrameTime) / 1000, 0.001), 0.05);
    lastFrameTime = now;

    if (scrollDirty) {
      scrollDirty = false;
      syncScrollState();
    }

    // Smooth horizontal Menu Unggulan track (frame-rate independent)
    let trackMoving = false;
    if (trackEl) {
      if (prefersReducedMotion || Math.abs(targetTrackP - currentTrackP) < 0.0004) {
        currentTrackP = targetTrackP;
      } else {
        currentTrackP = damp(currentTrackP, targetTrackP, TRACK_DAMPING, dt);
        trackMoving = true;
      }

      if (Math.abs(currentTrackP - lastRenderedTrackP) > 0.0001) {
        lastRenderedTrackP = currentTrackP;
        trackEl.style.transform = 'translate3d(' + (-metrics.trackMaxShift * currentTrackP) + 'px, 0, 0)';
        if (mprogBarEl) {
          mprogBarEl.style.transform = 'scaleX(' + currentTrackP + ')';
        }
      }
    }

    // Smooth Timeline fill + sequential step highlight (tidak lompat/terskip saat scroll cepat)
    let timelineMoving = false;
    if (timelineEl && timelineFill) {
      if (prefersReducedMotion || Math.abs(targetTimelineP - currentTimelineP) < 0.0004) {
        currentTimelineP = targetTimelineP;
      } else {
        currentTimelineP = damp(currentTimelineP, targetTimelineP, TIMELINE_DAMPING, dt);
        timelineMoving = true;
      }

      if (Math.abs(currentTimelineP - lastRenderedTlP) > 0.0002) {
        lastRenderedTlP = currentTimelineP;
        timelineFill.style.transform = 'scaleY(' + currentTimelineP + ')';

        for (let i = 0; i < timelineItems.length; i++) {
          const threshold = metrics.stepProgressThresholds[i];
          const shouldBeOn = currentTimelineP > 0 && currentTimelineP >= threshold - 0.02;
          if (shouldBeOn !== stepActiveStates[i]) {
            stepActiveStates[i] = shouldBeOn;
            timelineItems[i].classList.toggle('on', shouldBeOn);
          }
        }
      }
    }

    if (scrollDirty || trackMoving || timelineMoving) {
      requestAnimationFrame(tick);
    } else {
      isLoopRunning = false;
    }
  }

  function onScroll() {
    scrollDirty = true;
    startLoop();
  }

  let resizeTimer = null;
  function onResize() {
    if (resizeTimer) clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function () {
      measureLayout();
      scrollDirty = true;
      startLoop();
    }, 120);
  }

  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onResize, { passive: true });
  window.addEventListener('load', function () {
    measureLayout();
    scrollDirty = true;
    startLoop();
  }, { once: true });

  // Inisialisasi awal
  measureLayout();
  syncScrollState();
  startLoop();

  // 7. Native smooth scroll untuk anchor link di dalam homepage
  $(document).on('click', 'a[href^="#"]', function (e) {
    const href = $(this).attr('href');
    if (!href || href === '#') return;
    const targetEl = document.querySelector(href);
    if (!targetEl) return;

    e.preventDefault();
    const destY = Math.max(0, getDocumentTop(targetEl) - 80);
    window.scrollTo({
      top: destY,
      behavior: prefersReducedMotion ? 'auto' : 'smooth'
    });
  });
});
