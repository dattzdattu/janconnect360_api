/* auth.js - JWT session storage, page guard, and role-based web portal routing */
window.JanAuth = (function () {
  'use strict';

  var TOKEN_KEY = 'ijc_token';
  var USER_KEY = 'ijc_user';
  var WORKSPACE_KEY = 'ijc_workspace';
  var GRANTS_KEY = 'ijc_grants';

  function getScriptAttr(name) {
    var script = document.currentScript || document.querySelector('script[data-base]');
    return script ? (script.getAttribute(name) || '') : '';
  }

  var baseUrl = getScriptAttr('data-base');
  var isPublic = getScriptAttr('data-public') === '1';
  var requiredPortal = getScriptAttr('data-portal'); // 'admin' | 'command' | 'office' | ''

  function getToken() {
    return localStorage.getItem(TOKEN_KEY) || '';
  }

  function getJson(key) {
    try {
      var raw = localStorage.getItem(key);
      return raw ? JSON.parse(raw) : null;
    } catch (e) {
      return null;
    }
  }

  function getUser() { return getJson(USER_KEY); }
  function getWorkspace() { return getJson(WORKSPACE_KEY); }
  function getGrants() { return getJson(GRANTS_KEY) || []; }

  function getPrimaryRole(grants) {
    var list = grants || getGrants();
    if (!Array.isArray(list) || list.length === 0) return '';
    return list[0].role_code || '';
  }

  function getPortalForRole(role) {
    if (role === 'platform_admin') return 'admin';
    if (role === 'representative' || role === 'councillor') return 'command';
    if (role === 'office_supervisor' || role === 'case_officer' || role === 'data_steward') return 'office';
    if (role === 'field_coordinator' || role === 'citizen') return 'app_only';
    return '';
  }

  function saveSession(authData) {
    if (authData.access_token) localStorage.setItem(TOKEN_KEY, authData.access_token);
    if (authData.user) localStorage.setItem(USER_KEY, JSON.stringify(authData.user));
    if (authData.workspace) localStorage.setItem(WORKSPACE_KEY, JSON.stringify(authData.workspace));
    if (authData.grants) localStorage.setItem(GRANTS_KEY, JSON.stringify(authData.grants));
  }

  function clearSession() {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
    localStorage.removeItem(WORKSPACE_KEY);
    localStorage.removeItem(GRANTS_KEY);
  }

  function getHomeUrl(grants) {
    var role = getPrimaryRole(grants);
    var portal = getPortalForRole(role);
    if (portal === 'app_only') return baseUrl + 'login.php?err=app_only';
    if (!portal) return baseUrl + 'login.php';
    return baseUrl + 'frontend/modules/dashboard/index.php';
  }

  function guardPage() {
    if (isPublic) return;

    var token = getToken();
    var user = getUser();
    var grants = getGrants();
    if (!token || !user) {
      clearSession();
      location.href = baseUrl + 'login.php';
      return;
    }

    var role = getPrimaryRole(grants);
    var portal = getPortalForRole(role);
    if (portal === 'app_only' || !portal) {
      clearSession();
      location.href = baseUrl + 'login.php?err=app_only';
    }
  }

  function logout() {
    var token = getToken();
    var done = function () {
      clearSession();
      location.href = baseUrl + 'login.php';
    };
    if (token && window.jQuery) {
      jQuery.ajax({
        url: baseUrl + 'api/v1/session/sign-out',
        method: 'POST',
        headers: { 'Authorization': 'Bearer ' + token },
        contentType: 'application/json',
        data: '{}',
        complete: done
      });
      return;
    }
    done();
  }

  guardPage();

  return {
    getToken: getToken,
    getUser: getUser,
    getWorkspace: getWorkspace,
    getGrants: getGrants,
    getPrimaryRole: getPrimaryRole,
    getPortalForRole: getPortalForRole,
    saveSession: saveSession,
    clearSession: clearSession,
    getHomeUrl: getHomeUrl,
    logout: logout
  };
})();

