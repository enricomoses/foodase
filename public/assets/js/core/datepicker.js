/**
 * FoodEase Custom DatePicker (Calendar) Component
 * Reusable, Accessible (WAI-ARIA), Zero-Dependency (jQuery 3.7.1 + Vanilla JS)
 *
 * Fitur standar industri:
 * - Progressive enhancement otomatis untuk semua <input type="date"> (kecuali [data-native-date])
 * - Nilai internal selalu ISO 8601 (YYYY-MM-DD) — standar PHP/MySQL/HTML5 FormData
 * - Tampilan ramah pengguna yang mengikuti bahasa aktif (ID / EN)
 * - Portal rendering (position: fixed di <body>) dengan collision detection & auto-flip
 * - 3 mode navigasi: Hari (grid 7x6), Bulan (grid 3x4), Tahun (grid 3x4 dekade)
 * - Mendukung atribut native: min, max, required, disabled, form reset, dan <label for>
 * - Navigasi keyboard penuh (Arrow keys, PageUp/PageDown, Home/End, Enter, Space, Escape)
 * - Sinkronisasi dua arah otomatis dengan jQuery $.valHooks.date & MutationObserver
 * - API programatik: DatePicker.init(), DatePicker.mount(), DatePicker.sync(),
 *   DatePicker.setValue(), DatePicker.getValue(), DatePicker.open(), DatePicker.close(),
 *   DatePicker.closeAll(), DatePicker.destroy()
 */
