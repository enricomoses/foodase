/**
 * Script Halaman Dashboard Admin (FR-RPT-06) — Dark Editorial FooDase.
 * Memakai endpoint reports/summary.php, reports/best-sellers.php, reports/daily.php.
 * Chart pendapatan 7 hari menggunakan Canvas API native (tanpa library tambahan).
 */
$(function () {
  'use strict';

  const $root = $('#admin-dashboard-root');
  const cfg = {
    apiSummary:     $root.data('api-summary') || window.Api.resolveUrl('api/reports/summary.php'),
    apiBestSellers: $root.data('api-best-sellers') || window.Api.resolveUrl('api/reports/best-sellers.php'),
    apiDaily:       $root.data('api-daily') || window.Api.resolveUrl('api/reports/daily.php')
  };

  let chartBarRects = [];
  let hoveredIdx = -1;
  let chartObserver = null;

  /* ── Helpers ─────────────────────────────────────────────────────────── */

  function formatDate(d) {
    const year  = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const day   = String(d.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
  }

  function fmtRupiah(amount) {
    if (window.Fmt && typeof window.Fmt.rupiah === 'function') {
      return window.Fmt.rupiah(amount);
    }
    return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
  }

  function fmtRupiahShort(amount) {
    const n = Number(amount || 0);
    if (n >= 1000000) return 'Rp ' + (n / 1000000).toFixed(1).replace('.', ',') + ' Jt';
    if (n >= 1000)    return 'Rp ' + Math.round(n / 1000) + ' Rb';
    return 'Rp ' + n;
  }

  function formatLongDate(d) {
    const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const months = [
      'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
      'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    return `${days[d.getDay()]}, ${d.getDate()} ${months[d.getMonth()]} ${d.getFullYear()}`;
  }

  function formatShortDate(dateStr) {
    if (!dateStr) return '';
    const parts = dateStr.split('-');
    if (parts.length < 3) return dateStr;
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
    const mIdx = parseInt(parts[1], 10) - 1;
    return `${parseInt(parts[2], 10)} ${months[mIdx] || parts[1]}`;
  }

  /* ── Chart Revenue (Canvas Native — Dark Editorial Palette) ──────────── */

  function drawRevenueChart(canvas, labels, values, activeIndex) {
    if (!canvas || !canvas.parentElement) return;
    const dpr    = window.devicePixelRatio || 1;
    const rect   = canvas.parentElement.getBoundingClientRect();
    const W      = Math.max(260, Math.floor(rect.width || canvas.parentElement.offsetWidth || 600));
    const H      = Math.max(180, Math.floor(rect.height || canvas.parentElement.offsetHeight || 230));

    canvas.width  = W * dpr;
    canvas.height = H * dpr;
    canvas.style.width  = W + 'px';
    canvas.style.height = H + 'px';

    const ctx = canvas.getContext('2d');
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    const isCompact = W < 440;
    const padTop    = 26;
    const padBot    = 34;
    const padLeft   = isCompact ? 50 : 66;
    const padRight  = 14;
    const chartW    = W - padLeft - padRight;
    const chartH    = H - padTop - padBot;

    const isLight      = document.documentElement.getAttribute('data-admin-theme') === 'light';
    const colGrid      = isLight ? 'rgba(19, 19, 17, 0.08)' : 'rgba(255, 255, 255, 0.07)';
    const colAxis      = isLight ? 'rgba(19, 19, 17, 0.16)' : 'rgba(255, 255, 255, 0.14)';
    const colLabel     = isLight ? '#6E6E68' : '#8A8A84';
    const colLabelHot  = isLight ? '#131311' : '#FBFBFA';
    const colBar       = '#2563EB';
    const colBarHover  = isLight ? '#1D4ED8' : '#3B82F6';
    const colToday     = isLight ? '#059669' : '#10B981';
    const colTodayHov  = isLight ? '#047857' : '#34D399';
    const colTodayText = isLight ? '#047857' : '#6EE7B7';
    const colZeroTrack = isLight ? 'rgba(19, 19, 17, 0.06)' : 'rgba(255, 255, 255, 0.04)';
    const colHoverBg   = isLight ? 'rgba(19, 19, 17, 0.035)' : 'rgba(255, 255, 255, 0.03)';
    const colValue     = isLight ? '#4C4C47' : '#BCBCB6';
    const colValueHot  = isLight ? '#131311' : '#FFFFFF';

    const maxVal  = Math.max(...values, 1);
    const n       = labels.length || 7;
    const slotW   = chartW / n;
    const barW    = Math.max(14, Math.min(48, slotW * 0.56));

    ctx.clearRect(0, 0, W, H);
    chartBarRects = [];

    // Grid horizontal (4 level)
    ctx.lineWidth = 1;
    for (let i = 0; i <= 4; i++) {
      const y = Math.round(padTop + chartH - (chartH * i / 4)) + 0.5;
      ctx.strokeStyle = i === 0 ? colAxis : colGrid;
      ctx.beginPath();
      ctx.moveTo(padLeft, y);
      ctx.lineTo(padLeft + chartW, y);
      ctx.stroke();

      if (i > 0) {
        ctx.fillStyle = colLabel;
        ctx.font = '500 10px "JetBrains Mono", ui-monospace, monospace';
        ctx.textAlign = 'right';
        ctx.fillText(fmtRupiahShort(maxVal * i / 4), padLeft - 8, y + 3);
      }
    }

    // Batang bar + label X
    values.forEach(function (val, idx) {
      const centerX = padLeft + slotW * idx + slotW / 2;
      const x       = centerX - barW / 2;
      const barH    = val > 0 ? Math.max(4, chartH * (val / maxVal)) : 0;
      const y       = padTop + chartH - barH;
      const isLast  = idx === values.length - 1;
      const isHover = idx === activeIndex;

      chartBarRects.push({
        idx: idx,
        x: padLeft + slotW * idx,
        w: slotW,
        barCenterX: centerX,
        topY: val > 0 ? y : padTop + chartH - 8,
        label: labels[idx],
        value: val
      });

      // Subtle track background on hover
      if (isHover) {
        ctx.fillStyle = colHoverBg;
        ctx.beginPath();
        ctx.roundRect(x - 6, padTop, barW + 12, chartH, 6);
        ctx.fill();
      }

      if (val > 0) {
        ctx.fillStyle = isLast
          ? (isHover ? colTodayHov : colToday)
          : (isHover ? colBarHover : colBar);
        ctx.beginPath();
        ctx.roundRect(x, y, barW, barH, [6, 6, 0, 0]);
        ctx.fill();

        if (!isCompact || isHover || isLast) {
          ctx.fillStyle = isLast ? colTodayText : (isHover ? colValueHot : colValue);
          ctx.font = '600 10px "JetBrains Mono", ui-monospace, monospace';
          ctx.textAlign = 'center';
          ctx.fillText(fmtRupiahShort(val), centerX, y - 7);
        }
      } else {
        ctx.fillStyle = colZeroTrack;
        ctx.beginPath();
        ctx.roundRect(x, padTop + chartH - 3, barW, 3, [2, 2, 0, 0]);
        ctx.fill();
      }

      // Label X
      ctx.fillStyle = isLast ? colTodayText : (isHover ? colLabelHot : colLabel);
      ctx.font = (isLast || isHover ? '600 ' : '500 ') + '10.5px "JetBrains Mono", ui-monospace, monospace';
      ctx.textAlign = 'center';
      ctx.fillText(isLast ? 'Hari ini' : formatShortDate(labels[idx]), centerX, padTop + chartH + 20);
    });
  }

  if (!CanvasRenderingContext2D.prototype.roundRect) {
    CanvasRenderingContext2D.prototype.roundRect = function (x, y, w, h, r) {
      if (typeof r === 'number') r = [r, r, r, r];
      this.beginPath();
      this.moveTo(x + r[0], y);
      this.lineTo(x + w - r[1], y);
      this.quadraticCurveTo(x + w, y, x + w, y + r[1]);
      this.lineTo(x + w, y + h - r[2]);
      this.quadraticCurveTo(x + w, y + h, x + w - r[2], y + h);
      this.lineTo(x + r[3], y + h);
      this.quadraticCurveTo(x, y + h, x, y + h - r[3]);
      this.lineTo(x, y + r[0]);
      this.quadraticCurveTo(x, y, x + r[0], y);
      this.closePath();
    };
  }

  function bindChartInteraction(canvas) {
    const $canvas = $(canvas);
    const $tooltip = $('#dash-chart-tooltip');

    $canvas.off('.dashHover').on('mousemove.dashHover', function (e) {
      const rect = canvas.getBoundingClientRect();
      const mx = e.clientX - rect.left;
      let found = -1;
      for (let i = 0; i < chartBarRects.length; i++) {
        if (mx >= chartBarRects[i].x && mx <= chartBarRects[i].x + chartBarRects[i].w) {
          found = i;
          break;
        }
      }

      if (found !== hoveredIdx) {
        hoveredIdx = found;
        drawRevenueChart(canvas, window._dashChartLabels || [], window._dashChartValues || [], hoveredIdx);
      }

      if (found >= 0) {
        const item = chartBarRects[found];
        const dateLabel = formatShortDate(item.label);
        $tooltip
          .html(
            '<div class="font-mono text-[10.5px] text-[#93938D]">' + UI.escape(dateLabel) + '</div>' +
            '<div class="font-mono text-xs font-bold text-white mt-0.5">' + UI.escape(fmtRupiah(item.value)) + '</div>'
          )
          .css({
            left: Math.max(64, Math.min(rect.width - 64, item.barCenterX)) + 'px',
            top: Math.max(46, item.topY - 10) + 'px'
          })
          .removeClass('hidden');
      } else {
        $tooltip.addClass('hidden');
      }
    }).on('mouseleave.dashHover', function () {
      if (hoveredIdx !== -1) {
        hoveredIdx = -1;
        drawRevenueChart(canvas, window._dashChartLabels || [], window._dashChartValues || [], -1);
      }
      $tooltip.addClass('hidden');
    });
  }

  /* ── Muat data dashboard ─────────────────────────────────────────────── */

  function loadDashboardData() {
    const now   = new Date();
    const today = formatDate(now);

    const d6ago = new Date(now);
    d6ago.setDate(d6ago.getDate() - 6);
    const fromDate = formatDate(d6ago);

    $('#dash-date-text').text(formatLongDate(now));
    $('#dash-error').addClass('hidden');
    setLoadingState(true);

    const paramsToday = { from: today, to: today };
    const params7days = { from: fromDate, to: today };

    const pSummary = Api.get(cfg.apiSummary, paramsToday)
      .then(function (res) {
        const summary     = (res.data && res.data.summary) || {};
        const orderCounts = (res.data && res.data.order_counts) || {};

        const rev    = summary.total_revenue || 0;
        const count  = summary.transaction_count || 0;
        const unpaid = orderCounts.unpaid_orders || 0;
        const proc   = orderCounts.processing_orders || 0;

        $('#dash-today-revenue').text(fmtRupiah(rev));
        $('#dash-today-count').text(Number(count).toLocaleString('id-ID') + ' transaksi');
        $('#dash-today-unpaid').text(Number(unpaid).toLocaleString('id-ID') + ' pesanan');
        $('#dash-today-processing').text(Number(proc).toLocaleString('id-ID') + ' pesanan');
      });

    const pBest = Api.get(cfg.apiBestSellers, Object.assign({}, paramsToday, { limit: 5 }))
      .then(function (res) {
        renderTop5((res.data && res.data.items) || []);
      });

    const pDaily = Api.get(cfg.apiDaily, params7days)
      .then(function (res) {
        const rows = (res.data && res.data.daily) || [];
        renderChart(rows, fromDate, today);
      });

    Promise.all([pSummary, pBest, pDaily])
      .catch(function (err) {
        var msg = (err && err.message) ? err.message : 'Gagal memuat data dashboard.';
        $('#dash-error-text').text(msg);
        $('#dash-error').removeClass('hidden');
      })
      .finally(function () {
        setLoadingState(false);
      });
  }

  /* ── Render Chart 7 Hari ─────────────────────────────────────────────── */

  function renderChart(rows, fromDate, toDate) {
    const map = {};
    rows.forEach(function (r) {
      map[r.date] = Number(r.total_revenue || 0);
    });

    const labels = [];
    const values = [];
    const cur    = new Date(fromDate + 'T00:00:00');
    const end    = new Date(toDate + 'T00:00:00');
    while (cur <= end) {
      const key = formatDate(cur);
      labels.push(key);
      values.push(map[key] || 0);
      cur.setDate(cur.getDate() + 1);
    }

    const total7  = values.reduce(function (a, b) { return a + b; }, 0);
    const hasData = values.some(function (v) { return v > 0; });

    $('#dash-chart-loading').addClass('hidden');

    if (!hasData) {
      $('#dash-chart-empty').removeClass('hidden');
      $('#dash-chart-wrap').addClass('hidden');
      $('#dash-chart-total').addClass('hidden');
      return;
    }

    $('#dash-chart-empty').addClass('hidden');
    $('#dash-chart-wrap').removeClass('hidden');
    $('#dash-chart-total').removeClass('hidden');
    $('#dash-chart-total-val').text(fmtRupiah(total7));

    const canvas = document.getElementById('dash-revenue-chart');
    if (!canvas) return;

    window._dashChartLabels = labels;
    window._dashChartValues = values;

    drawRevenueChart(canvas, labels, values, hoveredIdx);
    bindChartInteraction(canvas);

    // ResizeObserver agar chart otomatis tajam saat sidebar collapse/expand atau viewport berubah
    if (typeof ResizeObserver === 'function' && canvas.parentElement) {
      if (chartObserver) chartObserver.disconnect();
      chartObserver = new ResizeObserver(function () {
        if (!$('#dash-chart-wrap').hasClass('hidden')) {
          drawRevenueChart(canvas, window._dashChartLabels || [], window._dashChartValues || [], hoveredIdx);
        }
      });
      chartObserver.observe(canvas.parentElement);
    } else {
      let resizeTimer;
      $(window).off('resize.dashChart').on('resize.dashChart', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
          drawRevenueChart(canvas, window._dashChartLabels || [], window._dashChartValues || [], hoveredIdx);
        }, 120);
      });
    }
  }

  /* ── Render 5 Menu Terlaris ──────────────────────────────────────────── */

  function renderTop5(items) {
    const $tbody = $('#dash-bestsellers-tbody').empty();

    if (!items || items.length === 0) {
      $('#dash-bestsellers-empty').removeClass('hidden');
      $('#dash-bestsellers-content').addClass('hidden');
      return;
    }

    $('#dash-bestsellers-empty').addClass('hidden');
    $('#dash-bestsellers-content').removeClass('hidden');

    const maxQty = Math.max.apply(null, items.map(function (it) { return it.total_qty; }).concat([1]));

    items.forEach(function (item, index) {
      const percent = Math.min(Math.round((item.total_qty / maxQty) * 100), 100);
      const $tr = $('<tr>');

      $('<td>')
        .addClass('font-mono text-xs font-semibold text-subtle')
        .text(String(index + 1).padStart(2, '0'))
        .appendTo($tr);

      const $tdMenu = $('<td>');
      $('<div>').addClass('text-sm font-medium text-ink').text(item.menu_name).appendTo($tdMenu);
      const $barWrap = $('<div>').addClass('h-1.5 w-full rounded-full overflow-hidden mt-2 fe-progress-track');
      $('<div>')
        .addClass('h-full rounded-full transition-all duration-500')
        .css({ width: percent + '%', background: index === 0 ? '#3B82F6' : '#2563EB' })
        .appendTo($barWrap);
      $barWrap.appendTo($tdMenu);
      $tdMenu.appendTo($tr);

      $('<td>')
        .addClass('text-right font-mono text-xs text-[#BCBCB6] tabular-nums whitespace-nowrap')
        .text(Number(item.total_qty).toLocaleString('id-ID') + ' porsi')
        .appendTo($tr);

      $('<td>')
        .addClass('text-right font-mono text-xs font-semibold text-ink tabular-nums whitespace-nowrap')
        .text(fmtRupiah(item.total_revenue))
        .appendTo($tr);

      $tbody.append($tr);
    });
  }

  /* ── Loading State ───────────────────────────────────────────────────── */

  function setLoadingState(isLoading) {
    if (isLoading) {
      $('#dash-bestsellers-loading').removeClass('hidden');
      $('#dash-bestsellers-content, #dash-bestsellers-empty').addClass('hidden');
      $('#dash-chart-loading').removeClass('hidden');
      $('#dash-chart-wrap, #dash-chart-empty').addClass('hidden');
    } else {
      $('#dash-bestsellers-loading').addClass('hidden');
    }
  }

  /* ── Events ──────────────────────────────────────────────────────────── */

  $('#btn-dash-retry').on('click', loadDashboardData);

  document.addEventListener('sidebar:toggle', function () {
    setTimeout(function () {
      const canvas = document.getElementById('dash-revenue-chart');
      if (canvas && !$('#dash-chart-wrap').hasClass('hidden')) {
        drawRevenueChart(canvas, window._dashChartLabels || [], window._dashChartValues || [], hoveredIdx);
      }
    }, 240);
  });

  document.addEventListener('adminthemechange', function () {
    const canvas = document.getElementById('dash-revenue-chart');
    if (canvas && !$('#dash-chart-wrap').hasClass('hidden')) {
      drawRevenueChart(canvas, window._dashChartLabels || [], window._dashChartValues || [], hoveredIdx);
    }
  });

  /* ── Init ────────────────────────────────────────────────────────────── */
  loadDashboardData();
});
