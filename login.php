<?php
$base = '';
$title = 'Sign In';
$public = true;
include __DIR__ . '/frontend/includes/header.php';
?>
<div class="auth-split">
  <section class="auth-hero">
    <div class="auth-brand">
      <img src="frontend/assets/images/jan-logo.webp" alt="InfiJanConnect360">
    </div>

    <div class="auth-hero-copy">
      <h1>Services where<br>people live.</h1>
      <p>One place to follow constituency requests, public works, and household services.</p>
    </div>

    <div></div>
  </section>

  <section class="auth-box">
    <form class="auth-panel" id="loginForm" novalidate>
      <div class="auth-panel-head">
        <span class="overline">Web Portal</span>
        <select id="langSelect" aria-label="Choose language"
          style="width:auto;min-height:30px;padding:3px 24px 3px 8px;font-size:.78rem"></select>
      </div>

      <div>
        <h2 data-t="Sign in">Sign in</h2>

      </div>

      <div class="form-alert" data-form-alert hidden></div>

      <label>
        <span><span data-t="Workspace">Workspace</span> <span class="req">*</span></span>
        <select name="workspace_slug" id="workspaceSelect" required>
          <option value="">Loading workspaces...</option>
        </select>
      </label>

      <label>
        <span><span data-t="Email">Email</span> <span class="req">*</span></span>
        <input type="email" name="email" placeholder="name@constituency.org" autocomplete="username" required>
      </label>

      <label>
        <span><span data-t="Password">Password</span> <span class="req">*</span></span>
        <div class="pw-wrap">
          <input type="password" name="password" id="loginPassword" placeholder="Enter password"
            autocomplete="current-password" required>
          <button type="button" class="pw-toggle" id="togglePwBtn" aria-label="Show password" aria-pressed="false">
            <svg id="eyeOpenIcon" viewBox="0 0 24 24">
              <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z" />
              <circle cx="12" cy="12" r="3" />
            </svg>
            <svg id="eyeClosedIcon" viewBox="0 0 24 24" hidden>
              <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a21.77 21.77 0 0 1 5.06-5.94" />
              <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 7 11 7a21.77 21.77 0 0 1-2.16 3.19" />
              <line x1="1" y1="1" x2="23" y2="23" />
            </svg>
          </button>
        </div>
      </label>

      <button type="submit" class="btn primary" id="loginSubmitBtn" style="width:100%" data-t="Sign in">Sign in</button>
    </form>
  </section>
</div>

<?php include __DIR__ . '/frontend/includes/footer.php'; ?>
<script>
  (function () {
    var params = new URLSearchParams(location.search);
    var form = document.getElementById('loginForm');
    var btn = document.getElementById('loginSubmitBtn');
    var wsSelect = document.getElementById('workspaceSelect');
    var pwInput = document.getElementById('loginPassword');
    var pwToggle = document.getElementById('togglePwBtn');
    var eyeOpen = document.getElementById('eyeOpenIcon');
    var eyeClosed = document.getElementById('eyeClosedIcon');

    if (JanAuth.getToken() && JanAuth.getUser()) {
      var home = JanAuth.getHomeUrl(JanAuth.getGrants());
      if (home.indexOf('login.php') === -1) {
        location.href = home;
        return;
      }
    }

    // Load active workspaces into dropdown
    JanApi.get('auth/workspaces').then(function (res) {
      if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
        wsSelect.innerHTML = '<option value="">Unable to load workspaces</option>';
        return;
      }
      var items = res.data.items;
      if (items.length === 0) {
        wsSelect.innerHTML = '<option value="">No active workspaces</option>';
        return;
      }
      wsSelect.innerHTML = items.map(function (w) {
        return '<option value="' + JanUI.esc(w.slug) + '">' + JanUI.esc(w.name) + '</option>';
      }).join('');
    });

    var err = params.get('err');
    if (err === 'app_only') {
      JanValidate.showAlert(form, 'Field staff and citizens use the dedicated mobile app. Please sign in with a web portal account.', 'info');
    } else if (err === 'session_expired') {
      JanValidate.showAlert(form, 'Your session has expired. Please sign in again.', 'info');
    }

    if (pwToggle && pwInput) {
      pwToggle.addEventListener('click', function () {
        var show = pwInput.type === 'password';
        pwInput.type = show ? 'text' : 'password';
        pwToggle.setAttribute('aria-pressed', show ? 'true' : 'false');
        pwToggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        eyeOpen.hidden = show;
        eyeClosed.hidden = !show;
      });
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var ok = JanValidate.checkForm(form, {
        workspace_slug: { required: true, label: 'Workspace' },
        email: { required: true, email: true, label: 'Email' },
        password: { required: true, label: 'Password' }
      });
      if (!ok) return;

      btn.disabled = true;
      btn.textContent = 'Signing in...';

      JanApi.post('auth/login', {
        workspace_slug: form.workspace_slug.value.trim(),
        email: form.email.value.trim().toLowerCase(),
        password: form.password.value
      }).then(function (res) {
        btn.disabled = false;
        btn.textContent = JanLang.t('Sign in');

        if (!res.ok || !res.data || !res.data.access_token) {
          JanValidate.showErrors(form, res.errors, res.message || 'Invalid workspace, email, or password.');
          return;
        }

        var role = JanAuth.getPrimaryRole(res.data.grants);
        if (JanAuth.getPortalForRole(role) === 'app_only') {
          JanValidate.showAlert(form, 'Field staff and citizens use the dedicated mobile app. Please sign in with a web portal account.', 'info');
          return;
        }

        JanAuth.saveSession(res.data);
        location.href = JanAuth.getHomeUrl(res.data.grants);
      });
    });
  })();
</script>