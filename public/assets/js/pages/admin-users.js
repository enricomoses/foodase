/**
 * Script Halaman Admin — Kelola Akun Kasir (FR-USER-01..04, BR-15) — Dark Editorial FooDase.
 */
$(function () {
  'use strict';

  const SVG_CHECK = '<svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
  const SVG_UNMET = '<svg class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="5" y1="12" x2="19" y2="12"></line></svg>';

  let cashiersList = [];

  function setupPasswordComponent(options) {
    const $input = $(options.inputId);
    const $toggle = $(options.toggleBtn);
    const $caps = $(options.capsWarningId);
    const $label = $(options.strengthLabelId);
    const $bars = [
      $(options.barPrefix + '-1'),
      $(options.barPrefix + '-2'),
      $(options.barPrefix + '-3'),
      $(options.barPrefix + '-4'),
    ];
    const $reqs = {
      length: $(options.reqPrefix + '-length'),
      uppercase: $(options.reqPrefix + '-uppercase'),
      number: $(options.reqPrefix + '-number'),
      special: $(options.reqPrefix + '-special'),
    };
    const $submit = $(options.submitBtnId);

    $toggle.on('click', function (e) {
      e.preventDefault();
      const currentType = $input.attr('type');
      const isPassword = currentType === 'password';
      $input.attr('type', isPassword ? 'text' : 'password');
      $toggle.find('.icon-eye').toggleClass('hidden', isPassword);
      $toggle.find('.icon-eye-off').toggleClass('hidden', !isPassword);
      $input.focus();
    });

    function checkCaps(e) {
      if (e && e.originalEvent && typeof e.originalEvent.getModifierState === 'function') {
        const isCapsOn = e.originalEvent.getModifierState('CapsLock');
        $caps.toggleClass('hidden', !isCapsOn);
      }
    }

    $input.on('keydown keyup focus', checkCaps);
    $input.on('blur', function () {
      $caps.addClass('hidden');
    });

    function evaluatePassword() {
      const pw = $input.val() || '';

      const criteria = {
        length: pw.length >= 8,
        uppercase: /[A-Z]/.test(pw),
        number: /[0-9]/.test(pw),
        special: /[^a-zA-Z0-9]/.test(pw),
      };

      Object.keys(criteria).forEach(function (k) {
        const met = criteria[k];
        const $el = $reqs[k];
        const $iconBox = $el.find('.req-icon');

        if (met) {
          $el.removeClass('text-subtle').addClass('text-ink font-medium');
          $iconBox
            .removeClass('border-white/15 bg-white/[0.04] text-subtle')
            .addClass('border-emerald-400/40 bg-emerald-500/15 text-[#6EE7B7]')
            .html(SVG_CHECK);
        } else {
          $el.removeClass('text-ink font-medium').addClass('text-subtle');
          $iconBox
            .removeClass('border-emerald-400/40 bg-emerald-500/15 text-[#6EE7B7]')
            .addClass('border-white/15 bg-white/[0.04] text-subtle')
            .html(SVG_UNMET);
        }
      });

      const count =
        (criteria.length ? 1 : 0) +
        (criteria.uppercase ? 1 : 0) +
        (criteria.number ? 1 : 0) +
        (criteria.special ? 1 : 0);

      $bars.forEach(function ($bar) {
        $bar.css('background-color', '');
      });

      $label.removeClass('text-danger text-subtle text-[#FBBF24] text-[#93C5FD] text-[#6EE7B7]');

      if (pw.length === 0) {
        $label.text('-').addClass('text-subtle');
      } else if (count <= 1) {
        $label.text('Lemah').addClass('text-danger');
        $bars[0].css('background-color', '#EF4444');
      } else if (count === 2) {
        $label.text('Sedang').addClass('text-[#FBBF24]');
        $bars[0].css('background-color', '#F59E0B');
        $bars[1].css('background-color', '#F59E0B');
      } else if (count === 3) {
        $label.text('Kuat').addClass('text-[#93C5FD]');
        $bars[0].css('background-color', '#2563EB');
        $bars[1].css('background-color', '#2563EB');
        $bars[2].css('background-color', '#2563EB');
      } else {
        $label.text('Sangat Kuat').addClass('text-[#6EE7B7]');
        $bars.forEach(function ($b) { $b.css('background-color', '#10B981'); });
      }

      const allMet = count === 4;
      $submit.prop('disabled', !allMet);
      return allMet;
    }

    $input.on('input', evaluatePassword);

    function reset() {
      $input.val('').attr('type', 'password');
      $toggle.find('.icon-eye').removeClass('hidden');
      $toggle.find('.icon-eye-off').addClass('hidden');
      $caps.addClass('hidden');
      evaluatePassword();
    }

    return {
      evaluate: evaluatePassword,
      reset: reset,
    };
  }

  const createPwComp = setupPasswordComponent({
    inputId: '#create-password',
    toggleBtn: '#modal-create-user .btn-toggle-pw',
    capsWarningId: '#create-caps-warning',
    strengthLabelId: '#create-strength-label',
    barPrefix: '#create-bar',
    reqPrefix: '#create-req',
    submitBtnId: '#btn-submit-create',
  });

  const resetPwComp = setupPasswordComponent({
    inputId: '#reset-password-input',
    toggleBtn: '#modal-reset-password .btn-toggle-pw',
    capsWarningId: '#reset-caps-warning',
    strengthLabelId: '#reset-strength-label',
    barPrefix: '#reset-bar',
    reqPrefix: '#reset-req',
    submitBtnId: '#btn-submit-reset',
  });

  function formatLastLogin(dateStr) {
    if (!dateStr) {
      return '<span class="text-subtle">Belum pernah login</span>';
    }
    try {
      const d = new Date(dateStr.replace(/-/g, '/'));
      if (isNaN(d.getTime())) return UI.escape(dateStr);
      return '<span class="font-mono text-xs text-[#BCBCB6]">' + UI.escape(d.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
      })) + '</span>';
    } catch (e) {
      return UI.escape(dateStr);
    }
  }

  function updateStats() {
    const total = cashiersList.length;
    const active = cashiersList.filter(function (u) { return !!u.is_active; }).length;
    const inactive = total - active;

    $('#user-stat-total').text(total + ' akun');
    $('#user-stat-active').text(active + ' aktif');
    $('#user-stat-inactive').text(inactive + ' nonaktif');
  }

  function loadCashiers() {
    $('#users-loading').removeClass('hidden');
    $('#users-error').addClass('hidden');
    $('#users-empty').addClass('hidden');
    $('#users-table-wrapper').addClass('hidden');

    Api.get('api/users/list.php')
      .then(function (res) {
        $('#users-loading').addClass('hidden');
        cashiersList = (res && res.data) ? res.data : [];
        updateStats();
        renderTable();
      })
      .catch(function (err) {
        $('#users-loading').addClass('hidden');
        $('#users-error-message').text(err.message || 'Gagal memuat daftar kasir.');
        $('#users-error').removeClass('hidden');
      });
  }

  function renderTable() {
    updateStats();

    if (!cashiersList.length) {
      $('#users-empty').removeClass('hidden');
      $('#users-table-wrapper').addClass('hidden');
      return;
    }

    const $tbody = $('#users-table-body').empty();

    cashiersList.forEach(function (u) {
      const isActive = !!u.is_active;
      const initial  = (u.name || 'K').trim().charAt(0).toUpperCase();

      const badgeHtml = isActive
        ? '<span class="fe-badge fe-badge--success">Aktif</span>'
        : '<span class="fe-badge fe-badge--danger">Nonaktif</span>';

      const toggleSwitch = `
        <label class="fe-switch" title="${isActive ? 'Nonaktifkan akun' : 'Aktifkan akun'}">
          <input type="checkbox" class="sr-only toggle-status" aria-label="Status akun ${UI.escape(u.name)}" data-id="${u.id}" data-name="${UI.escape(u.name)}" ${isActive ? 'checked' : ''}>
          <span class="fe-switch-track fe-switch-track--emerald"></span>
          <span class="fe-switch-thumb"></span>
        </label>
      `;

      const rowHtml = `
        <tr data-user-id="${u.id}">
          <td>
            <div class="flex items-center gap-3">
              <span class="fe-admin-avatar" aria-hidden="true">${UI.escape(initial)}</span>
              <span class="font-semibold text-ink text-sm">${UI.escape(u.name)}</span>
            </div>
          </td>
          <td class="font-mono text-xs text-[#BCBCB6] whitespace-nowrap">
            @${UI.escape(u.username)}
          </td>
          <td class="text-center whitespace-nowrap">
            <div class="inline-flex items-center justify-center gap-2.5">
              ${toggleSwitch}
              ${badgeHtml}
            </div>
          </td>
          <td class="text-xs whitespace-nowrap">
            ${formatLastLogin(u.last_login_at)}
          </td>
          <td class="text-right whitespace-nowrap">
            <div class="inline-flex items-center justify-end gap-1.5">
              <button type="button" class="btn-edit-user fe-btn-secondary fe-btn-sm" data-id="${u.id}">
                Edit
              </button>
              <button type="button" class="btn-reset-pw fe-btn-secondary fe-btn-sm" data-id="${u.id}">
                Reset Password
              </button>
            </div>
          </td>
        </tr>
      `;

      $tbody.append(rowHtml);
    });

    $('#users-table-wrapper').removeClass('hidden');
  }

  $('#btn-retry-users').on('click', loadCashiers);
  $('#btn-empty-add-user, #btn-add-user').on('click', function () {
    openCreateModal();
  });

  $('#users-table-body').on('change', '.toggle-status', function () {
    const $checkbox = $(this);
    const id = parseInt($checkbox.data('id'), 10);
    const name = $checkbox.data('name');
    const newActive = $checkbox.is(':checked');

    $checkbox.prop('disabled', true);

    Api.post('api/users/update.php', {
      id: id,
      name: name,
      is_active: newActive ? 1 : 0,
    })
      .then(function (res) {
        $checkbox.prop('disabled', false);
        UI.toast('success', res.message || 'Status kasir diperbarui.');
        const item = cashiersList.find(function (x) { return x.id === id; });
        if (item) item.is_active = newActive;
        renderTable();
      })
      .catch(function (err) {
        $checkbox.prop('disabled', false);
        $checkbox.prop('checked', !newActive);
        UI.toast('error', err.message || 'Gagal mengubah status kasir.');
      });
  });

  function openCreateModal() {
    $('#form-create-user')[0].reset();
    $('#create-user-alert').addClass('hidden');
    $('#error-create-name').addClass('hidden').text('');
    $('#error-create-username').addClass('hidden').text('');
    $('#error-create-password').addClass('hidden').text('');
    createPwComp.reset();
    UI.openModal('modal-create-user');
    setTimeout(function () {
      $('#create-name').focus();
    }, 100);
  }

  $('#form-create-user').on('submit', function (e) {
    e.preventDefault();

    $('#create-user-alert').addClass('hidden');
    $('#error-create-name').addClass('hidden').text('');
    $('#error-create-username').addClass('hidden').text('');
    $('#error-create-password').addClass('hidden').text('');

    const name = $.trim($('#create-name').val());
    const username = $.trim($('#create-username').val());
    const password = $('#create-password').val();

    let hasClientError = false;

    if (!name || name.length < 2) {
      $('#error-create-name').text('Nama minimal 2 karakter.').removeClass('hidden');
      hasClientError = true;
    }

    if (!username || username.length < 4) {
      $('#error-create-username').text('Username minimal 4 karakter.').removeClass('hidden');
      hasClientError = true;
    } else if (!/^[a-zA-Z0-9_]+$/.test(username)) {
      $('#error-create-username').text('Username hanya boleh berisi huruf, angka, dan underscore.').removeClass('hidden');
      hasClientError = true;
    }

    const isPwValid = createPwComp.evaluate();
    if (!isPwValid) {
      $('#error-create-password').text('Password harus memenuhi seluruh 4 persyaratan keamanan.').removeClass('hidden');
      hasClientError = true;
    }

    if (hasClientError) return;

    const $btn = $('#btn-submit-create');
    UI.setLoading($btn, true);

    Api.post('api/users/create.php', {
      name: name,
      username: username,
      password: password,
    })
      .then(function (res) {
        UI.setLoading($btn, false);
        UI.closeModal('modal-create-user');
        UI.toast('success', res.message || 'Kasir berhasil ditambahkan.');
        loadCashiers();
      })
      .catch(function (err) {
        UI.setLoading($btn, false);
        if (err.errors) {
          if (err.errors.name) $('#error-create-name').text(err.errors.name).removeClass('hidden');
          if (err.errors.username) $('#error-create-username').text(err.errors.username).removeClass('hidden');
          if (err.errors.password) $('#error-create-password').text(err.errors.password).removeClass('hidden');
        } else {
          $('#create-user-alert-message').text(err.message || 'Gagal menambahkan kasir.');
          $('#create-user-alert').removeClass('hidden');
        }
      });
  });

  $('#users-table-body').on('click', '.btn-edit-user', function () {
    const id = parseInt($(this).data('id'), 10);
    const user = cashiersList.find(function (x) { return x.id === id; });
    if (!user) return;

    $('#edit-id').val(user.id);
    $('#edit-username').val(user.username);
    $('#edit-name').val(user.name);
    $('#edit-is-active').prop('checked', !!user.is_active);

    $('#edit-user-alert').addClass('hidden');
    $('#error-edit-name').addClass('hidden').text('');

    UI.openModal('modal-edit-user');
    setTimeout(function () {
      $('#edit-name').focus();
    }, 100);
  });

  $('#form-edit-user').on('submit', function (e) {
    e.preventDefault();

    $('#edit-user-alert').addClass('hidden');
    $('#error-edit-name').addClass('hidden').text('');

    const id = parseInt($('#edit-id').val(), 10);
    const name = $.trim($('#edit-name').val());
    const isActive = $('#edit-is-active').is(':checked') ? 1 : 0;

    if (!name || name.length < 2) {
      $('#error-edit-name').text('Nama minimal 2 karakter.').removeClass('hidden');
      return;
    }

    const $btn = $('#btn-submit-edit');
    UI.setLoading($btn, true);

    Api.post('api/users/update.php', {
      id: id,
      name: name,
      is_active: isActive,
    })
      .then(function (res) {
        UI.setLoading($btn, false);
        UI.closeModal('modal-edit-user');
        UI.toast('success', res.message || 'Data kasir diperbarui.');
        loadCashiers();
      })
      .catch(function (err) {
        UI.setLoading($btn, false);
        if (err.errors && err.errors.name) {
          $('#error-edit-name').text(err.errors.name).removeClass('hidden');
        } else {
          $('#edit-user-alert-message').text(err.message || 'Gagal memperbarui data kasir.');
          $('#edit-user-alert').removeClass('hidden');
        }
      });
  });

  $('#users-table-body').on('click', '.btn-reset-pw', function () {
    const id = parseInt($(this).data('id'), 10);
    const user = cashiersList.find(function (x) { return x.id === id; });
    if (!user) return;

    $('#reset-id').val(user.id);
    $('#reset-target-info').text(user.name + ' (@' + user.username + ')');

    $('#reset-user-alert').addClass('hidden');
    $('#error-reset-password').addClass('hidden').text('');
    resetPwComp.reset();

    UI.openModal('modal-reset-password');
    setTimeout(function () {
      $('#reset-password-input').focus();
    }, 100);
  });

  $('#form-reset-password').on('submit', function (e) {
    e.preventDefault();

    $('#reset-user-alert').addClass('hidden');
    $('#error-reset-password').addClass('hidden').text('');

    const id = parseInt($('#reset-id').val(), 10);
    const password = $('#reset-password-input').val();

    const isPwValid = resetPwComp.evaluate();
    if (!isPwValid) {
      $('#error-reset-password').text('Password baru harus memenuhi seluruh 4 persyaratan keamanan.').removeClass('hidden');
      return;
    }

    const $btn = $('#btn-submit-reset');
    UI.setLoading($btn, true);

    Api.post('api/users/reset-password.php', {
      id: id,
      password: password,
    })
      .then(function (res) {
        UI.setLoading($btn, false);
        UI.closeModal('modal-reset-password');
        UI.toast('success', res.message || 'Password kasir berhasil direset.');
      })
      .catch(function (err) {
        UI.setLoading($btn, false);
        if (err.errors && err.errors.password) {
          $('#error-reset-password').text(err.errors.password).removeClass('hidden');
        } else {
          $('#reset-user-alert-message').text(err.message || 'Gagal mereset password.');
          $('#reset-user-alert').removeClass('hidden');
        }
      });
  });

  loadCashiers();
});
