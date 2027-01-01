/* api.js - jQuery $.ajax wrapper for /api/v1/* with Bearer auth, Accept-Language & ETag/If-Match */
window.JanApi = (function () {
  'use strict';

  function getBase() {
    return (document.body && document.body.dataset.base) ? document.body.dataset.base : '';
  }

  function buildUrl(endpoint) {
    var clean = String(endpoint || '').replace(/^\/+/, '');
    return getBase() + 'api/v1/' + clean;
  }

  function getLocale() {
    return (window.JanLang && window.JanLang.getLocale)
      ? window.JanLang.getLocale()
      : (localStorage.getItem('ijc_locale') || 'en');
  }

  function request(method, endpoint, body, extraHeaders) {
    var isFormData = (typeof FormData !== 'undefined') && (body instanceof FormData);
    var headers = Object.assign({
      'Accept-Language': getLocale()
    }, extraHeaders || {});

    var token = window.JanAuth ? JanAuth.getToken() : '';
    if (token) {
      headers['Authorization'] = 'Bearer ' + token;
    }

    var ajaxOpts = {
      url: buildUrl(endpoint),
      method: method,
      headers: headers,
      dataType: 'text'
    };

    if (body !== undefined && body !== null && method !== 'GET') {
      if (isFormData) {
        ajaxOpts.data = body;
        ajaxOpts.processData = false;
        ajaxOpts.contentType = false;
      } else {
        ajaxOpts.data = JSON.stringify(body);
        ajaxOpts.contentType = 'application/json';
      }
    }

    return new Promise(function (resolve) {
      jQuery.ajax(ajaxOpts)
        .done(function (raw, _textStatus, xhr) {
          var status = xhr ? xhr.status : 200;
          var etag = xhr ? xhr.getResponseHeader('ETag') : null;

          if (status === 204) {
            resolve({ ok: true, status: 204, data: null, etag: etag, message: '', errors: null });
            return;
          }

          var json;
          try {
            json = raw ? JSON.parse(raw) : {};
          } catch (e) {
            resolve({ ok: false, status: status, data: null, etag: etag, code: '', message: 'Invalid server response', errors: null });
            return;
          }

          resolve({
            ok: true,
            status: status,
            data: json,
            etag: etag,
            code: json.code || '',
            message: json.message || '',
            errors: json.field_errors || null
          });
        })
        .fail(function (xhr) {
          var status = xhr ? xhr.status : 0;
          if (status === 0) {
            resolve({ ok: false, status: 0, data: null, message: 'Network error. Please check your connection.', errors: null });
            return;
          }

          if (status === 401 && endpoint.indexOf('auth/') !== 0) {
            if (window.JanAuth) JanAuth.clearSession();
            location.href = getBase() + 'login.php?err=session_expired';
            resolve({ ok: false, status: 401, data: null, message: 'Session expired', errors: null });
            return;
          }

          var etag = xhr ? xhr.getResponseHeader('ETag') : null;
          var json;
          try {
            json = (xhr && xhr.responseText) ? JSON.parse(xhr.responseText) : {};
          } catch (e) {
            json = { message: 'Invalid server response' };
          }

          resolve({
            ok: false,
            status: status,
            data: null,
            etag: etag,
            code: json.code || '',
            message: json.message || '',
            errors: json.field_errors || null
          });
        });
    });
  }

  return {
    get: function (ep, headers) { return request('GET', ep, null, headers); },
    post: function (ep, body, headers) { return request('POST', ep, body, headers); },
    patch: function (ep, body, etag, headers) {
      var h = Object.assign({}, headers || {});
      if (etag) h['If-Match'] = String(etag);
      return request('PATCH', ep, body, h);
    },
    del: function (ep, headers) { return request('DELETE', ep, null, headers); }
  };
})();

