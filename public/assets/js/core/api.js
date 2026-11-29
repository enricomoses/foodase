/**
 * Wrapper pemanggilan API HTTP terstandarisasi berbasis Promise & jQuery AJAX.
 * Menangani base URL dan header X-CSRF-Token secara terpusat.
 */
window.Api = (function ($) {
  'use strict';

  function getBaseUrl() {
    var meta = document.querySelector('meta[name="app-base-url"]');
    if (meta && meta.content) {
      return meta.content.replace(/\/+$/, '') + '/';
    }
    var baseEl = document.querySelector('base');
    if (baseEl && baseEl.href) {
      return baseEl.href.replace(/\/+$/, '') + '/';
    }
    return '/';
  }

  function getCsrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? (meta.content || '') : '';
  }

  function normalizeResponse(res) {
    return {
      success: typeof res.success === 'boolean' ? res.success : true,
      message: res.message || '',
      data: res.data !== undefined ? res.data : null,
      errors: res.errors || []
    };
  }

  function defaultMessageForStatus(status, textStatus) {
    if (textStatus === 'timeout') {
      return 'Permintaan melebihi batas waktu. Periksa koneksi Anda dan coba lagi.';
    }
    if (textStatus === 'abort') {
      return 'Permintaan dibatalkan.';
    }
    if (textStatus === 'parsererror') {
      return 'Format respons dari server tidak valid.';
    }

    switch (status) {
      case 0:
        return 'Tidak dapat terhubung ke server. Periksa koneksi internet Anda.';
      case 400:
        return 'Permintaan tidak valid. Periksa kembali data yang dikirim.';
      case 401:
        return 'Sesi Anda telah berakhir. Silakan masuk kembali.';
      case 403:
        return 'Anda tidak memiliki izin untuk melakukan tindakan ini.';
      case 404:
        return 'Data atau halaman yang diminta tidak ditemukan.';
      case 405:
        return 'Metode permintaan tidak diizinkan.';
      case 409:
        return 'Terjadi konflik data. Silakan muat ulang dan coba lagi.';
      case 413:
        return 'Ukuran file atau data yang dikirim terlalu besar.';
      case 422:
        return 'Data yang dimasukkan tidak valid. Periksa kembali isian Anda.';
      case 429:
        return 'Terlalu banyak permintaan. Silakan tunggu beberapa saat.';
      case 502:
      case 504:
        return 'Server sementara tidak dapat dijangkau. Silakan coba lagi.';
      case 503:
        return 'Layanan sedang tidak tersedia. Silakan coba beberapa saat lagi.';
      default:
        if (status >= 500) {
          return 'Terjadi kesalahan internal pada server. Silakan coba beberapa saat lagi.';
        }
        return 'Terjadi kesalahan saat memproses permintaan.';
    }
  }

  function normalizeError(jqXHR, textStatus) {
    var status = jqXHR ? (jqXHR.status || 0) : 0;
    var message = defaultMessageForStatus(status, textStatus);
    var errors = {};

    if (jqXHR && jqXHR.responseJSON) {
      if (jqXHR.responseJSON.message) {
        message = jqXHR.responseJSON.message;
      }
      if (jqXHR.responseJSON.errors) {
        errors = jqXHR.responseJSON.errors;
      }
    }

    return {
      success: false,
      message: message,
      data: null,
      errors: errors,
      status: status
    };
  }

  function resolveUrl(url) {
    if (!url) return '';
    if (url.startsWith('http://') || url.startsWith('https://') || url.startsWith('/')) {
      return url;
    }
    return getBaseUrl() + url.replace(/^\/+/, '');
  }

  return {
    baseUrl: getBaseUrl,
    csrfToken: getCsrfToken,
    resolveUrl: resolveUrl,
    defaultMessageForStatus: defaultMessageForStatus,

    get: function (url, params) {
      return new Promise(function (resolve, reject) {
        $.ajax({
          url: resolveUrl(url),
          type: 'GET',
          data: params || {},
          dataType: 'json'
        })
          .done(function (res) { resolve(normalizeResponse(res)); })
          .fail(function (jqXHR, textStatus) { reject(normalizeError(jqXHR, textStatus)); });
      });
    },

    post: function (url, data) {
      return new Promise(function (resolve, reject) {
        $.ajax({
          url: resolveUrl(url),
          type: 'POST',
          data: JSON.stringify(data || {}),
          contentType: 'application/json; charset=utf-8',
          headers: { 'X-CSRF-Token': getCsrfToken() },
          dataType: 'json'
        })
          .done(function (res) { resolve(normalizeResponse(res)); })
          .fail(function (jqXHR, textStatus) { reject(normalizeError(jqXHR, textStatus)); });
      });
    },

    postForm: function (url, formData) {
      return new Promise(function (resolve, reject) {
        $.ajax({
          url: resolveUrl(url),
          type: 'POST',
          data: formData,
          processData: false,
          contentType: false,
          headers: { 'X-CSRF-Token': getCsrfToken() },
          dataType: 'json'
        })
          .done(function (res) { resolve(normalizeResponse(res)); })
          .fail(function (jqXHR, textStatus) { reject(normalizeError(jqXHR, textStatus)); });
      });
    }
  };
})(jQuery);
