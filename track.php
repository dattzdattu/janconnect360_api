<?php
$base      = '';
$title     = 'Track Your Request';
$public    = true;
$pubActive = 'track';
include __DIR__ . '/frontend/includes/header.php';
include __DIR__ . '/frontend/includes/public_nav.php';
?>
<div class="stack" style="gap:16px">
  <div class="page-banner" style="margin-bottom:0">
    <div>
      <div class="overline">Public Web</div>
      <h1>Track Your Request</h1>
      <p>Enter your request reference and tracking secret to view the current status and official updates.</p>
    </div>
  </div>

  <div class="card">
    <form id="trackForm" class="stack" novalidate>
      <div class="form-alert" data-form-alert hidden></div>
      <div class="grid-2">
        <label>
          <span>Request Reference <span class="req">*</span></span>
          <input type="text" id="tRef" required placeholder="e.g. PUB-2027-A1B2C3">
        </label>
        <label>
          <span>Tracking Secret <span class="req">*</span></span>
          <input type="text" id="tSecret" required placeholder="Paste your tracking secret">
        </label>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn primary" id="trackBtn">Check Status</button>
      </div>
    </form>
  </div>

  <div class="card" id="resultCard" hidden>
    <h3 class="section-title">Request Status</h3>
    <div class="grid-2" id="resultGrid" style="margin-bottom:16px"></div>
    <h3 class="section-title">Public Updates Timeline</h3>
    <div id="updatesBox" class="stack"></div>
  </div>
</div>

</div>
</div>
<?php include __DIR__ . '/frontend/includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var params = new URLSearchParams(location.search);
  var form = document.getElementById('trackForm');
  var trackBtn = document.getElementById('trackBtn');
  var resultCard = document.getElementById('resultCard');

  if (params.get('ref')) document.getElementById('tRef').value = params.get('ref');
  if (params.get('secret')) document.getElementById('tSecret').value = params.get('secret');

  function doLookup() {
    var slug = JanPublic.getSlug();
    var ref = document.getElementById('tRef').value.trim().toUpperCase();
    var secret = document.getElementById('tSecret').value.trim();
    if (!slug || !ref || !secret) {
      JanValidate.showAlert(form, 'Please enter both Request Reference and Tracking Secret.', 'error');
      return;
    }

    trackBtn.disabled = true;
    JanApi.post('public/' + encodeURIComponent(slug) + '/case-tracking', {
      reference: ref,
      tracking_secret: secret
    }).then(function (res) {
      trackBtn.disabled = false;
      if (!res.ok || !res.data) {
        resultCard.hidden = true;
        JanValidate.showAlert(form, res.message || 'No matching request found.', 'error');
        return;
      }
      var alertEl = form.querySelector('[data-form-alert]');
      if (alertEl) alertEl.hidden = true;

      var d = res.data;
      document.getElementById('resultGrid').innerHTML =
        '<div class="detail-item"><span class="detail-label">Reference</span><div class="detail-val"><code>' + JanUI.esc(d.reference) + '</code></div></div>' +
        '<div class="detail-item"><span class="detail-label">Current Status</span><div class="detail-val">' + JanUI.pill(d.status) + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Constituency &amp; Ward</span><div class="detail-val">' + JanUI.esc(d.ward_name || '-') + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Last Updated</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(d.updated_at)) + '</div></div>';

      var updates = Array.isArray(d.updates) ? d.updates : [];
      document.getElementById('updatesBox').innerHTML = updates.length
        ? updates.map(function (u) {
            return '<div style="border:1px solid var(--line);border-radius:10px;padding:12px;background:var(--bg)">' +
              '<div class="row between" style="margin-bottom:4px">' +
                JanUI.pill(u.status) +
                '<small class="minor">' + JanUI.esc(JanUI.formatDate(u.created_at)) + '</small>' +
              '</div>' +
              '<div>' + JanUI.esc(u.note || '-') + '</div>' +
            '</div>';
          }).join('')
        : '<div class="minor">No public updates yet.</div>';

      resultCard.hidden = false;
    });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    doLookup();
  });

  JanPublic.init(function () {
    if (params.get('ref') && params.get('secret')) doLookup();
  });
});
</script>
