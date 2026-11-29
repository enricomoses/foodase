/**
 * Komponen & Utility Antarmuka Pengguna (UI) — Gaya Uber Eats sesuai prd.md §12.
 */
window.UI = (function ($) {
  'use strict';

  const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
  const lastFocused = {};

  // Escape menutup hanya modal paling atas; Tab dikurung di dalam modal (focus trap)
  $(document).on('keydown', function (e) {
    const $open = $('.fixed[role="dialog"]:not(.hidden)');
    if (!$open.length) return;
    const $top = $open.last();

    if (e.key === 'Escape' || e.keyCode === 27) {
      UI.closeModal($top.attr('id'));
      return;
    }

    if (e.key === 'Tab') {
      const $items = $top.find(FOCUSABLE).filter(':visible');
      if (!$items.length) return;
      const first = $items[0];
      const last = $items[$items.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      } else if (!$top[0].contains(document.activeElement)) {
        e.preventDefault();
        first.focus();
      }
    }
  });

  $(document).on('click', '[data-modal-dismiss]', function () {
    const modal = $(this).closest('.fixed[role="dialog"]');
    if (modal.length) {
      UI.closeModal(modal.attr('id'));
    }
  });

  // State internal toast tunggal (mencegah penumpukan & tanpa polling rAF)
  let toastRemoveTimer = null;

  const TOAST_META = {
    success: {
      title: 'Berhasil!',
      icon: '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>'
    },
    error: {
      title: 'Terjadi Kesalahan',
      icon: '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>'
    },
    warning: {
      title: 'Perhatian',
      icon: '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>'
    },
    info: {
      title: 'Informasi',
      icon: '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>'
    }
  };

  function dismissToast($toast) {
    if (!$toast || !$toast.length || $toast.hasClass('toast-leave')) return;
    $toast.addClass('toast-leave');
    if (toastRemoveTimer) clearTimeout(toastRemoveTimer);
    toastRemoveTimer = setTimeout(function () {
      $toast.remove();
      toastRemoveTimer = null;
    }, 220);
  }

  return {
    /**
     * Tampilkan notifikasi toast selaras tema website.
     * Jika toast sedang aktif, update isi & reset animasi progress bar tanpa menumpuk.
     * @param {'success'|'error'|'info'|'warning'} type
     * @param {string} message Deskripsi pesan
     * @param {string} [title] Judul notifikasi (opsional, default otomatis sesuai type)
     * @param {number} [duration=4000] Durasi tayang dalam milidetik
     */
    toast: function (type, message, title, duration) {
      let container = $('#toast-container');
      if (!container.length) {
        container = $(
          '<div id="toast-container" class="fixed top-20 right-4 sm:top-24 sm:right-6 z-[9999] flex flex-col gap-3 w-[calc(100vw-2rem)] sm:w-[380px] max-w-md pointer-events-none" aria-live="polite"></div>'
        );
        $('body').append(container);
      }

      const safeType = TOAST_META[type] ? type : 'info';
      const meta = TOAST_META[safeType];
      const resolvedTitle = title || meta.title;
      const resolvedDuration = (typeof duration === 'number' && duration > 0) ? duration : 4000;

      if (toastRemoveTimer) {
        clearTimeout(toastRemoveTimer);
        toastRemoveTimer = null;
      }

      let $toast = $('#toast-single-instance');
      if (!$toast.length) {
        $toast = $(`
          <div id="toast-single-instance" class="toast-item flex flex-col p-3.5 sm:p-4 cursor-pointer select-none" role="status" aria-atomic="true">
            <div class="flex items-center gap-3.5">
              <div class="toast-badge" aria-hidden="true"></div>
              <div class="flex-1 min-w-0 pr-1">
                <h4 class="toast-title text-sm leading-tight truncate"></h4>
                <p class="toast-msg text-xs sm:text-[13px] mt-0.5 leading-snug line-clamp-2"></p>
              </div>
              <button type="button" class="toast-close-btn -mr-1 p-1.5 rounded-lg shrink-0 cursor-pointer" aria-label="Tutup">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                  <line x1="18" y1="6" x2="6" y2="18"></line>
                  <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
              </button>
            </div>
            <div class="toast-progress-track">
              <div class="toast-progress-fill"></div>
            </div>
          </div>
        `);

        $toast.on('click', function () {
          dismissToast($toast);
        });
        $toast.find('.toast-close-btn').on('click', function (e) {
          e.stopPropagation();
          dismissToast($toast);
        });
        $toast.find('.toast-progress-fill').on('animationend', function () {
          dismissToast($toast);
        });

        container.append($toast);
      }

      $toast
        .removeClass('toast-leave')
        .attr('data-toast-type', safeType)
        .attr('role', safeType === 'error' ? 'alert' : 'status');

      $toast.find('.toast-badge').html(meta.icon);
      $toast.find('.toast-title').text(resolvedTitle);
      $toast.find('.toast-msg').text(message || '');

      // Restart CSS progress animation (GPU-composited scaleX, pause-on-hover via CSS)
      const $fill = $toast.find('.toast-progress-fill');
      $fill.removeClass('is-running').css('--toast-duration', resolvedDuration + 'ms');
      if ($fill[0]) void $fill[0].offsetWidth;
      $fill.addClass('is-running');
    },

    /**
     * Dialog konfirmasi berbasis Promise kustom (TANPA confirm bawaan browser Chrome).
     * @param {string} message
     * @param {string} [title='Konfirmasi']
     * @returns {Promise<boolean>}
     */
    confirm: function (message, title) {
      return new Promise(function (resolve) {
        let modal = $('#modal-confirm');
        if (!modal.length) {
          // Buat modal dinamis jika belum ada di DOM
          const dynamicModal = $(`
            <div id="modal-confirm" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
              <div class="fixed inset-0 bg-black/50 transition-opacity backdrop-fade" data-modal-dismiss></div>
              <div class="flex min-h-full items-end sm:items-center justify-center p-0 sm:p-4">
                <div class="relative w-full sm:max-w-md rounded-t-2xl sm:rounded-2xl bg-white p-6 shadow-lg border-t sm:border border-line max-h-[90vh] overflow-y-auto">
                  <div class="w-10 h-1 bg-line rounded-full mx-auto mb-4 sm:hidden"></div>
                  <h3 id="modal-confirm-title" class="text-xl font-bold tracking-tight text-ink">Konfirmasi</h3>
                  <p id="modal-confirm-message" class="mt-2 text-sm text-subtle leading-relaxed"></p>
                  <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                    <button type="button" id="modal-confirm-cancel" class="h-12 px-6 rounded-full bg-surface text-ink font-medium hover:bg-neutral-200 transition-colors" data-modal-dismiss>
                      Batal
                    </button>
                    <button type="button" id="modal-confirm-ok" class="h-12 px-6 rounded-full bg-black text-white font-medium hover:bg-neutral-800 transition-colors">
                      Ya, Lanjutkan
                    </button>
                  </div>
                </div>
              </div>
            </div>
          `);
          $('body').append(dynamicModal);
          modal = dynamicModal;
        }

        $('#modal-confirm-title').text(title || 'Konfirmasi');
        $('#modal-confirm-message').text(message);
        UI.openModal('modal-confirm');

        function cleanup(result) {
          $('#modal-confirm-ok').off('click.confirm');
          $('#modal-confirm-cancel').off('click.confirm');
          modal.find('[data-modal-dismiss]').off('click.confirm');
          $(document).off('keydown.confirm_esc');
          UI.closeModal('modal-confirm');
          resolve(result);
        }

        $('#modal-confirm-ok').one('click.confirm', function () {
          cleanup(true);
        });

        $('#modal-confirm-cancel, #modal-confirm [data-modal-dismiss]').one('click.confirm', function () {
          cleanup(false);
        });

        $(document).one('keydown.confirm_esc', function (e) {
          if (e.key === 'Escape' || e.keyCode === 27) {
            cleanup(false);
          }
        });
      });
    },

    /**
     * Buka modal dialog berdasarkan ID elemen.
     * @param {string} id
     */
    openModal: function (id) {
      const cleanId = id.replace(/^#/, '');
      const modal = $('#' + cleanId);
      if (modal.length) {
        lastFocused[cleanId] = document.activeElement;
        const $title = modal.find('h2, h3').first();
        if ($title.length) {
          if (!$title.attr('id')) $title.attr('id', cleanId + '-title');
          modal.attr('aria-labelledby', $title.attr('id'));
        }
        modal.removeClass('hidden');
        $('body').addClass('overflow-hidden');

        // Pindahkan fokus ke elemen interaktif pertama (selain tombol tutup)
        const $focusable = modal.find(FOCUSABLE).filter(':visible').not('[data-modal-dismiss][aria-label]');
        const $target = $focusable.first().length ? $focusable.first() : modal.find(FOCUSABLE).filter(':visible').first();
        if ($target.length) {
          setTimeout(function () { $target[0].focus({ preventScroll: true }); }, 30);
        }
      }
    },

    /**
     * Tutup modal dialog berdasarkan ID elemen.
     * @param {string} id
     */
    closeModal: function (id) {
      const cleanId = id.replace(/^#/, '');
      const modal = $('#' + cleanId);
      if (modal.length) {
        modal.addClass('hidden');
        if ($('.fixed[role="dialog"]:not(.hidden)').length === 0) {
          $('body').removeClass('overflow-hidden');
        }
        // Kembalikan fokus ke elemen pemicu
        const prev = lastFocused[cleanId];
        delete lastFocused[cleanId];
        if (prev && document.body.contains(prev) && typeof prev.focus === 'function') {
          prev.focus({ preventScroll: true });
        }
      }
    },

    /**
     * Pasang / lepas state loading pada tombol.
     * @param {HTMLElement|string|jQuery} button
     * @param {boolean} isLoading
     */
    setLoading: function (button, isLoading) {
      const $btn = $(button);
      if (!$btn.length) return;

      if (isLoading) {
        if (!$btn.data('original-html')) {
          $btn.data('original-html', $btn.html());
        }
        $btn.prop('disabled', true);
        $btn.addClass('opacity-60 cursor-not-allowed');
        $btn.html(`
          <span class="inline-flex items-center justify-center gap-2">
            <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <span>Memproses...</span>
          </span>
        `);
      } else {
        const orig = $btn.data('original-html');
        if (orig) {
          $btn.html(orig);
        }
        $btn.prop('disabled', false);
        $btn.removeClass('opacity-60 cursor-not-allowed');
      }
    },

    /**
     * Escape string untuk mencegah XSS baik di teks maupun atribut HTML (termasuk " dan ').
     * @param {any} text
     * @returns {string}
     */
    escape: function (text) {
      if (text === null || text === undefined) {
        return '';
      }
      return String(text).replace(/[&<>"']/g, function (ch) {
        switch (ch) {
          case '&': return '&amp;';
          case '<': return '&lt;';
          case '>': return '&gt;';
          case '"': return '&quot;';
          case "'": return '&#39;';
          default:  return ch;
        }
      });
    },

    /**
     * Tampilkan state kosong (empty state) bersih sesuai prd.md §12.3.
     * @param {HTMLElement|string|jQuery} container
     * @param {string} [text='Tidak ada data.']
     * @param {string} [actionHtml='']
     */
    empty: function (container, text, actionHtml) {
      const $el = $(container);
      const msg = text || 'Tidak ada data.';
      const action = actionHtml ? `<div class="mt-4">${actionHtml}</div>` : '';
      $el.html(`
        <div class="py-16 text-center">
          <p class="text-sm font-medium text-subtle">${UI.escape(msg)}</p>
          ${action}
        </div>
      `);
    },

    /**
     * Tampilkan state error dengan pesan dan tombol aksi coba lagi.
     * @param {HTMLElement|string|jQuery} container
     * @param {string} [text='Terjadi kesalahan saat memuat data.']
     * @param {Function} [retryFn=null]
     */
    error: function (container, text, retryFn) {
      const $el = $(container);
      const msg = text || 'Terjadi kesalahan saat memuat data.';
      $el.html(`
        <div class="py-16 text-center">
          <p class="text-sm font-medium text-danger">${UI.escape(msg)}</p>
          ${retryFn ? `<button type="button" class="btn-retry mt-4 h-9 px-4 rounded-full bg-surface text-ink text-xs font-medium hover:bg-neutral-200 transition-colors">Coba lagi</button>` : ''}
        </div>
      `);

      if (retryFn) {
        $el.find('.btn-retry').on('click', function () {
          retryFn();
        });
      }
    },

    /**
     * Hasilkan markup skeleton loader abu-abu (animate-pulse).
     * @param {number} [count=3]
     * @returns {string}
     */
    skeleton: function (count) {
      const c = count || 3;
      let html = '<div class="space-y-3 animate-pulse">';
      for (let i = 0; i < c; i++) {
        html += '<div class="h-16 rounded-xl bg-surface"></div>';
      }
      html += '</div>';
      return html;
    }
  };
})(jQuery);
