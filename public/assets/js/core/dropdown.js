/**
 * FoodEase Custom Dropdown Component (Reusable, Accessible, Zero-Dependency on External Libs)
 *
 * Fitur standar industri:
 * - Progressive enhancement otomatis untuk semua <select> (kecuali [multiple] / [data-native-select])
 * - Portal rendering (position: fixed di <body>) dengan collision detection & auto-flip (anti-clipping di modal/card)
 * - Aksesibilitas penuh WAI-ARIA 1.2 (role="combobox", role="listbox", role="option", aria-activedescendant)
 * - Navigasi keyboard lengkap (ArrowUp/Down, Home/End, Enter, Space, Escape, Tab, Typeahead)
 * - Pencarian built-in (mode auto aktif saat opsi >= 10, atau atur via data-dropdown-search="true|false")
 * - Sinkronisasi dua arah otomatis dengan native <select> ($.valHooks, MutationObserver, form reset, i18n)
 * - API programatik: Dropdown.init(), Dropdown.create(), Dropdown.mount(), Dropdown.sync(), Dropdown.refresh(),
 *   Dropdown.setValue(), Dropdown.open(), Dropdown.close(), Dropdown.closeAll(), Dropdown.destroy()
 */
window.Dropdown = (function ($, window, document) {
  'use strict';

  var instances = new WeakMap();
  var activeInstance = null;
  var uidCounter = 0;
  var globalBound = false;
  var valHookInstalled = false;

  var DEFAULTS = {
    searchable: 'auto', // 'auto' (>= 10 opsi), true, false
    searchThreshold: 10,
    placeholder: '',
    searchPlaceholder: 'Cari...',
    emptyText: 'Tidak ada pilihan yang cocok',
    maxPanelHeight: 280,
    variant: 'auto', // 'auto' | 'default' | 'admin' | 'checkout'
    size: 'auto',    // 'auto' | 'sm' | 'md' | 'lg'
    onChange: null
  };

  var CHEVRON_SVG =
    '<svg class="fe-dd-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
      '<polyline points="6 9 12 15 18 9"></polyline>' +
    '</svg>';

  var CHECK_SVG =
    '<svg class="fe-dd-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
      '<polyline points="20 6 9 17 4 12"></polyline>' +
    '</svg>';

  var SEARCH_SVG =
    '<svg class="fe-dd-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
      '<circle cx="11" cy="11" r="8"></circle>' +
      '<line x1="21" y1="21" x2="16.65" y2="16.65"></line>' +
    '</svg>';

  // Kelas layout yang dipindahkan ke wrapper agar grid/flex halaman tetap utuh
  var LAYOUT_CLASS_RE = /^(w-|min-w-|max-w-|flex-|grow|shrink|basis-|self-|col-span-|row-span-|order-|sm:(w-|min-w-|max-w-|flex-|col-span-)|md:(w-|min-w-|max-w-|flex-|col-span-)|lg:(w-|min-w-|max-w-|flex-|col-span-))/;

  function resolveSelectEl(target) {
    if (!target) return null;
    if (typeof target === 'string') {
      return document.querySelector(target);
    }
    if (target.jquery) {
      return target.get(0) || null;
    }
    if (target.nodeType === 1) {
      return target;
    }
    return null;
  }

  function isTouchDevice() {
    return window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
  }

  function parseBoolOrAuto(val, fallback) {
    if (val === undefined || val === null || val === '') return fallback;
    if (val === true || val === 'true' || val === '1') return true;
    if (val === false || val === 'false' || val === '0') return false;
    if (val === 'auto') return 'auto';
    return fallback;
  }

  function detectVariant(selectEl, requested) {
    if (requested && requested !== 'auto') return requested;
    if (selectEl.closest('#checkout-page') || selectEl.classList.contains('checkout-input')) {
      return 'checkout';
    }
    if (document.body && document.body.classList.contains('fe-admin-body')) {
      return 'admin';
    }
    return 'default';
  }

  function detectSize(selectEl, requested) {
    if (requested && requested !== 'auto') return requested;
    var cls = selectEl.className || '';
    if (/\bh-9\b/.test(cls)) return 'sm';
    if (/\bh-12\b/.test(cls)) return 'lg';
    if (/\bh-11\b/.test(cls)) return 'md-lg';
    return 'md';
  }

  function extractLayoutClasses(selectEl) {
    var classes = (selectEl.className || '').split(/\s+/).filter(Boolean);
    var kept = [];
    for (var i = 0; i < classes.length; i++) {
      if (LAYOUT_CLASS_RE.test(classes[i])) {
        kept.push(classes[i]);
      }
    }
    return kept;
  }

  function detectLeadingIcon(selectEl) {
    var cls = selectEl.className || '';
    return /\bpl-10\b|\bpl-11\b|\bpl-9\b/.test(cls);
  }

  function findLabelFor(selectEl) {
    if (!selectEl.id) return null;
    try {
      return document.querySelector('label[for="' + CSS.escape(selectEl.id) + '"]');
    } catch (e) {
      return document.querySelector('label[for="' + selectEl.id.replace(/"/g, '\\"') + '"]');
    }
  }

  function installValHook() {
    if (valHookInstalled || !$ || !$.valHooks) return;
    valHookInstalled = true;

    var existingSelectHook = $.valHooks.select || {};
    var origSet = existingSelectHook.set;

    $.valHooks.select = Object.assign({}, existingSelectHook, {
      set: function (elem, value) {
        var result;
        if (typeof origSet === 'function') {
          result = origSet.call(this, elem, value);
        } else {
          // Fallback standar jQuery untuk single select
          var values = $.makeArray(value).map(function (v) { return String(v); });
          var options = elem.options;
          var matched = false;
          for (var i = 0; i < options.length; i++) {
            var isMatch = values.indexOf(options[i].value) >= 0;
            options[i].selected = isMatch;
            if (isMatch) matched = true;
          }
          if (!matched) {
            elem.selectedIndex = -1;
          }
          result = values;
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

    // Capture-phase Escape: tutup dropdown lebih dulu tanpa menutup modal induk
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
      // Abaikan scroll yang terjadi di dalam daftar opsi dropdown itu sendiri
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
        var selects = form.querySelectorAll('select');
        for (var i = 0; i < selects.length; i++) {
          var inst = instances.get(selects[i]);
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
      var selectEl = document.getElementById(forId);
      if (!selectEl) return;
      var inst = instances.get(selectEl);
      if (!inst || selectEl.disabled) return;
      e.preventDefault();
      inst.trigger.focus();
    });

    // Sinkronisasi saat bahasa (I18n) berubah
    $(document).on('app:lang-changed', function () {
      var selects = document.querySelectorAll('select[data-fe-dd-enhanced="1"]');
      for (var i = 0; i < selects.length; i++) {
        var inst = instances.get(selects[i]);
        if (inst) inst.refresh();
      }
    });
  }

  /**
   * Kelas internal untuk satu instance Dropdown.
   */
  function DropdownInstance(selectEl, userOptions) {
    this.select = selectEl;
    this.uid = ++uidCounter;
    this.isOpen = false;
    this.highlightedIndex = -1;
    this.visibleOptions = [];
    this.allOptions = [];
    this.typeaheadBuffer = '';
    this.typeaheadTimer = null;
    this._internalUpdate = false;
    this._observer = null;
    this._isDestroyed = false;

    var ds = selectEl.dataset || {};
    this.options = Object.assign({}, DEFAULTS, userOptions || {}, {
      searchable: parseBoolOrAuto(
        (userOptions && userOptions.searchable !== undefined) ? userOptions.searchable : ds.dropdownSearch,
        DEFAULTS.searchable
      ),
      placeholder: (userOptions && userOptions.placeholder !== undefined)
        ? userOptions.placeholder
        : (ds.dropdownPlaceholder || ''),
      searchPlaceholder: (userOptions && userOptions.searchPlaceholder !== undefined)
        ? userOptions.searchPlaceholder
        : (ds.dropdownSearchPlaceholder || DEFAULTS.searchPlaceholder),
      emptyText: (userOptions && userOptions.emptyText !== undefined)
        ? userOptions.emptyText
        : (ds.dropdownEmpty || DEFAULTS.emptyText),
      variant: detectVariant(selectEl, (userOptions && userOptions.variant) || ds.dropdownVariant),
      size: detectSize(selectEl, (userOptions && userOptions.size) || ds.dropdownSize)
    });

    this._buildDOM();
    this._bindEvents();
    this._observeSelect();
    this.refresh();

    selectEl.setAttribute('data-fe-dd-enhanced', '1');
    instances.set(selectEl, this);
  }

  DropdownInstance.prototype._buildDOM = function () {
    var selectEl = this.select;
    var layoutClasses = extractLayoutClasses(selectEl);
    var hasLeadingIcon = detectLeadingIcon(selectEl);

    // Wrapper
    var wrapper = document.createElement('div');
    wrapper.className = 'fe-dd fe-dd--' + this.options.variant + ' fe-dd--' + this.options.size +
      (hasLeadingIcon ? ' fe-dd--has-leading' : '') +
      (layoutClasses.length ? ' ' + layoutClasses.join(' ') : '');
    wrapper.setAttribute('data-fe-dd-id', String(this.uid));

    // Bungkus <select> native di dalam wrapper
    selectEl.parentNode.insertBefore(wrapper, selectEl);
    wrapper.appendChild(selectEl);

    // Sembunyikan <select> secara visual namun tetap ikut FormData & API DOM
    selectEl.classList.add('fe-dd-native');
    selectEl.setAttribute('tabindex', '-1');
    selectEl.setAttribute('aria-hidden', 'true');

    // Trigger Button (WAI-ARIA combobox)
    var trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'fe-dd-trigger';
    trigger.id = 'fe-dd-trigger-' + this.uid;
    trigger.setAttribute('role', 'combobox');
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-controls', 'fe-dd-list-' + this.uid);

    // Hubungkan label jika ada
    var labelEl = findLabelFor(selectEl);
    if (labelEl) {
      if (!labelEl.id) {
        labelEl.id = 'fe-dd-label-' + this.uid;
      }
      trigger.setAttribute('aria-labelledby', labelEl.id + ' ' + trigger.id);
    } else if (selectEl.getAttribute('aria-label')) {
      trigger.setAttribute('aria-label', selectEl.getAttribute('aria-label'));
    }

    var labelSpan = document.createElement('span');
    labelSpan.className = 'fe-dd-value';
    trigger.appendChild(labelSpan);

    var caretSpan = document.createElement('span');
    caretSpan.className = 'fe-dd-caret';
    caretSpan.innerHTML = CHEVRON_SVG;
    trigger.appendChild(caretSpan);

    wrapper.appendChild(trigger);

    // Panel portal (dipasang ke body saat dibuka)
    var panel = document.createElement('div');
    panel.className = 'fe-dd-panel fe-dd-panel--' + this.options.variant;
    panel.id = 'fe-dd-panel-' + this.uid;
    panel.setAttribute('data-dd-context', this.options.variant);
    panel.hidden = true;

    // Area pencarian (opsional, ditampilkan sesuai opsi searchable)
    var searchWrap = document.createElement('div');
    searchWrap.className = 'fe-dd-search-wrap';
    searchWrap.hidden = true;

    var searchIconWrap = document.createElement('span');
    searchIconWrap.className = 'fe-dd-search-prefix';
    searchIconWrap.innerHTML = SEARCH_SVG;

    var searchInput = document.createElement('input');
    searchInput.type = 'search';
    searchInput.className = 'fe-dd-search-input';
    searchInput.placeholder = this.options.searchPlaceholder;
    searchInput.setAttribute('autocomplete', 'off');
    searchInput.setAttribute('spellcheck', 'false');
    searchInput.setAttribute('aria-label', this.options.searchPlaceholder);

    searchWrap.appendChild(searchIconWrap);
    searchWrap.appendChild(searchInput);
    panel.appendChild(searchWrap);

    // Daftar opsi (role="listbox")
    var listEl = document.createElement('div');
    listEl.className = 'fe-dd-list';
    listEl.id = 'fe-dd-list-' + this.uid;
    listEl.setAttribute('role', 'listbox');
    listEl.setAttribute('tabindex', '-1');
    panel.appendChild(listEl);

    // State kosong untuk pencarian
    var emptyEl = document.createElement('div');
    emptyEl.className = 'fe-dd-empty';
    emptyEl.textContent = this.options.emptyText;
    emptyEl.hidden = true;
    panel.appendChild(emptyEl);

    this.wrapper = wrapper;
    this.trigger = trigger;
    this.valueEl = labelSpan;
    this.panel = panel;
    this.searchWrap = searchWrap;
    this.searchInput = searchInput;
    this.listEl = listEl;
    this.emptyEl = emptyEl;
  };

  DropdownInstance.prototype._bindEvents = function () {
    var self = this;

    this._onTriggerClick = function (e) {
      e.preventDefault();
      if (self.select.disabled) return;
      self.toggle();
    };

    this._onTriggerKeydown = function (e) {
      if (self.select.disabled) return;
      var key = e.key;

      if (key === 'ArrowDown' || key === 'ArrowUp') {
        e.preventDefault();
        if (!self.isOpen) {
          self.open();
        } else {
          self._moveHighlight(key === 'ArrowDown' ? 1 : -1);
        }
        return;
      }

      if (key === 'Enter' || key === ' ') {
        e.preventDefault();
        if (!self.isOpen) {
          self.open();
        } else if (self.highlightedIndex >= 0) {
          self._selectByVisibleIndex(self.highlightedIndex);
        }
        return;
      }

      if (key === 'Home' && self.isOpen) {
        e.preventDefault();
        self._highlightFirst();
        return;
      }

      if (key === 'End' && self.isOpen) {
        e.preventDefault();
        self._highlightLast();
        return;
      }

      if (key === 'Tab' && self.isOpen) {
        self.close(false);
        return;
      }

      // Typeahead ketika dropdown tidak menampilkan search input
      if (key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
        self._handleTypeahead(key);
      }
    };

    this._onSearchInput = function () {
      self._filterOptions(self.searchInput.value);
    };

    this._onSearchKeydown = function (e) {
      var key = e.key;
      if (key === 'ArrowDown') {
        e.preventDefault();
        self._moveHighlight(1);
      } else if (key === 'ArrowUp') {
        e.preventDefault();
        self._moveHighlight(-1);
      } else if (key === 'Enter') {
        e.preventDefault();
        if (self.highlightedIndex >= 0) {
          self._selectByVisibleIndex(self.highlightedIndex);
        }
      } else if (key === 'Tab') {
        self.close(false);
      }
    };

    this._onListClick = function (e) {
      var optEl = e.target.closest('.fe-dd-option');
      if (!optEl || optEl.getAttribute('aria-disabled') === 'true') return;
      var val = optEl.getAttribute('data-value');
      self.setValue(val, true);
      self.close(true);
    };

    this._onListMouseOver = function (e) {
      var optEl = e.target.closest('.fe-dd-option');
      if (!optEl || optEl.getAttribute('aria-disabled') === 'true') return;
      var idx = self.visibleOptions.indexOf(optEl);
      if (idx !== -1 && idx !== self.highlightedIndex) {
        self._setHighlight(idx, false);
      }
    };

    this._onNativeChange = function () {
      if (!self._internalUpdate) {
        self.sync();
      }
    };

    this._onNativeFocus = function () {
      if (!self.select.disabled) {
        self.trigger.focus();
      }
    };

    this.trigger.addEventListener('click', this._onTriggerClick);
    this.trigger.addEventListener('keydown', this._onTriggerKeydown);
    this.searchInput.addEventListener('input', this._onSearchInput);
    this.searchInput.addEventListener('keydown', this._onSearchKeydown);
    this.listEl.addEventListener('click', this._onListClick);
    this.listEl.addEventListener('mouseover', this._onListMouseOver);
    this.select.addEventListener('change', this._onNativeChange);
    this.select.addEventListener('focus', this._onNativeFocus);
  };

  DropdownInstance.prototype._observeSelect = function () {
    var self = this;
    if (typeof window.MutationObserver !== 'function') return;

    this._observer = new window.MutationObserver(function (mutations) {
      var needsRefresh = false;
      var needsSync = false;

      for (var i = 0; i < mutations.length; i++) {
        var m = mutations[i];
        if (m.type === 'childList' || m.type === 'characterData') {
          needsRefresh = true;
          break;
        }
        if (m.type === 'attributes') {
          if (m.attributeName === 'disabled' || m.attributeName === 'class') {
            needsSync = true;
          }
        }
      }

      if (needsRefresh) {
        self.refresh();
      } else if (needsSync) {
        self.sync();
      }
    });

    this._observer.observe(this.select, {
      childList: true,
      subtree: true,
      characterData: true,
      attributes: true,
      attributeFilter: ['disabled', 'class']
    });
  };

  DropdownInstance.prototype._isSearchEnabled = function () {
    if (this.options.searchable === true) return true;
    if (this.options.searchable === false) return false;
    return this.allOptions.length >= this.options.searchThreshold;
  };

  /**
   * Bangun ulang daftar opsi dari <select> native (mendukung <optgroup> & <option disabled>).
   */
  DropdownInstance.prototype.refresh = function () {
    var self = this;
    var selectEl = this.select;
    var frag = document.createDocumentFragment();
    var optionCount = 0;

    this.allOptions = [];
    this.listEl.textContent = '';

    function appendOptionEl(optNode, container) {
      var idx = optionCount++;
      var isDisabled = !!optNode.disabled;
      var isPlaceholderOpt = isDisabled && optNode.value === '';

      // Lewati placeholder kosong yang disabled dari daftar pilihan klik agar daftar lebih bersih
      if (isPlaceholderOpt) {
        return;
      }

      var item = document.createElement('div');
      item.className = 'fe-dd-option';
      item.id = 'fe-dd-opt-' + self.uid + '-' + idx;
      item.setAttribute('role', 'option');
      item.setAttribute('data-value', optNode.value);
      item.setAttribute('data-label', (optNode.textContent || '').trim().toLowerCase());
      item.setAttribute('aria-selected', 'false');
      if (isDisabled) {
        item.setAttribute('aria-disabled', 'true');
        item.classList.add('is-disabled');
      }

      var textWrap = document.createElement('span');
      textWrap.className = 'fe-dd-option-text';
      textWrap.textContent = (optNode.textContent || '').trim();
      item.appendChild(textWrap);

      if (optNode.dataset && optNode.dataset.hint) {
        var hintSpan = document.createElement('span');
        hintSpan.className = 'fe-dd-option-hint';
        hintSpan.textContent = optNode.dataset.hint;
        item.appendChild(hintSpan);
      }

      var checkWrap = document.createElement('span');
      checkWrap.className = 'fe-dd-option-check';
      checkWrap.innerHTML = CHECK_SVG;
      item.appendChild(checkWrap);

      container.appendChild(item);
      self.allOptions.push(item);
    }

    var children = selectEl.children;
    for (var i = 0; i < children.length; i++) {
      var child = children[i];
      if (child.tagName === 'OPTGROUP') {
        var groupEl = document.createElement('div');
        groupEl.className = 'fe-dd-group';
        groupEl.setAttribute('role', 'group');

        var groupLabel = document.createElement('div');
        groupLabel.className = 'fe-dd-group-label';
        groupLabel.textContent = child.label || '';
        groupEl.appendChild(groupLabel);

        var groupOpts = child.children;
        for (var j = 0; j < groupOpts.length; j++) {
          if (groupOpts[j].tagName === 'OPTION') {
            appendOptionEl(groupOpts[j], groupEl);
          }
        }
        frag.appendChild(groupEl);
      } else if (child.tagName === 'OPTION') {
        appendOptionEl(child, frag);
      }
    }

    this.listEl.appendChild(frag);
    this.visibleOptions = this.allOptions.slice();
    this.searchWrap.hidden = !this._isSearchEnabled();
    this.emptyEl.hidden = this.allOptions.length > 0;

    this.sync();
  };

  /**
   * Sinkronkan tampilan trigger, status selected, disabled, dan error dari <select> native.
   */
  DropdownInstance.prototype.sync = function () {
    var selectEl = this.select;
    var selectedOpt = selectEl.options[selectEl.selectedIndex] || null;
    var currentVal = selectedOpt ? selectedOpt.value : '';
    var isPlaceholder = !selectedOpt || (selectedOpt.disabled && selectedOpt.value === '');

    var displayLabel = '';
    if (selectedOpt) {
      displayLabel = (selectedOpt.textContent || '').trim();
    } else if (this.options.placeholder) {
      displayLabel = this.options.placeholder;
      isPlaceholder = true;
    }

    this.valueEl.textContent = displayLabel;
    this.valueEl.classList.toggle('is-placeholder', isPlaceholder);

    // Sinkronkan status disabled & error validasi
    var isDisabled = !!selectEl.disabled;
    this.trigger.disabled = isDisabled;
    this.wrapper.classList.toggle('is-disabled', isDisabled);

    var isInvalid = selectEl.classList.contains('border-danger') ||
      selectEl.classList.contains('is-invalid');
    this.wrapper.classList.toggle('is-invalid', isInvalid);
    this.trigger.setAttribute('aria-invalid', isInvalid ? 'true' : 'false');

    // Tandai opsi yang terpilih
    for (var i = 0; i < this.allOptions.length; i++) {
      var optEl = this.allOptions[i];
      var match = !isPlaceholder && optEl.getAttribute('data-value') === currentVal;
      optEl.classList.toggle('is-selected', match);
      optEl.setAttribute('aria-selected', match ? 'true' : 'false');
    }
  };

  DropdownInstance.prototype.setValue = function (value, triggerChange) {
    var strVal = value === null || value === undefined ? '' : String(value);
    var prevVal = this.select.value;

    this._internalUpdate = true;
    this.select.value = strVal;
    this._internalUpdate = false;

    this.sync();

    if (triggerChange && prevVal !== this.select.value) {
      // Picu event change native + jQuery agar semua handler halaman berjalan identik
      $(this.select).trigger('change');
      if (typeof this.options.onChange === 'function') {
        this.options.onChange(this.select.value, this.select);
      }
    }
  };

  DropdownInstance.prototype._filterOptions = function (rawQuery) {
    var query = (rawQuery || '').trim().toLowerCase();
    var visible = [];

    for (var i = 0; i < this.allOptions.length; i++) {
      var optEl = this.allOptions[i];
      var label = optEl.getAttribute('data-label') || '';
      var match = !query || label.indexOf(query) !== -1;
      optEl.hidden = !match;
      if (match) {
        visible.push(optEl);
      }
    }

    // Sembunyikan <optgroup> kosong
    var groups = this.listEl.querySelectorAll('.fe-dd-group');
    for (var g = 0; g < groups.length; g++) {
      var hasVisible = !!groups[g].querySelector('.fe-dd-option:not([hidden])');
      groups[g].hidden = !hasVisible;
    }

    this.visibleOptions = visible;
    this.emptyEl.hidden = visible.length > 0;

    if (visible.length > 0) {
      var selectedIdx = -1;
      for (var v = 0; v < visible.length; v++) {
        if (visible[v].classList.contains('is-selected') && visible[v].getAttribute('aria-disabled') !== 'true') {
          selectedIdx = v;
          break;
        }
      }
      this._setHighlight(selectedIdx >= 0 ? selectedIdx : this._findNextEnabledIndex(-1, 1), true);
    } else {
      this._clearHighlight();
    }

    if (this.isOpen) {
      this.reposition();
    }
  };

  DropdownInstance.prototype._handleTypeahead = function (char) {
    var self = this;
    this.typeaheadBuffer += char.toLowerCase();
    if (this.typeaheadTimer) window.clearTimeout(this.typeaheadTimer);
    this.typeaheadTimer = window.setTimeout(function () {
      self.typeaheadBuffer = '';
    }, 500);

    var list = this.isOpen ? this.visibleOptions : this.allOptions;
    for (var i = 0; i < list.length; i++) {
      var optEl = list[i];
      if (optEl.getAttribute('aria-disabled') === 'true') continue;
      var label = optEl.getAttribute('data-label') || '';
      if (label.indexOf(this.typeaheadBuffer) === 0) {
        if (this.isOpen) {
          this._setHighlight(i, true);
        } else {
          this.setValue(optEl.getAttribute('data-value'), true);
        }
        break;
      }
    }
  };

  DropdownInstance.prototype._findNextEnabledIndex = function (startIdx, step) {
    var len = this.visibleOptions.length;
    if (!len) return -1;
    var idx = startIdx;
    for (var count = 0; count < len; count++) {
      idx = (idx + step + len) % len;
      if (this.visibleOptions[idx].getAttribute('aria-disabled') !== 'true') {
        return idx;
      }
    }
    return -1;
  };

  DropdownInstance.prototype._moveHighlight = function (step) {
    var next = this._findNextEnabledIndex(this.highlightedIndex, step);
    if (next !== -1) {
      this._setHighlight(next, true);
    }
  };

  DropdownInstance.prototype._highlightFirst = function () {
    var first = this._findNextEnabledIndex(-1, 1);
    if (first !== -1) this._setHighlight(first, true);
  };

  DropdownInstance.prototype._highlightLast = function () {
    var last = this._findNextEnabledIndex(0, -1);
    if (last !== -1) this._setHighlight(last, true);
  };

  DropdownInstance.prototype._clearHighlight = function () {
    if (this.highlightedIndex >= 0 && this.visibleOptions[this.highlightedIndex]) {
      this.visibleOptions[this.highlightedIndex].classList.remove('is-highlighted');
    }
    this.highlightedIndex = -1;
    this.trigger.removeAttribute('aria-activedescendant');
  };

  DropdownInstance.prototype._setHighlight = function (index, scrollIntoView) {
    if (this.highlightedIndex >= 0 && this.visibleOptions[this.highlightedIndex]) {
      this.visibleOptions[this.highlightedIndex].classList.remove('is-highlighted');
    }
    this.highlightedIndex = index;
    var target = this.visibleOptions[index];
    if (!target) {
      this.trigger.removeAttribute('aria-activedescendant');
      return;
    }
    target.classList.add('is-highlighted');
    this.trigger.setAttribute('aria-activedescendant', target.id);

    if (scrollIntoView && typeof target.scrollIntoView === 'function') {
      target.scrollIntoView({ block: 'nearest' });
    }
  };

  DropdownInstance.prototype._selectByVisibleIndex = function (index) {
    var optEl = this.visibleOptions[index];
    if (!optEl || optEl.getAttribute('aria-disabled') === 'true') return;
    this.setValue(optEl.getAttribute('data-value'), true);
    this.close(true);
  };

  DropdownInstance.prototype.reposition = function () {
    if (!this.isOpen) return;

    var rect = this.trigger.getBoundingClientRect();
    var vw = window.innerWidth;
    var vh = window.innerHeight;

    // Jika trigger tersembunyi atau keluar viewport, tutup panel
    if (rect.width === 0 || rect.height === 0 || rect.bottom < 0 || rect.top > vh) {
      this.close(false);
      return;
    }

    var gap = 6;
    var margin = 10;
    var panelWidth = Math.min(Math.max(rect.width, 180), vw - margin * 2);
    var left = Math.max(margin, Math.min(rect.left, vw - panelWidth - margin));

    this.panel.style.width = Math.round(panelWidth) + 'px';
    this.panel.style.left = Math.round(left) + 'px';

    var spaceBelow = vh - rect.bottom - gap - margin;
    var spaceAbove = rect.top - gap - margin;
    var searchExtra = this.searchWrap.hidden ? 0 : 48;
    var maxListH = this.options.maxPanelHeight;
    var desiredTotalH = Math.min(this.panel.scrollHeight || (maxListH + searchExtra), maxListH + searchExtra);

    var openUpward = spaceBelow < Math.min(desiredTotalH, 190) && spaceAbove > spaceBelow;
    var availableSpace = Math.max(120, openUpward ? spaceAbove : spaceBelow);
    var listMaxH = Math.max(96, Math.min(maxListH, availableSpace - searchExtra - 12));

    this.listEl.style.maxHeight = Math.round(listMaxH) + 'px';

    if (openUpward) {
      this.panel.setAttribute('data-placement', 'top');
      this.panel.style.top = 'auto';
      this.panel.style.bottom = Math.round(vh - rect.top + gap) + 'px';
    } else {
      this.panel.setAttribute('data-placement', 'bottom');
      this.panel.style.bottom = 'auto';
      this.panel.style.top = Math.round(rect.bottom + gap) + 'px';
    }
  };

  DropdownInstance.prototype.open = function () {
    if (this.isOpen || this.select.disabled || this._isDestroyed) return;

    if (activeInstance && activeInstance !== this) {
      activeInstance.close(false);
    }

    // Pasang panel ke <body> agar bebas dari overflow:hidden modal/card
    if (!this.panel.parentNode) {
      document.body.appendChild(this.panel);
    }

    // Reset filter pencarian setiap kali dibuka
    if (this.searchInput.value !== '') {
      this.searchInput.value = '';
      this._filterOptions('');
    }

    this.isOpen = true;
    activeInstance = this;
    this.wrapper.classList.add('is-open');
    this.trigger.setAttribute('aria-expanded', 'true');
    this.panel.hidden = false;

    // Hitung posisi sebelum memunculkan transisi
    this.reposition();
    this.panel.classList.add('is-open');

    // Sorot opsi yang sedang aktif atau opsi pertama
    var selectedIdx = -1;
    for (var i = 0; i < this.visibleOptions.length; i++) {
      if (
        this.visibleOptions[i].classList.contains('is-selected') &&
        this.visibleOptions[i].getAttribute('aria-disabled') !== 'true'
      ) {
        selectedIdx = i;
        break;
      }
    }
    this._setHighlight(selectedIdx >= 0 ? selectedIdx : this._findNextEnabledIndex(-1, 1), true);

    // Fokuskan kolom pencarian di desktop agar pengguna bisa langsung mengetik
    if (!this.searchWrap.hidden && !isTouchDevice()) {
      var inputRef = this.searchInput;
      window.requestAnimationFrame(function () {
        inputRef.focus({ preventScroll: true });
      });
    }
  };

  DropdownInstance.prototype.close = function (restoreFocus) {
    if (!this.isOpen) return;

    this.isOpen = false;
    if (activeInstance === this) {
      activeInstance = null;
    }
    this.wrapper.classList.remove('is-open');
    this.trigger.setAttribute('aria-expanded', 'false');
    this.panel.classList.remove('is-open');
    this.panel.hidden = true;
    this._clearHighlight();

    if (restoreFocus && !this.select.disabled) {
      this.trigger.focus({ preventScroll: true });
    }
  };

  DropdownInstance.prototype.toggle = function () {
    if (this.isOpen) {
      this.close(true);
    } else {
      this.open();
    }
  };

  DropdownInstance.prototype.destroy = function () {
    if (this._isDestroyed) return;
    this.close(false);
    this._isDestroyed = true;

    if (this._observer) {
      this._observer.disconnect();
      this._observer = null;
    }

    this.trigger.removeEventListener('click', this._onTriggerClick);
    this.trigger.removeEventListener('keydown', this._onTriggerKeydown);
    this.searchInput.removeEventListener('input', this._onSearchInput);
    this.searchInput.removeEventListener('keydown', this._onSearchKeydown);
    this.listEl.removeEventListener('click', this._onListClick);
    this.listEl.removeEventListener('mouseover', this._onListMouseOver);
    this.select.removeEventListener('change', this._onNativeChange);
    this.select.removeEventListener('focus', this._onNativeFocus);

    if (this.panel.parentNode) {
      this.panel.parentNode.removeChild(this.panel);
    }

    this.select.classList.remove('fe-dd-native');
    this.select.removeAttribute('tabindex');
    this.select.removeAttribute('aria-hidden');
    this.select.removeAttribute('data-fe-dd-enhanced');

    if (this.wrapper.parentNode) {
      this.wrapper.parentNode.insertBefore(this.select, this.wrapper);
      this.wrapper.parentNode.removeChild(this.wrapper);
    }

    instances.delete(this.select);
  };

  // ── Public API ──

  var api = {
    /**
     * Inisialisasi semua <select> di dalam root (default: document).
     * Mengabaikan <select multiple> dan <select data-native-select>.
     */
    init: function (root) {
      installValHook();
      bindGlobalListeners();

      var scope = resolveSelectEl(root) || document;
      var selects = scope.querySelectorAll('select:not([multiple]):not([data-native-select])');
      for (var i = 0; i < selects.length; i++) {
        if (!instances.has(selects[i])) {
          new DropdownInstance(selects[i]);
        }
      }
    },

    /**
     * Upgrade satu elemen <select> dengan opsi kustom.
     */
    create: function (target, options) {
      installValHook();
      bindGlobalListeners();

      var el = resolveSelectEl(target);
      if (!el || el.tagName !== 'SELECT' || el.multiple) return null;
      if (instances.has(el)) {
        var existing = instances.get(el);
        existing.refresh();
        return existing;
      }
      return new DropdownInstance(el, options);
    },

    /**
     * Buat dropdown baru secara programatik di dalam container (tanpa perlu menulis <select> di HTML).
     * @param {HTMLElement|string|jQuery} container
     * @param {object} config { id, name, value, placeholder, options: [{value,label,disabled,hint,group}], searchable, size, variant, disabled, className, onChange }
     */
    mount: function (container, config) {
      var host = resolveSelectEl(container);
      if (!host) return null;

      var cfg = config || {};
      var select = document.createElement('select');
      if (cfg.id) select.id = cfg.id;
      if (cfg.name) select.name = cfg.name;
      if (cfg.disabled) select.disabled = true;
      if (cfg.className) select.className = cfg.className;

      if (cfg.placeholder) {
        var ph = document.createElement('option');
        ph.value = '';
        ph.disabled = true;
        ph.selected = cfg.value === undefined || cfg.value === '';
        ph.textContent = cfg.placeholder;
        select.appendChild(ph);
      }

      var items = Array.isArray(cfg.options) ? cfg.options : [];
      var groupMap = {};

      for (var i = 0; i < items.length; i++) {
        var item = items[i];
        var opt = document.createElement('option');
        opt.value = item.value !== undefined ? String(item.value) : '';
        opt.textContent = item.label !== undefined ? String(item.label) : opt.value;
        if (item.disabled) opt.disabled = true;
        if (item.hint) opt.dataset.hint = String(item.hint);
        if (cfg.value !== undefined && String(cfg.value) === opt.value) {
          opt.selected = true;
        }

        if (item.group) {
          if (!groupMap[item.group]) {
            var og = document.createElement('optgroup');
            og.label = String(item.group);
            groupMap[item.group] = og;
            select.appendChild(og);
          }
          groupMap[item.group].appendChild(opt);
        } else {
          select.appendChild(opt);
        }
      }

      host.textContent = '';
      host.appendChild(select);
      return api.create(select, cfg);
    },

    getInstance: function (target) {
      var el = resolveSelectEl(target);
      return el ? (instances.get(el) || null) : null;
    },

    sync: function (target) {
      var inst = api.getInstance(target);
      if (inst) inst.sync();
    },

    refresh: function (target) {
      var inst = api.getInstance(target);
      if (inst) inst.refresh();
    },

    setValue: function (target, value, triggerChange) {
      var inst = api.getInstance(target);
      if (inst) {
        inst.setValue(value, triggerChange !== false);
      }
    },

    open: function (target) {
      var inst = api.getInstance(target);
      if (inst) inst.open();
    },

    close: function (target) {
      var inst = api.getInstance(target);
      if (inst) inst.close(false);
    },

    closeAll: function () {
      if (activeInstance) activeInstance.close(false);
    },

    destroy: function (target) {
      var inst = api.getInstance(target);
      if (inst) inst.destroy();
    }
  };

  // Auto-init semua <select> saat DOM siap
  $(function () {
    api.init(document);
  });

  return api;
})(window.jQuery, window, document);
