/**
 * Konfigurasi global aplikasi, sidebar collapsible & responsive drawer,
 * tema dark/light, flash toast, dan konfirmasi logout.
 */
(function ($) {
  'use strict';

  var THEME_KEY = 'foodease_theme';
  var ADMIN_THEME_KEY = 'foodease_admin_theme';
  var SIDEBAR_KEY = 'foodease_sidebar_collapsed';

  var csrfToken = $('meta[name="csrf-token"]').attr('content');
  if (csrfToken) {
    $.ajaxSetup({
      headers: { 'X-CSRF-Token': csrfToken }
    });
  }

  // Handler error AJAX global
  $(document).ajaxError(function (event, jqXHR, settings, thrownError) {
    var status = jqXHR.status || 0;
    var fallback = (window.Api && typeof window.Api.defaultMessageForStatus === 'function')
      ? window.Api.defaultMessageForStatus(status, thrownError)
      : 'Terjadi kesalahan saat memproses permintaan.';
    var message = (jqXHR.responseJSON && jqXHR.responseJSON.message)
      ? jqXHR.responseJSON.message
      : fallback;

    if (status === 401) {
      var path = window.location.pathname || '';
      if (!path.endsWith('login.php')) {
        if (window.UI && typeof window.UI.toast === 'function') {
          window.UI.toast('error', message || 'Sesi berakhir. Mengalihkan ke login...');
        }
        setTimeout(function () {
          var baseUrl = window.Api ? window.Api.baseUrl() : '/';
          var loginPath = (path.indexOf('/admin') !== -1 || path.indexOf('/cashier') !== -1)
            ? 'admin/login.php'
            : 'login.php';
          window.location.href = baseUrl + loginPath;
        }, 1200);
      }
      return;
    }

    if (status === 403 && window.UI && typeof window.UI.toast === 'function') {
      window.UI.toast('error', message);
      return;
    }

    if (status >= 500 && window.UI && typeof window.UI.toast === 'function') {
      window.UI.toast('error', message);
    }
  });

  // Pengelola Tema Dark & Light Mode
  window.Theme = {
    isDark: function () {
      return document.documentElement.classList.contains('dark');
    },
    toggle: function () {
      var next = this.isDark() ? 'light' : 'dark';
      this.set(next);
      return next;
    },
    set: function (theme) {
      var dark = theme === 'dark';
      document.documentElement.classList.toggle('dark', dark);
      try {
        localStorage.setItem(THEME_KEY, dark ? 'dark' : 'light');
      } catch (e) {}
      this.updateIcons();
      document.dispatchEvent(new CustomEvent('themechange', { detail: { theme: dark ? 'dark' : 'light' } }));
    },
    updateIcons: function () {
      var dark = this.isDark();
      $('.btn-theme-toggle .icon-moon').toggleClass('hidden', dark);
      $('.btn-theme-toggle .icon-sun').toggleClass('hidden', !dark);
      $('.btn-theme-toggle').attr('title', dark ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap');
    }
  };

  // Pengelola Tema Khusus Portal Admin & Staf (data-admin-theme="dark" | "light")
  window.AdminTheme = {
    get: function () {
      return document.documentElement.getAttribute('data-admin-theme') === 'light' ? 'light' : 'dark';
    },
    isLight: function () {
      return this.get() === 'light';
    },
    set: function (theme) {
      var next = theme === 'light' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-admin-theme', next);
      try {
        localStorage.setItem(ADMIN_THEME_KEY, next);
      } catch (e) {}
      this.syncControls();
      document.dispatchEvent(new CustomEvent('adminthemechange', { detail: { theme: next } }));
      return next;
    },
    toggle: function () {
      return this.set(this.isLight() ? 'dark' : 'light');
    },
    syncControls: function () {
      var light = this.isLight();
      $('.btn-admin-theme-toggle')
        .attr('aria-pressed', light ? 'true' : 'false')
        .attr('title', light ? 'Beralih ke Mode Gelap' : 'Beralih ke Mode Terang');
    }
  };

  // Pengelola Sidebar Admin/Kasir (Collapsible Desktop + Responsive Mobile Drawer)
  function initAdminSidebar() {
    var $sidebar = $('#admin-sidebar');
    if (!$sidebar.length) return;

    var $backdrop = $('#sidebar-backdrop');
    var $btnCollapse = $('#btn-sidebar-collapse');
    var $btnMobileOpen = $('#btn-sidebar-mobile-open');
    var $btnMobileClose = $('#btn-sidebar-mobile-close');
    var $profileWrap = $('#sidebar-profile');
    var $btnProfile = $('#btn-sidebar-profile');
    var $profileMenu = $('#sidebar-profile-menu');
    var $tooltip = null;

    function isProfileMenuOpen() {
      return $profileWrap.length > 0 && $profileWrap.hasClass('is-open');
    }

    function openProfileMenu() {
      if (!$profileWrap.length || !$profileMenu.length) return;
      hideRailTooltip();
      $profileWrap.addClass('is-open');
      $btnProfile.attr('aria-expanded', 'true');
      $profileMenu.removeAttr('hidden');
      requestAnimationFrame(function () {
        $profileMenu.addClass('is-visible');
      });
    }

    function closeProfileMenu(returnFocus) {
      if (!isProfileMenuOpen()) return;
      $profileWrap.removeClass('is-open');
      $btnProfile.attr('aria-expanded', 'false');
      $profileMenu.removeClass('is-visible').attr('hidden', 'hidden');
      if (returnFocus) {
        $btnProfile.trigger('focus');
      }
    }

    function isDesktop() {
      return window.innerWidth >= 1024;
    }

    function isCollapsed() {
      return document.documentElement.getAttribute('data-sidebar-collapsed') === 'true';
    }

    function syncCollapseAria() {
      var collapsed = isCollapsed();
      $btnCollapse
        .attr('aria-expanded', collapsed ? 'false' : 'true')
        .attr('title', collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar');
    }

    function setCollapsed(collapsed) {
      if (collapsed) {
        document.documentElement.setAttribute('data-sidebar-collapsed', 'true');
      } else {
        document.documentElement.removeAttribute('data-sidebar-collapsed');
      }
      try {
        localStorage.setItem(SIDEBAR_KEY, collapsed ? '1' : '0');
      } catch (e) {}
      syncCollapseAria();
      hideRailTooltip();
      closeProfileMenu(false);
      document.dispatchEvent(new CustomEvent('sidebar:toggle', { detail: { collapsed: collapsed } }));
    }

    function openMobileDrawer() {
      $sidebar.addClass('is-mobile-open');
      $backdrop.addClass('is-open');
      $btnMobileOpen.attr('aria-expanded', 'true');
      $('body').addClass('overflow-hidden');
    }

    function closeMobileDrawer() {
      closeProfileMenu(false);
      $sidebar.removeClass('is-mobile-open');
      $backdrop.removeClass('is-open');
      $btnMobileOpen.attr('aria-expanded', 'false');
      if ($('.fixed[role="dialog"]:not(.hidden)').length === 0) {
        $('body').removeClass('overflow-hidden');
      }
    }

    // Floating Tooltip unclipped untuk mode collapsed rail di desktop
    function ensureTooltip() {
      if (!$tooltip) {
        $tooltip = $('<div id="fe-sidebar-rail-tooltip" role="tooltip"></div>').css({
          position: 'fixed',
          zIndex: 90,
          padding: '6px 10px',
          borderRadius: '7px',
          backgroundColor: '#11110F',
          border: '1px solid rgba(255,255,255,0.15)',
          color: '#FBFBFA',
          fontSize: '12px',
          fontWeight: 500,
          whiteSpace: 'nowrap',
          pointerEvents: 'none',
          boxShadow: '0 10px 26px rgba(0,0,0,0.72)',
          opacity: 0,
          transition: 'opacity 0.12s ease',
          display: 'none'
        }).appendTo('body');
      }
      return $tooltip;
    }

    function showRailTooltip(el) {
      if (!isDesktop() || !isCollapsed()) return;
      var text = $(el).find('.fe-nav-label').text().trim() || $(el).attr('data-nav-tooltip') || '';
      if (!text) return;
      var rect = el.getBoundingClientRect();
      var $tip = ensureTooltip();
      $tip.text(text).css({
        display: 'block',
        top: Math.round(rect.top + rect.height / 2) + 'px',
        left: Math.round(rect.right + 10) + 'px',
        transform: 'translateY(-50%)',
        opacity: 1
      });
    }

    function hideRailTooltip() {
      if ($tooltip) {
        $tooltip.css({ opacity: 0, display: 'none' });
      }
    }

    syncCollapseAria();

    $btnCollapse.on('click', function (e) {
      e.preventDefault();
      setCollapsed(!isCollapsed());
    });

    $btnMobileOpen.on('click', function (e) {
      e.preventDefault();
      openMobileDrawer();
    });

    $btnMobileClose.on('click', function (e) {
      e.preventDefault();
      closeMobileDrawer();
    });

    $backdrop.on('click', function () {
      closeMobileDrawer();
    });

    $btnProfile.on('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      if (isProfileMenuOpen()) {
        closeProfileMenu(false);
      } else {
        openProfileMenu();
      }
    });

    $(document).on('click.sidebarProfile', function (e) {
      if (isProfileMenuOpen() && !$(e.target).closest('#sidebar-profile').length) {
        closeProfileMenu(false);
      }
    });

    $profileMenu.on('click', '[data-action="logout"]', function () {
      closeProfileMenu(false);
    });

    $(document).on('keydown.adminSidebar', function (e) {
      if (e.key === 'Escape') {
        if (isProfileMenuOpen()) {
          closeProfileMenu(true);
          return;
        }
        if ($sidebar.hasClass('is-mobile-open')) {
          closeMobileDrawer();
        }
      }
    });

    $sidebar.on('mouseenter focusin', '.fe-nav-item, .fe-sidebar-profile-trigger', function () {
      if ($(this).is($btnProfile) && isProfileMenuOpen()) return;
      showRailTooltip(this);
    });

    $sidebar.on('mouseleave focusout', '.fe-nav-item, .fe-sidebar-profile-trigger', function () {
      hideRailTooltip();
    });

    $sidebar.find('.fe-sidebar-nav').on('scroll', hideRailTooltip);

    $(window).on('resize.adminSidebar', function () {
      hideRailTooltip();
      closeProfileMenu(false);
      if (isDesktop() && $sidebar.hasClass('is-mobile-open')) {
        closeMobileDrawer();
      }
    });
  }

  $(function () {
    window.Theme.updateIcons();
    window.AdminTheme.syncControls();
    initAdminSidebar();

    $(document).on('click', '.btn-theme-toggle', function (e) {
      e.preventDefault();
      window.Theme.toggle();
    });

    $(document).on('click', '.btn-admin-theme-toggle', function (e) {
      e.preventDefault();
      window.AdminTheme.toggle();
    });

    // Tampilkan flash toast dari sesi PHP jika tersedia
    var $flash = $('#php-flash-toast');
    if ($flash.length && window.UI && typeof window.UI.toast === 'function') {
      var flashMsg = $flash.data('message') || '';
      if (flashMsg) {
        setTimeout(function () {
          window.UI.toast($flash.data('type') || 'info', flashMsg, $flash.data('title') || '');
        }, 200);
      }
    }

    // Konfirmasi logout menggunakan UI.confirm
    $(document).on('click', '#btn-header-logout, [data-action="logout"]', function (e) {
      e.preventDefault();
      var $form = $(this).closest('form');
      if (!$form.length) {
        $form = $('#form-logout');
      }

      var proceed = function () {
        if ($form.length) {
          $form[0].submit();
        } else {
          var baseUrl = window.Api ? window.Api.baseUrl() : '/';
          window.location.href = baseUrl + 'logout.php';
        }
      };

      if (window.UI && typeof window.UI.confirm === 'function') {
        window.UI.confirm('Apakah Anda yakin ingin keluar dari sistem?', 'Konfirmasi Keluar')
          .then(function (confirmed) {
            if (confirmed) proceed();
          });
      } else {
        proceed();
      }
    });
  });
})(jQuery);
