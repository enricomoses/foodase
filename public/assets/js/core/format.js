/**
 * Formatter data (Rupiah, Waktu, Badge Status Architectural Dark Editorial — tanpa dot).
 */
window.Fmt = (function () {
  'use strict';

  const statusMap = {
    // Status Pesanan (Orders)
    pending: {
      label: 'Menunggu bayar',
      cls: 'fe-badge--warning'
    },
    processing: {
      label: 'Diproses',
      cls: 'fe-badge--info'
    },
    ready: {
      label: 'Siap',
      cls: 'fe-badge--success'
    },
    completed: {
      label: 'Selesai',
      cls: 'fe-badge--neutral'
    },
    cancelled: {
      label: 'Dibatalkan',
      cls: 'fe-badge--danger'
    },

    // Status Pembayaran (Payments)
    unpaid: {
      label: 'Belum bayar',
      cls: 'fe-badge--warning'
    },
    paid: {
      label: 'Lunas',
      cls: 'fe-badge--success'
    },
    void: {
      label: 'Void',
      cls: 'fe-badge--danger'
    },

    // Ketersediaan Menu
    available: {
      label: 'Tersedia',
      cls: 'fe-badge--success'
    },
    unavailable: {
      label: 'Habis',
      cls: 'fe-badge--neutral'
    },

    // Tipe Pesanan
    dine_in: {
      label: 'Dine In',
      cls: 'fe-badge--info'
    },
    takeaway: {
      label: 'Takeaway',
      cls: 'fe-badge--neutral'
    }
  };

  return {
    rupiah: function (n) {
      const num = Math.round(Number(n) || 0);
      return 'Rp '.concat(num.toLocaleString('id-ID'));
    },

    /**
     * Hitung rincian biaya sesuai standar industri F&B Indonesia (Tax on Service):
     *   DPP   = subtotal + serviceFee
     *   PPN   = round(DPP * taxRate)
     *   Total = DPP + PPN
     */
    calculateTotals: function (subtotal, serviceFee, taxRate) {
      const cleanSubtotal = Math.max(0, Math.round(Number(subtotal) || 0));
      if (cleanSubtotal === 0) {
        return { subtotal: 0, service_fee: 0, tax: 0, total: 0 };
      }
      const fee = serviceFee !== undefined ? Math.max(0, Math.round(Number(serviceFee) || 0)) : 5000;
      const rate = taxRate !== undefined ? Math.max(0, Number(taxRate) || 0) : 0.10;
      const taxableBase = cleanSubtotal + fee;
      const tax = Math.round(taxableBase * rate);
      return {
        subtotal: cleanSubtotal,
        service_fee: fee,
        tax: tax,
        total: taxableBase + tax
      };
    },

    datetime: function (str) {
      if (!str) return '-';
      const d = (str instanceof Date) ? str : new Date(str.replace(/-/g, '/'));
      if (isNaN(d.getTime())) {
        return str;
      }

      return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false
      }).format(d);
    },

    statusBadge: function (status) {
      const key = String(status || '').toLowerCase();
      const meta = statusMap[key] || {
        label: status || '-',
        cls: 'fe-badge--neutral'
      };

      let labelText = meta.label;
      if (window.I18n && typeof window.I18n.t === 'function') {
        if (key === 'dine_in') {
          labelText = window.I18n.t('dine_in', meta.label);
        } else if (key === 'takeaway') {
          labelText = window.I18n.t('takeaway', meta.label);
        } else if (key === 'available') {
          labelText = window.I18n.t('available', meta.label);
        } else if (key === 'unavailable') {
          labelText = window.I18n.t('badge_out_of_stock', meta.label);
        } else {
          labelText = window.I18n.t('status_' + key, meta.label);
        }
      }

      const escapedLabel = window.UI ? window.UI.escape(labelText) : String(labelText).replace(/[&<>"']/g, function (c) {
        return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
      });
      return `<span class="fe-badge ${meta.cls}">${escapedLabel}</span>`;
    }
  };
})();
