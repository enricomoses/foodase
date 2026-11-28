/**
 * Script Halaman Landing Page (Homepage) — FooDase.
 * Menangani animasi reveal, sticky signature track, timeline progress, counter, dan navbar scroll spy.
 */
$(function () {
  'use strict';

  // Pastikan halaman pelanggan bertema terang bersih
  document.documentElement.classList.remove('dark');
  try {
    localStorage.setItem('foodease_theme', 'light');
  } catch (e) {}

  // 1. Line-by-Line Title Reveal
  setTimeout(function () {
    $('#lp-title').addClass('is-revealed');
  }, 100);

  // 2. Scroll Reveal Observer [data-rv]
  if (typeof IntersectionObserver !== 'undefined') {
    const rvObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          $(entry.target).addClass('is-in');
          rvObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });

    $('[data-rv]').each(function () {
      rvObserver.observe(this);
    });
  } else {
    $('[data-rv]').addClass('is-in');
  }

  // 3. Pinned Sticky Menu Track (Scroll down -> horizontal shift + progress bar)
  const $menuSec = $('#lp-menu');
  const $track = $('#lp-track');
  const $mprogBar = $('#lp-mprog-bar');

  let targetTrackP = 0;
  let currentTrackP = 0;
  let isTrackRunning = false;

  function updateMenuTrackScroll() {
    if (!$menuSec.length || !$track.length) return;
    const secEl = $menuSec[0];
    const rect = secEl.getBoundingClientRect();
    const scrollableDist = secEl.offsetHeight - window.innerHeight;
    if (scrollableDist <= 0) return;

    const p = -rect.top / scrollableDist;
    targetTrackP = Math.min(Math.max(p, 0), 1);

    if (!isTrackRunning) {
      isTrackRunning = true;
      requestAnimationFrame(renderTrackScroll);
    }
  }

  function renderTrackScroll() {
    currentTrackP += (targetTrackP - currentTrackP) * 0.16;
    if (Math.abs(targetTrackP - currentTrackP) < 0.0005) {
      currentTrackP = targetTrackP;
    }

    if ($track.length) {
      const trackWidth = $track[0].scrollWidth || 2400;
      const viewWidth = window.innerWidth;
      const maxShift = Math.max(0, trackWidth - viewWidth + 80);
      $track[0].style.transform = `translate3d(${-maxShift * currentTrackP}px, 0, 0)`;
    }

    if ($mprogBar.length) {
      $mprogBar[0].style.transform = `scaleX(${currentTrackP})`;
    }

    if (Math.abs(targetTrackP - currentTrackP) >= 0.0005) {
      requestAnimationFrame(renderTrackScroll);
    } else {
      isTrackRunning = false;
    }
  }

  $(window).on('scroll', updateMenuTrackScroll);
  $(window).on('resize', updateMenuTrackScroll);
  updateMenuTrackScroll();

  // 4. Timeline Scroll Fill & Active Step Highlight
  function updateTimelineProgress() {
    const $tl = $('#lp-timeline');
    const $fill = $('#lp-timeline-fill');
    if (!$tl.length || !$fill.length) return;

    const tlTop = $tl.offset().top;
    const tlHeight = $tl.outerHeight();
    const winScroll = $(window).scrollTop();
    const winHeight = $(window).height();
    const focusPoint = winScroll + (winHeight * 0.55);

    if (focusPoint > tlTop) {
      const progress = Math.min(Math.max((focusPoint - tlTop) / tlHeight, 0), 1);
      $fill.css('transform', 'scaleY(' + progress + ')');

      $tl.find('li').each(function () {
        const $li = $(this);
        if (focusPoint >= $li.offset().top) {
          $li.addClass('on');
        } else {
          $li.removeClass('on');
        }
      });
    } else {
      $fill.css('transform', 'scaleY(0)');
      $tl.find('li').removeClass('on');
    }
  }
  $(window).on('scroll', updateTimelineProgress);

  // 5. Stat Counter Animation (Count-up)
  let statsCounted = false;
  function initStatsCounter() {
    const $target = $('#lp-outlets-stats, #lp-outlets');
    if (!$target.length || statsCounted) return;

    if (typeof IntersectionObserver !== 'undefined') {
      const statsObserver = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting && !statsCounted) {
            statsCounted = true;
            $('.lp-counter').each(function () {
              const $el = $(this);
              const target = parseInt($el.data('target'), 10) || 0;
              const duration = 1400;
              const startTime = performance.now();

              function updateCount(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const ease = 1 - Math.pow(1 - progress, 3);
                $el.text(Math.floor(ease * target));

                if (progress < 1) {
                  requestAnimationFrame(updateCount);
                } else {
                  $el.text(target);
                }
              }
              requestAnimationFrame(updateCount);
            });
            statsObserver.unobserve(entry.target);
          }
        });
      }, { threshold: 0.15 });

      statsObserver.observe($target[0]);
    } else {
      $('.lp-counter').each(function () {
        $(this).text($(this).data('target'));
      });
    }
  }
  initStatsCounter();

  // 6. Scroll Navbar Motion & Active Section Spy
  const $lpNav = $('#lp-nav');
  let navTicking = false;

  const navSpySections = [
    { id: '#lp-menu', el: $('#lp-menu') },
    { id: '#lp-steps', el: $('#lp-steps') },
    { id: '#lp-outlets', el: $('#lp-outlets') }
  ];

  function updateNavbarOnScroll() {
    const currentScrollY = window.pageYOffset || document.documentElement.scrollTop;

    if (currentScrollY > 30) {
      $lpNav.addClass('is-scrolled solid');
    } else {
      $lpNav.removeClass('is-scrolled solid');
    }

    $lpNav.removeClass('is-hidden');
    $('body').removeClass('nav-hidden');

    const midPoint = currentScrollY + window.innerHeight * 0.35;
    let activeSectionId = null;
    navSpySections.forEach(function (sec) {
      if (sec.el.length) {
        const top = sec.el.offset().top;
        const bottom = top + sec.el.outerHeight();
        if (midPoint >= top && midPoint < bottom) {
          activeSectionId = sec.id;
        }
      }
    });

    $('.lp-nav-links a').each(function () {
      const href = $(this).attr('href');
      if (href === activeSectionId) {
        $(this).addClass('on');
      } else {
        $(this).removeClass('on');
      }
    });

    navTicking = false;
  }

  $(window).on('scroll', function () {
    if (!navTicking) {
      window.requestAnimationFrame(updateNavbarOnScroll);
      navTicking = true;
    }
  });
  updateNavbarOnScroll();

  // 7. Smooth scroll untuk anchor link di dalam homepage
  $(document).on('click', 'a[href^="#"]', function (e) {
    const href = $(this).attr('href');
    if (!href || href === '#') return;
    const $target = $(href);
    if ($target.length) {
      e.preventDefault();
      $('html, body').animate({
        scrollTop: $target.offset().top - 80
      }, 500);
    }
  });
});