window.DatePicker = (function ($, window, document) {
  'use strict';

  var instances = new WeakMap();
  var activeInstance = null;
  var uidCounter = 0;
  var globalBound = false;
  var valHookInstalled = false;

  var ISO_RE = /^(\d{4})-(\d{2})-(\d{2})$/;

  var LOCALES = {
    id: {
      months: [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
      ],
      monthsShort: [
        'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
      ],
      weekdays: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
      placeholder: 'Pilih tanggal',
      today: 'Hari Ini',
      clear: 'Hapus',
      prevMonth: 'Bulan sebelumnya',
      nextMonth: 'Bulan berikutnya',
      prevYear: 'Tahun sebelumnya',
      nextYear: 'Tahun berikutnya',
      prevDecade: 'Dekade sebelumnya',
      nextDecade: 'Dekade berikutnya',
      chooseDate: 'Pilih tanggal'
    },
    en: {
      months: [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
      ],
      monthsShort: [
        'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
        'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'
      ],
      weekdays: ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'],
      placeholder: 'Select date',
      today: 'Today',
      clear: 'Clear',
      prevMonth: 'Previous month',
      nextMonth: 'Next month',
      prevYear: 'Previous year',
      nextYear: 'Next year',
      prevDecade: 'Previous decade',
      nextDecade: 'Next decade',
      chooseDate: 'Choose date'
    }
  };

  var DEFAULTS = {
    placeholder: '',
    variant: 'auto',   // 'auto' | 'default' | 'admin' | 'checkout'
    size: 'auto',      // 'auto' | 'sm' | 'md' | 'md-lg' | 'lg'
    clearable: true,
    onChange: null
  };

  var CALENDAR_SVG =
    '<svg class="fe-dp-cal-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
      '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>' +
      '<line x1="16" y1="2" x2="16" y2="6"></line>' +
      '<line x1="8" y1="2" x2="8" y2="6"></line>' +
      '<line x1="3" y1="10" x2="21" y2="10"></line>' +
    '</svg>';

  var CHEV_LEFT_SVG =
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
      '<polyline points="15 18 9 12 15 6"></polyline>' +
    '</svg>';

  var CHEV_RIGHT_SVG =
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
      '<polyline points="9 18 15 12 9 6"></polyline>' +
    '</svg>';

  var LAYOUT_CLASS_RE = /^(w-|min-w-|max-w-|flex-|grow|shrink|basis-|self-|col-span-|row-span-|order-|sm:(w-|min-w-|max-w-|flex-|col-span-)|md:(w-|min-w-|max-w-|flex-|col-span-)|lg:(w-|min-w-|max-w-|flex-|col-span-))/;

  function getLocale() {
    var lang = 'id';
    if (window.I18n && typeof window.I18n.getLang === 'function') {
      lang = window.I18n.getLang() || 'id';
    } else if (document.documentElement && document.documentElement.lang) {
      lang = document.documentElement.lang.slice(0, 2).toLowerCase();
    }
    return LOCALES[lang] || LOCALES.id;
  }

  function pad2(n) {
    return n < 10 ? '0' + n : String(n);
  }

  function formatISO(year, monthIndex, day) {
    return String(year) + '-' + pad2(monthIndex + 1) + '-' + pad2(day);
  }

  function parseISO(str) {
    if (!str || typeof str !== 'string') return null;
    var m = ISO_RE.exec(str.trim());
    if (!m) return null;
    var y = parseInt(m[1], 10);
    var mo = parseInt(m[2], 10) - 1;
    var d = parseInt(m[3], 10);
    var dt = new Date(y, mo, d);
    if (dt.getFullYear() !== y || dt.getMonth() !== mo || dt.getDate() !== d) {
      return null;
    }
    return { year: y, month: mo, day: d, iso: formatISO(y, mo, d) };
  }

  function todayParts() {
    var now = new Date();
    return {
      year: now.getFullYear(),
      month: now.getMonth(),
      day: now.getDate(),
      iso: formatISO(now.getFullYear(), now.getMonth(), now.getDate())
    };
  }

  function formatDisplay(isoStr) {
    var parts = parseISO(isoStr);
    if (!parts) return '';
    var loc = getLocale();
    return parts.day + ' ' + loc.monthsShort[parts.month] + ' ' + parts.year;
  }

  function daysInMonth(year, monthIndex) {
    return new Date(year, monthIndex + 1, 0).getDate();
  }

  function resolveInputEl(target) {
    if (!target) return null;
    if (typeof target === 'string') return document.querySelector(target);
    if (target.jquery) return target.get(0) || null;
    if (target.nodeType === 1) return target;
    return null;
  }

  function parseBool(val, fallback) {
    if (val === undefined || val === null || val === '') return fallback;
    if (val === true || val === 'true' || val === '1') return true;
    if (val === false || val === 'false' || val === '0') return false;
    return fallback;
  }

  function detectVariant(inputEl, requested) {
    if (requested && requested !== 'auto') return requested;
    if (inputEl.closest('#checkout-page') || inputEl.classList.contains('checkout-input')) {
      return 'checkout';
    }
    if (document.body && document.body.classList.contains('fe-admin-body')) {
      return 'admin';
    }
    return 'default';
  }

  function detectSize(inputEl, requested) {
    if (requested && requested !== 'auto') return requested;
    var cls = inputEl.className || '';
    if (/\bh-9\b/.test(cls)) return 'sm';
    if (/\bh-12\b/.test(cls)) return 'lg';
    if (/\bh-11\b/.test(cls)) return 'md-lg';
    return 'md';
  }

  function extractLayoutClasses(inputEl) {
    var classes = (inputEl.className || '').split(/\s+/).filter(Boolean);
    var kept = [];
    for (var i = 0; i < classes.length; i++) {
      if (LAYOUT_CLASS_RE.test(classes[i])) {
        kept.push(classes[i]);
      }
    }
    return kept;
  }

  function findLabelFor(inputEl) {
    if (!inputEl.id) return null;
    try {
      return document.querySelector('label[for="' + CSS.escape(inputEl.id) + '"]');
    } catch (e) {
      return document.querySelector('label[for="' + inputEl.id.replace(/"/g, '\\"') + '"]');
    }
  }

  function installValHook() {
    if (valHookInstalled || !$ || !$.valHooks) return;
    valHookInstalled = true;

    var existingHook = $.valHooks.date || {};
    var origSet = existingHook.set;

    $.valHooks.date = Object.assign({}, existingHook, {
      set: function (elem, value) {
        var result;
        if (typeof origSet === 'function') {
          result = origSet.call(this, elem, value);
        } else {
          elem.value = value === null || value === undefined ? '' : String(value);
          result = elem.value;
        }
        var inst = instances.get(elem);
        if (inst && !inst._internalUpdate) {
          inst.sync();
        }
        return result;
      }
    });
  }

  function bindGlobalListeners() {
    if (globalBound) return;
    globalBound = true;

    // Tutup saat klik di luar trigger & panel
    document.addEventListener('pointerdown', function (e) {
      if (!activeInstance) return;
      var target = e.target;
      if (
        activeInstance.wrapper.contains(target) ||
        activeInstance.panel.contains(target)
      ) {
        return;
      }
      activeInstance.close(false);
    }, true);

    // Capture-phase Escape: tutup kalender lebih dulu tanpa menutup modal induk
    document.addEventListener('keydown', function (e) {
      if (!activeInstance) return;
      if (e.key === 'Escape' || e.keyCode === 27) {
        e.preventDefault();
        e.stopImmediatePropagation();
        activeInstance.close(true);
      }
    }, true);

    // Reposisi saat scroll atau resize
    var rafId = null;
    function scheduleReposition(e) {
      if (!activeInstance) return;
      if (e && e.target && activeInstance.panel.contains(e.target)) {
        return;
      }
      if (rafId) return;
      rafId = window.requestAnimationFrame(function () {
        rafId = null;
        if (activeInstance) {
          activeInstance.reposition();
        }
      });
    }

    window.addEventListener('resize', scheduleReposition, { passive: true });
    window.addEventListener('scroll', scheduleReposition, { passive: true, capture: true });

    // Sinkronisasi saat form di-reset
    document.addEventListener('reset', function (e) {
      var form = e.target;
      if (!form || !form.querySelectorAll) return;
      window.setTimeout(function () {
        var inputs = form.querySelectorAll('input[data-fe-dp-enhanced="1"]');
        for (var i = 0; i < inputs.length; i++) {
          var inst = instances.get(inputs[i]);
          if (inst) inst.sync();
        }
      }, 0);
    });

    // Klik <label for="id"> memfokuskan trigger kustom
    document.addEventListener('click', function (e) {
      var label = e.target && e.target.closest ? e.target.closest('label[for]') : null;
      if (!label) return;
      var forId = label.getAttribute('for');
      if (!forId) return;
      var inputEl = document.getElementById(forId);
      if (!inputEl) return;
      var inst = instances.get(inputEl);
      if (!inst || inputEl.disabled) return;
      e.preventDefault();
      inst.trigger.focus();
    });

    // Sinkronisasi saat bahasa (I18n) berubah
    $(document).on('app:lang-changed', function () {
      var inputs = document.querySelectorAll('input[data-fe-dp-enhanced="1"]');
      for (var i = 0; i < inputs.length; i++) {
        var inst = instances.get(inputs[i]);
        if (inst) {
          inst.sync();
          if (inst.isOpen) inst._renderPanel();
        }
      }
    });
  }

  /**
   * Kelas internal untuk satu instance DatePicker.
   */
  function DatePickerInstance(inputEl, userOptions) {
    this.input = inputEl;
    this.uid = ++uidCounter;
    this.isOpen = false;
    this.viewMode = 'days'; // 'days' | 'months' | 'years'
    this.viewYear = todayParts().year;
    this.viewMonth = todayParts().month;
    this.focusedISO = todayParts().iso;
    this._internalUpdate = false;
    this._observer = null;
    this._isDestroyed = false;

    var ds = inputEl.dataset || {};
    this.options = Object.assign({}, DEFAULTS, userOptions || {}, {
      placeholder: (userOptions && userOptions.placeholder !== undefined)
        ? userOptions.placeholder
        : (ds.datepickerPlaceholder || ''),
      variant: detectVariant(inputEl, (userOptions && userOptions.variant) || ds.datepickerVariant),
      size: detectSize(inputEl, (userOptions && userOptions.size) || ds.datepickerSize),
      clearable: parseBool(
        (userOptions && userOptions.clearable !== undefined) ? userOptions.clearable : ds.datepickerClearable,
        DEFAULTS.clearable
      )
    });

    this._buildDOM();
    this._bindEvents();
    this._observeInput();
    this.sync();

    inputEl.setAttribute('data-fe-dp-enhanced', '1');
    instances.set(inputEl, this);
  }

  DatePickerInstance.prototype._buildDOM = function () {
    var inputEl = this.input;
    var layoutClasses = extractLayoutClasses(inputEl);

    // Wrapper
    var wrapper = document.createElement('div');
    wrapper.className = 'fe-dp fe-dp--' + this.options.variant + ' fe-dp--' + this.options.size +
      (layoutClasses.length ? ' ' + layoutClasses.join(' ') : '');
    wrapper.setAttribute('data-fe-dp-id', String(this.uid));

    // Bungkus <input type="date"> native di dalam wrapper
    inputEl.parentNode.insertBefore(wrapper, inputEl);
    wrapper.appendChild(inputEl);

    // Sembunyikan input native secara visual namun tetap ikut FormData & API DOM
    inputEl.classList.add('fe-dp-native');
    inputEl.setAttribute('tabindex', '-1');
    inputEl.setAttribute('aria-hidden', 'true');

    // Trigger Button
    var trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'fe-dp-trigger';
    trigger.id = 'fe-dp-trigger-' + this.uid;
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-controls', 'fe-dp-panel-' + this.uid);

    var labelEl = findLabelFor(inputEl);
    if (labelEl) {
      if (!labelEl.id) {
        labelEl.id = 'fe-dp-label-' + this.uid;
      }
      trigger.setAttribute('aria-labelledby', labelEl.id + ' ' + trigger.id);
    } else if (inputEl.getAttribute('aria-label')) {
      trigger.setAttribute('aria-label', inputEl.getAttribute('aria-label'));
    }

    var valueSpan = document.createElement('span');
    valueSpan.className = 'fe-dp-value';
    trigger.appendChild(valueSpan);

    var iconSpan = document.createElement('span');
    iconSpan.className = 'fe-dp-icon';
    iconSpan.innerHTML = CALENDAR_SVG;
    trigger.appendChild(iconSpan);

    wrapper.appendChild(trigger);

    // Portal Panel
    var panel = document.createElement('div');
    panel.className = 'fe-dp-panel fe-dp-panel--' + this.options.variant;
    panel.id = 'fe-dp-panel-' + this.uid;
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-modal', 'false');
    panel.setAttribute('aria-label', getLocale().chooseDate);
    panel.hidden = true;

    // Header (Prev | Title Button | Next)
    var header = document.createElement('div');
    header.className = 'fe-dp-header';

    var prevBtn = document.createElement('button');
    prevBtn.type = 'button';
    prevBtn.className = 'fe-dp-nav-btn';
    prevBtn.innerHTML = CHEV_LEFT_SVG;

    var titleBtn = document.createElement('button');
    titleBtn.type = 'button';
    titleBtn.className = 'fe-dp-title-btn';

    var nextBtn = document.createElement('button');
    nextBtn.type = 'button';
    nextBtn.className = 'fe-dp-nav-btn';
    nextBtn.innerHTML = CHEV_RIGHT_SVG;

    header.appendChild(prevBtn);
    header.appendChild(titleBtn);
    header.appendChild(nextBtn);
    panel.appendChild(header);

    // Body (Grid hari / bulan / tahun)
    var body = document.createElement('div');
    body.className = 'fe-dp-body';
    panel.appendChild(body);

    // Footer (Clear | Today)
    var footer = document.createElement('div');
    footer.className = 'fe-dp-footer';

    var clearBtn = document.createElement('button');
    clearBtn.type = 'button';
    clearBtn.className = 'fe-dp-footer-btn fe-dp-footer-btn--clear';

    var todayBtn = document.createElement('button');
    todayBtn.type = 'button';
    todayBtn.className = 'fe-dp-footer-btn fe-dp-footer-btn--today';

    footer.appendChild(clearBtn);
    footer.appendChild(todayBtn);
    panel.appendChild(footer);

    this.wrapper = wrapper;
    this.trigger = trigger;
    this.valueEl = valueSpan;
    this.panel = panel;
    this.prevBtn = prevBtn;
    this.titleBtn = titleBtn;
    this.nextBtn = nextBtn;
    this.bodyEl = body;
    this.clearBtn = clearBtn;
    this.todayBtn = todayBtn;
  };

  DatePickerInstance.prototype._bindEvents = function () {
    var self = this;

    this._onTriggerClick = function (e) {
      e.preventDefault();
      if (self.input.disabled) return;
      self.toggle();
    };

    this._onTriggerKeydown = function (e) {
      if (self.input.disabled) return;
      var key = e.key;
      if (key === 'Enter' || key === ' ' || key === 'ArrowDown') {
        e.preventDefault();
        if (!self.isOpen) self.open();
      } else if ((key === 'Backspace' || key === 'Delete') && self._canClear()) {
        e.preventDefault();
        self.setValue('', true);
      }
    };

    this._onPrevClick = function (e) {
      e.preventDefault();
      self._stepView(-1);
    };

    this._onNextClick = function (e) {
      e.preventDefault();
      self._stepView(1);
    };

    this._onTitleClick = function (e) {
      e.preventDefault();
      if (self.viewMode === 'days') {
        self.viewMode = 'months';
      } else if (self.viewMode === 'months') {
        self.viewMode = 'years';
      } else {
        self.viewMode = 'days';
      }
      self._renderPanel();
    };

    this._onBodyClick = function (e) {
      var btn = e.target.closest('button[data-dp-action]');
      if (!btn || btn.disabled) return;
      var action = btn.getAttribute('data-dp-action');
      if (action === 'day') {
        var iso = btn.getAttribute('data-iso');
        if (iso) {
          self.setValue(iso, true);
          self.close(true);
        }
      } else if (action === 'month') {
        self.viewMonth = parseInt(btn.getAttribute('data-month'), 10);
        self.viewMode = 'days';
        self._renderPanel();
      } else if (action === 'year') {
        self.viewYear = parseInt(btn.getAttribute('data-year'), 10);
        self.viewMode = 'months';
        self._renderPanel();
      }
    };

    this._onBodyKeydown = function (e) {
      if (self.viewMode !== 'days') return;
      var key = e.key;
      var cur = parseISO(self.focusedISO) || todayParts();
      var dt = new Date(cur.year, cur.month, cur.day);
      var handled = true;

      if (key === 'ArrowLeft') {
        dt.setDate(dt.getDate() - 1);
      } else if (key === 'ArrowRight') {
        dt.setDate(dt.getDate() + 1);
      } else if (key === 'ArrowUp') {
        dt.setDate(dt.getDate() - 7);
      } else if (key === 'ArrowDown') {
        dt.setDate(dt.getDate() + 7);
      } else if (key === 'Home') {
        dt.setDate(dt.getDate() - dt.getDay());
      } else if (key === 'End') {
        dt.setDate(dt.getDate() + (6 - dt.getDay()));
      } else if (key === 'PageUp') {
        if (e.shiftKey) dt.setFullYear(dt.getFullYear() - 1);
        else dt.setMonth(dt.getMonth() - 1);
      } else if (key === 'PageDown') {
        if (e.shiftKey) dt.setFullYear(dt.getFullYear() + 1);
        else dt.setMonth(dt.getMonth() + 1);
      } else if (key === 'Enter' || key === ' ') {
        e.preventDefault();
        if (!self._isOutOfRange(self.focusedISO)) {
          self.setValue(self.focusedISO, true);
          self.close(true);
        }
        return;
      } else {
        handled = false;
      }

      if (handled) {
        e.preventDefault();
        self.viewYear = dt.getFullYear();
        self.viewMonth = dt.getMonth();
        self.focusedISO = formatISO(dt.getFullYear(), dt.getMonth(), dt.getDate());
        self._renderPanel();
        var focusTarget = self.bodyEl.querySelector('button[data-iso="' + self.focusedISO + '"]');
        if (focusTarget) focusTarget.focus();
      }
    };

    this._onClearClick = function (e) {
      e.preventDefault();
      if (!self._canClear()) return;
      self.setValue('', true);
      self.close(true);
    };

    this._onTodayClick = function (e) {
      e.preventDefault();
      var t = todayParts();
      if (self._isOutOfRange(t.iso)) return;
      self.setValue(t.iso, true);
      self.close(true);
    };

    this._onNativeChange = function () {
      if (!self._internalUpdate) {
        self.sync();
      }
    };

    this._onNativeFocus = function () {
      if (!self.input.disabled) {
        self.trigger.focus();
      }
    };

    this.trigger.addEventListener('click', this._onTriggerClick);
    this.trigger.addEventListener('keydown', this._onTriggerKeydown);
    this.prevBtn.addEventListener('click', this._onPrevClick);
    this.nextBtn.addEventListener('click', this._onNextClick);
    this.titleBtn.addEventListener('click', this._onTitleClick);
    this.bodyEl.addEventListener('click', this._onBodyClick);
    this.bodyEl.addEventListener('keydown', this._onBodyKeydown);
    this.clearBtn.addEventListener('click', this._onClearClick);
    this.todayBtn.addEventListener('click', this._onTodayClick);
    this.input.addEventListener('change', this._onNativeChange);
    this.input.addEventListener('focus', this._onNativeFocus);
  };

  DatePickerInstance.prototype._observeInput = function () {
    var self = this;
    if (typeof window.MutationObserver !== 'function') return;

    this._observer = new window.MutationObserver(function () {
      self.sync();
      if (self.isOpen) self._renderPanel();
    });

    this._observer.observe(this.input, {
      attributes: true,
      attributeFilter: ['disabled', 'class', 'min', 'max', 'required']
    });
  };

  DatePickerInstance.prototype._canClear = function () {
    return this.options.clearable && !this.input.required;
  };

  DatePickerInstance.prototype._isOutOfRange = function (isoStr) {
    var minVal = (this.input.min || '').trim();
    var maxVal = (this.input.max || '').trim();
    if (minVal && ISO_RE.test(minVal) && isoStr < minVal) return true;
    if (maxVal && ISO_RE.test(maxVal) && isoStr > maxVal) return true;
    return false;
  };

  DatePickerInstance.prototype._stepView = function (delta) {
    if (this.viewMode === 'days') {
      this.viewMonth += delta;
      if (this.viewMonth < 0) {
        this.viewMonth = 11;
        this.viewYear -= 1;
      } else if (this.viewMonth > 11) {
        this.viewMonth = 0;
        this.viewYear += 1;
      }
    } else if (this.viewMode === 'months') {
      this.viewYear += delta;
    } else {
      this.viewYear += delta * 12;
    }
    this._renderPanel();
  };

  DatePickerInstance.prototype.sync = function () {
    var raw = (this.input.value || '').trim();
    var loc = getLocale();
    var formatted = formatDisplay(raw);
    var isPlaceholder = !formatted;

    this.valueEl.textContent = isPlaceholder
      ? (this.options.placeholder || loc.placeholder)
      : formatted;
    this.valueEl.classList.toggle('is-placeholder', isPlaceholder);

    var isDisabled = !!this.input.disabled;
    this.trigger.disabled = isDisabled;
    this.wrapper.classList.toggle('is-disabled', isDisabled);

    var isInvalid = this.input.classList.contains('border-danger') ||
      this.input.classList.contains('is-invalid');
    this.wrapper.classList.toggle('is-invalid', isInvalid);
    this.trigger.setAttribute('aria-invalid', isInvalid ? 'true' : 'false');
  };

  DatePickerInstance.prototype.setValue = function (isoValue, triggerChange) {
    var clean = isoValue ? String(isoValue).trim() : '';
    if (clean !== '' && !parseISO(clean)) {
      return;
    }
    var prevVal = this.input.value;

    this._internalUpdate = true;
    this.input.value = clean;
    this._internalUpdate = false;

    this.sync();

    if (triggerChange && prevVal !== this.input.value) {
      $(this.input).trigger('change');
      if (typeof this.options.onChange === 'function') {
        this.options.onChange(this.input.value, this.input);
      }
    }
  };

  DatePickerInstance.prototype._renderPanel = function () {
    var loc = getLocale();
    var selectedISO = (this.input.value || '').trim();
    var todayISO = todayParts().iso;

    this.panel.setAttribute('aria-label', loc.chooseDate);
    this.clearBtn.textContent = loc.clear;
    this.clearBtn.hidden = !this._canClear();
    this.todayBtn.textContent = loc.today;
    this.todayBtn.disabled = this._isOutOfRange(todayISO);

    this.bodyEl.textContent = '';

    if (this.viewMode === 'days') {
      this.prevBtn.setAttribute('aria-label', loc.prevMonth);
      this.nextBtn.setAttribute('aria-label', loc.nextMonth);
      this.titleBtn.textContent = loc.months[this.viewMonth] + ' ' + this.viewYear;
      this._renderDaysGrid(loc, selectedISO, todayISO);
    } else if (this.viewMode === 'months') {
      this.prevBtn.setAttribute('aria-label', loc.prevYear);
      this.nextBtn.setAttribute('aria-label', loc.nextYear);
      this.titleBtn.textContent = String(this.viewYear);
      this._renderMonthsGrid(loc, selectedISO);
    } else {
      var startYear = Math.floor(this.viewYear / 12) * 12;
      this.prevBtn.setAttribute('aria-label', loc.prevDecade);
      this.nextBtn.setAttribute('aria-label', loc.nextDecade);
      this.titleBtn.textContent = startYear + ' – ' + (startYear + 11);
      this._renderYearsGrid(startYear, selectedISO);
    }
  };

  DatePickerInstance.prototype._renderDaysGrid = function (loc, selectedISO, todayISO) {
    var weekdaysRow = document.createElement('div');
    weekdaysRow.className = 'fe-dp-weekdays';
    weekdaysRow.setAttribute('aria-hidden', 'true');
    for (var w = 0; w < 7; w++) {
      var wd = document.createElement('span');
      wd.className = 'fe-dp-weekday';
      wd.textContent = loc.weekdays[w];
      weekdaysRow.appendChild(wd);
    }
    this.bodyEl.appendChild(weekdaysRow);

    var grid = document.createElement('div');
    grid.className = 'fe-dp-days';
    grid.setAttribute('role', 'grid');

    var firstDayOfWeek = new Date(this.viewYear, this.viewMonth, 1).getDay();
    var totalDays = daysInMonth(this.viewYear, this.viewMonth);
    var prevMonthYear = this.viewMonth === 0 ? this.viewYear - 1 : this.viewYear;
    var prevMonthIdx = this.viewMonth === 0 ? 11 : this.viewMonth - 1;
    var prevMonthDays = daysInMonth(prevMonthYear, prevMonthIdx);

    var nextMonthYear = this.viewMonth === 11 ? this.viewYear + 1 : this.viewYear;
    var nextMonthIdx = this.viewMonth === 11 ? 0 : this.viewMonth + 1;

    var cells = [];
    // Hari dari bulan sebelumnya
    for (var i = firstDayOfWeek - 1; i >= 0; i--) {
      var pd = prevMonthDays - i;
      cells.push({
        year: prevMonthYear,
        month: prevMonthIdx,
        day: pd,
        iso: formatISO(prevMonthYear, prevMonthIdx, pd),
        outside: true
      });
    }
    // Hari bulan aktif
    for (var d = 1; d <= totalDays; d++) {
      cells.push({
        year: this.viewYear,
        month: this.viewMonth,
        day: d,
        iso: formatISO(this.viewYear, this.viewMonth, d),
        outside: false
      });
    }
    // Lengkapi hingga 42 sel (6 baris) agar tinggi kalender stabil
    var nextDay = 1;
    while (cells.length < 42) {
      cells.push({
        year: nextMonthYear,
        month: nextMonthIdx,
        day: nextDay,
        iso: formatISO(nextMonthYear, nextMonthIdx, nextDay),
        outside: true
      });
      nextDay++;
    }

    var frag = document.createDocumentFragment();
    for (var c = 0; c < cells.length; c++) {
      var cell = cells[c];
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'fe-dp-day';
      btn.textContent = String(cell.day);
      btn.setAttribute('data-dp-action', 'day');
      btn.setAttribute('data-iso', cell.iso);
      btn.setAttribute('aria-label', cell.day + ' ' + loc.months[cell.month] + ' ' + cell.year);

      var isSelected = selectedISO === cell.iso;
      var isToday = todayISO === cell.iso;
      var isDisabled = this._isOutOfRange(cell.iso);

      if (cell.outside) btn.classList.add('is-outside');
      if (isToday) btn.classList.add('is-today');
      if (isSelected) {
        btn.classList.add('is-selected');
        btn.setAttribute('aria-selected', 'true');
      } else {
        btn.setAttribute('aria-selected', 'false');
      }
      if (isDisabled) {
        btn.disabled = true;
        btn.classList.add('is-disabled');
      }

      btn.tabIndex = (cell.iso === this.focusedISO) ? 0 : -1;
      frag.appendChild(btn);
    }

    grid.appendChild(frag);
    this.bodyEl.appendChild(grid);
  };

  DatePickerInstance.prototype._renderMonthsGrid = function (loc, selectedISO) {
    var sel = parseISO(selectedISO);
    var now = todayParts();
    var grid = document.createElement('div');
    grid.className = 'fe-dp-grid-3';

    for (var m = 0; m < 12; m++) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'fe-dp-cell';
      btn.textContent = loc.monthsShort[m];
      btn.setAttribute('data-dp-action', 'month');
      btn.setAttribute('data-month', String(m));

      if (sel && sel.year === this.viewYear && sel.month === m) {
        btn.classList.add('is-selected');
      }
      if (now.year === this.viewYear && now.month === m) {
        btn.classList.add('is-today');
      }
      grid.appendChild(btn);
    }
    this.bodyEl.appendChild(grid);
  };

  DatePickerInstance.prototype._renderYearsGrid = function (startYear, selectedISO) {
    var sel = parseISO(selectedISO);
    var now = todayParts();
    var grid = document.createElement('div');
    grid.className = 'fe-dp-grid-3';

    for (var y = startYear; y < startYear + 12; y++) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'fe-dp-cell';
      btn.textContent = String(y);
      btn.setAttribute('data-dp-action', 'year');
      btn.setAttribute('data-year', String(y));

      if (sel && sel.year === y) {
        btn.classList.add('is-selected');
      }
      if (now.year === y) {
        btn.classList.add('is-today');
      }
      grid.appendChild(btn);
    }
    this.bodyEl.appendChild(grid);
  };

  DatePickerInstance.prototype.reposition = function () {
    if (!this.isOpen) return;
    var rect = this.trigger.getBoundingClientRect();
    var vw = window.innerWidth || document.documentElement.clientWidth;
    var vh = window.innerHeight || document.documentElement.clientHeight;
    var gap = 6;
    var panelW = Math.min(296, vw - 16);
    var panelH = this.panel.offsetHeight || 330;

    var left = rect.left;
    if (left + panelW > vw - 8) {
      left = Math.max(8, rect.right - panelW);
    }
    if (left < 8) left = 8;

    var spaceBelow = vh - rect.bottom - gap;
    var spaceAbove = rect.top - gap;
    var placeTop = spaceBelow < panelH && spaceAbove > spaceBelow;
    var top = placeTop ? Math.max(8, rect.top - panelH - gap) : (rect.bottom + gap);

    this.panel.style.width = panelW + 'px';
    this.panel.style.left = Math.round(left) + 'px';
    this.panel.style.top = Math.round(top) + 'px';
    this.panel.setAttribute('data-placement', placeTop ? 'top' : 'bottom');
  };

  DatePickerInstance.prototype.open = function () {
    if (this.isOpen || this.input.disabled) return;

    if (activeInstance && activeInstance !== this) {
      activeInstance.close(false);
    }
    if (window.Dropdown && typeof window.Dropdown.closeAll === 'function') {
      window.Dropdown.closeAll();
    }

    var current = parseISO(this.input.value) || todayParts();
    this.viewMode = 'days';
    this.viewYear = current.year;
    this.viewMonth = current.month;
    this.focusedISO = current.iso;

    if (!this.panel.parentNode) {
      document.body.appendChild(this.panel);
    }

    this._renderPanel();
    this.panel.hidden = false;
    this.isOpen = true;
    activeInstance = this;

    this.wrapper.classList.add('is-open');
    this.trigger.setAttribute('aria-expanded', 'true');
    this.reposition();

    var self = this;
    window.requestAnimationFrame(function () {
      if (self.isOpen) {
        self.panel.classList.add('is-open');
      }
    });
  };

  DatePickerInstance.prototype.close = function (restoreFocus) {
    if (!this.isOpen) return;
    this.isOpen = false;
    if (activeInstance === this) {
      activeInstance = null;
    }

    this.wrapper.classList.remove('is-open');
    this.trigger.setAttribute('aria-expanded', 'false');
    this.panel.classList.remove('is-open');
    this.panel.hidden = true;

    if (restoreFocus && !this.input.disabled) {
      this.trigger.focus();
    }
  };

  DatePickerInstance.prototype.toggle = function () {
    if (this.isOpen) this.close(true);
    else this.open();
  };

  DatePickerInstance.prototype.destroy = function () {
    if (this._isDestroyed) return;
    this._isDestroyed = true;
    this.close(false);

    if (this._observer) {
      this._observer.disconnect();
      this._observer = null;
    }

    this.trigger.removeEventListener('click', this._onTriggerClick);
    this.trigger.removeEventListener('keydown', this._onTriggerKeydown);
    this.prevBtn.removeEventListener('click', this._onPrevClick);
    this.nextBtn.removeEventListener('click', this._onNextClick);
    this.titleBtn.removeEventListener('click', this._onTitleClick);
    this.bodyEl.removeEventListener('click', this._onBodyClick);
    this.bodyEl.removeEventListener('keydown', this._onBodyKeydown);
    this.clearBtn.removeEventListener('click', this._onClearClick);
    this.todayBtn.removeEventListener('click', this._onTodayClick);
    this.input.removeEventListener('change', this._onNativeChange);
    this.input.removeEventListener('focus', this._onNativeFocus);

    if (this.panel.parentNode) {
      this.panel.parentNode.removeChild(this.panel);
    }

    this.input.classList.remove('fe-dp-native');
    this.input.removeAttribute('tabindex');
    this.input.removeAttribute('aria-hidden');
    this.input.removeAttribute('data-fe-dp-enhanced');

    if (this.wrapper.parentNode) {
      this.wrapper.parentNode.insertBefore(this.input, this.wrapper);
      this.wrapper.parentNode.removeChild(this.wrapper);
    }

    instances.delete(this.input);
  };

  // ── Public API ──
  function mount(target, options) {
    var inputEl = resolveInputEl(target);
    if (!inputEl || inputEl.tagName !== 'INPUT' || inputEl.type !== 'date') {
      return null;
    }
    if (inputEl.hasAttribute('data-native-date')) {
      return null;
    }
    var existing = instances.get(inputEl);
    if (existing) {
      existing.sync();
      return existing;
    }
    installValHook();
    bindGlobalListeners();
    return new DatePickerInstance(inputEl, options);
  }

  function init(root) {
    var scope = root ? resolveInputEl(root) || document : document;
    var inputs = scope.querySelectorAll('input[type="date"]:not([data-native-date]):not([data-fe-dp-enhanced="1"])');
    for (var i = 0; i < inputs.length; i++) {
      mount(inputs[i]);
    }
  }

  function getInstance(target) {
    var inputEl = resolveInputEl(target);
    return inputEl ? (instances.get(inputEl) || null) : null;
  }

  // Auto-init pada DOM ready
  $(function () {
    init(document);
  });

  return {
    init: init,
    mount: mount,
    sync: function (target) {
      var inst = getInstance(target);
      if (inst) inst.sync();
    },
    setValue: function (target, isoValue, triggerChange) {
      var inst = getInstance(target);
      if (inst) inst.setValue(isoValue, triggerChange !== false);
    },
    getValue: function (target) {
      var inputEl = resolveInputEl(target);
      return inputEl ? inputEl.value : '';
    },
    open: function (target) {
      var inst = getInstance(target);
      if (inst) inst.open();
    },
    close: function (target) {
      var inst = getInstance(target);
      if (inst) inst.close(false);
    },
    closeAll: function () {
      if (activeInstance) activeInstance.close(false);
    },
    destroy: function (target) {
      var inst = getInstance(target);
      if (inst) inst.destroy();
    }
  };
})(window.jQuery, window, document);
