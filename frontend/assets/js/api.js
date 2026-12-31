/* api.js - Fetch wrapper for /api/v1/* with Bearer auth, Accept-Language & ETag/If-Match */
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
    if (!isFormData && body !== undefined && body !== null && method !== 'GET') {
      headers['Content-Type'] = 'application/json';
    }

    var options = { method: method, headers: headers };
    if (body !== undefined && body !== null && method !== 'GET') {
      options.body = isFormData ? body : JSON.stringify(body);
    }

    return fetch(buildUrl(endpoint), options).then(function (res) {
      if (res.status === 401 && endpoint.indexOf('auth/') !== 0) {
        if (window.JanAuth) JanAuth.clearSession();
        location.href = getBase() + 'login.php?err=session_expired';
        return { ok: false, status: 401, data: null, message: 'Session expired', errors: null };
      }

      if (res.status === 204) {
        return { ok: true, status: 204, data: null, etag: res.headers.get('ETag'), message: '', errors: null };
      }

      return res.json().catch(function () {
        return { message: 'Invalid server response' };
      }).then(function (json) {
        return {
          ok: res.ok,
          status: res.status,
          data: res.ok ? json : null,
          etag: res.headers.get('ETag'),
          code: json.code || '',
          message: json.message || '',
          errors: json.field_errors || null
        };
      });
    }).catch(function () {
      return { ok: false, status: 0, data: null, message: 'Network error. Please check your connection.', errors: null };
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

