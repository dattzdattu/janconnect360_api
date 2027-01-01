<?php
$pubActive = $pubActive ?? 'home';
?>
<div class="public-wrap">
  <header class="public-mast">
    <a href="public.php" style="display:flex;align-items:center;gap:10px;text-decoration:none">
      <img src="frontend/assets/images/jan-logo.webp" alt="InfiJanConnect360" style="height:30px;width:auto">
    </a>

    <div class="row" style="gap:10px;align-items:center">
      <span class="badge" id="pubConstBadge" hidden></span>
      <select id="langSelect" class="no-select2" aria-label="Choose language" style="width:auto;min-height:34px;padding:4px 10px;font-size:.85rem"></select>
      <a class="btn primary small" href="login.php">Sign in</a>
    </div>
  </header>

  <nav class="public-nav" id="pubNav" aria-label="Public navigation" hidden>
    <a class="btn small <?= $pubActive === 'home' ? 'primary' : '' ?>" href="public.php">Home</a>
    <a class="btn small <?= $pubActive === 'request' ? 'primary' : '' ?>" href="request.php">Requests</a>
    <a class="btn small <?= $pubActive === 'track' ? 'primary' : '' ?>" href="track.php">Track Request</a>
    <a class="btn small <?= $pubActive === 'works' ? 'primary' : '' ?>" href="works.php">Development Works</a>
    <a class="btn small <?= $pubActive === 'jobs' ? 'primary' : '' ?>" href="jobs.php">Job Portal</a>
    <a class="btn small <?= $pubActive === 'schemes' ? 'primary' : '' ?>" href="schemes.php">Welfare Schemes</a>
  </nav>

  <section class="card" id="epicGateCard" style="max-width:520px;margin:32px auto" hidden>
    <div class="overline" style="color:#6d479e;font-weight:700;font-size:.72rem;letter-spacing:.1em;text-transform:uppercase">Public Constituency Access</div>
    <h2 style="margin:6px 0 6px">Enter Your EPIC Number</h2>
    <p class="minor" style="margin:0 0 14px">Your Voter EPIC number identifies your assembly constituency. Personal details are never shown on the public portal.</p>
    <form id="epicGateForm" class="stack" novalidate>
      <div class="form-alert" data-form-alert hidden></div>
      <label>
        <span>EPIC / Voter ID Number <span class="req">*</span></span>
        <input type="text" id="epicInput" maxlength="20" required placeholder="e.g. HNB0637918" style="text-transform:uppercase">
      </label>
      <div class="row" style="gap:10px">
        <button type="submit" class="btn primary" id="epicSubmitBtn">View My Constituency</button>
        <a class="btn" href="login.php">Back to Sign In</a>
      </div>
    </form>
  </section>

  <div id="pubContentRoot" hidden>
<script>
window.JanPublic = (function () {
  var WS_KEY = 'ijc_public_ws';
  var NAME_KEY = 'ijc_public_ws_name';
  var EPIC_KEY = 'ijc_public_epic';
  var slug = localStorage.getItem(WS_KEY) || '';
  var wsName = localStorage.getItem(NAME_KEY) || '';
  var epicNo = localStorage.getItem(EPIC_KEY) || '';
  var readyCb = null;

  function getSlug() { return slug; }
  function getName() { return wsName; }
  function getEpic() { return epicNo; }

  function showGate() {
    var gate = document.getElementById('epicGateCard');
    var root = document.getElementById('pubContentRoot');
    var nav = document.getElementById('pubNav');
    var badge = document.getElementById('pubConstBadge');
    if (gate) gate.hidden = false;
    if (root) root.hidden = true;
    if (nav) nav.hidden = true;
    if (badge) badge.hidden = true;
  }

  function showPortal() {
    var gate = document.getElementById('epicGateCard');
    var root = document.getElementById('pubContentRoot');
    var nav = document.getElementById('pubNav');
    var badge = document.getElementById('pubConstBadge');
    if (gate) gate.hidden = true;
    if (root) root.hidden = false;
    if (nav) nav.hidden = false;
    if (badge && wsName) {
      badge.textContent = wsName;
      badge.hidden = false;
    }
  }

  function init(onReady) {
    readyCb = onReady || null;
    var gateForm = document.getElementById('epicGateForm');
    var epicInput = document.getElementById('epicInput');
    var epicBtn = document.getElementById('epicSubmitBtn');

    if (gateForm) {
      gateForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var epic = (epicInput ? epicInput.value : '').trim().toUpperCase();
        if (!epic) {
          JanValidate.showAlert(gateForm, 'Please enter your EPIC number.', 'error');
          return;
        }
        epicBtn.disabled = true;
        JanApi.post('public/resolve-epic', { epic_number: epic }).then(function (res) {
          epicBtn.disabled = false;
          if (!res.ok || !res.data || !res.data.slug) {
            JanValidate.showAlert(gateForm, res.message || 'No constituency found for this EPIC number.', 'error');
            return;
          }
          slug = res.data.slug;
          wsName = res.data.name || res.data.assembly_name || slug;
          epicNo = epic;
          localStorage.setItem(WS_KEY, slug);
          localStorage.setItem(NAME_KEY, wsName);
          localStorage.setItem(EPIC_KEY, epicNo);
          showPortal();
          if (typeof readyCb === 'function') readyCb(slug, res.data);
        });
      });
    }

    if (!slug) {
      showGate();
      return;
    }
    showPortal();
    if (typeof readyCb === 'function') readyCb(slug);
  }

  return { init: init, getSlug: getSlug, getName: getName, getEpic: getEpic };
})();
</script>
