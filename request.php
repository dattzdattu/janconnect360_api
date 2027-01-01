<?php
$base      = '';
$title     = 'Raise a Service Request';
$public    = true;
$pubActive = 'request';
include __DIR__ . '/frontend/includes/header.php';
include __DIR__ . '/frontend/includes/public_nav.php';
?>
<div class="stack" style="gap:16px">
  <div class="page-banner" style="margin-bottom:0">
    <div>
      <div class="overline">Public Web</div>
      <h1>Raise a Service Request</h1>
      <p>Submit a civic problem or service request and receive a tracking reference and secret.</p>
    </div>
    <div class="row">
      <a class="btn" href="track.php">Track Existing Request</a>
    </div>
  </div>

  <div class="card" id="receiptCard" hidden>
    <h3 class="section-title">Request Submitted Successfully</h3>
    <p>Save your <strong>Reference</strong> and <strong>Tracking Secret</strong> safely. The tracking secret is shown only once and is required to check your request status.</p>
    <div class="grid-2" style="margin:14px 0">
      <div class="detail-item">
        <span class="detail-label">Request Reference</span>
        <div class="detail-val"><code id="recRef" style="font-size:1.05rem">-</code></div>
      </div>
      <div class="detail-item">
        <span class="detail-label">Tracking Secret (Save This)</span>
        <div class="detail-val"><code id="recSecret" style="font-size:1.05rem">-</code></div>
      </div>
    </div>
    <div class="row" style="gap:10px">
      <a class="btn primary" id="trackNowBtn" href="track.php">Track This Request</a>
      <button type="button" class="btn" id="newReqBtn">Submit Another Request</button>
    </div>
  </div>

  <div class="card" id="formCard">
    <form id="pubRequestForm" class="stack" novalidate>
      <div class="form-alert" data-form-alert hidden></div>
      <div class="grid-2">
        <label style="grid-column:1/-1">
          <span>Request Title <span class="req">*</span></span>
          <input type="text" id="rTitle" maxlength="160" required placeholder="e.g. Broken streetlight near bus stop">
        </label>

        <label>
          <span>Category <span class="req">*</span></span>
          <select id="rCategory" required>
            <option value="">Loading categories...</option>
          </select>
        </label>

        <label>
          <span>Constituency &amp; Ward <span class="req">*</span></span>
          <select id="rWard" required>
            <option value="">Loading wards...</option>
          </select>
        </label>

        <label>
          <span>Preferred Contact Channel</span>
          <select id="rChannel">
            <option value="in_app">Web / In-App</option>
            <option value="phone">Phone</option>
            <option value="whatsapp">WhatsApp</option>
            <option value="sms">SMS</option>
            <option value="email">Email</option>
          </select>
        </label>

        <label>
          <span>Landmark <small class="minor">(optional)</small></span>
          <input type="text" id="rLandmark" maxlength="200" placeholder="Nearby landmark or road name">
        </label>

        <label style="grid-column:1/-1">
          <span>Description <span class="req">*</span></span>
          <textarea id="rDesc" rows="4" required placeholder="Describe the issue clearly (do not include Aadhaar or Voter ID numbers)..."></textarea>
        </label>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn primary" id="submitBtn">Submit Request</button>
        <a class="btn" href="public.php">Cancel</a>
      </div>
    </form>
  </div>
</div>

</div>
</div>
<?php include __DIR__ . '/frontend/includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('pubRequestForm');
  var formCard = document.getElementById('formCard');
  var receiptCard = document.getElementById('receiptCard');
  var catSel = document.getElementById('rCategory');
  var wardSel = document.getElementById('rWard');
  var submitBtn = document.getElementById('submitBtn');

  function loadOptions(slug) {
    if (!slug) return;
    JanApi.get('public/' + encodeURIComponent(slug) + '/forms/cases/options').then(function (res) {
      if (!res.ok || !res.data) return;
      var cats = res.data.categories || [];
      var wards = res.data.wards || [];
      catSel.innerHTML = '<option value="">Select category...</option>' + cats.map(function (c) {
        return '<option value="' + JanUI.esc(c.id) + '">' + JanUI.esc(c.label) + '</option>';
      }).join('');
      wardSel.innerHTML = '<option value="">Select ward...</option>' + wards.map(function (w) {
        return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc((w.code ? w.code + ' · ' : '') + w.label) + '</option>';
      }).join('');
    });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var slug = JanPublic.getSlug();
    if (!slug) return;

    var payload = {
      title: document.getElementById('rTitle').value.trim(),
      category_id: catSel.value ? parseInt(catSel.value, 10) : '',
      ward_id: wardSel.value ? parseInt(wardSel.value, 10) : '',
      preferred_channel: document.getElementById('rChannel').value,
      landmark: document.getElementById('rLandmark').value.trim() || null,
      description: document.getElementById('rDesc').value.trim()
    };

    if (!payload.title || !payload.category_id || !payload.ward_id || !payload.description) {
      JanValidate.showAlert(form, 'Please fill in Title, Category, Ward, and Description.', 'error');
      return;
    }

    submitBtn.disabled = true;
    JanApi.post('public/' + encodeURIComponent(slug) + '/cases', payload).then(function (res) {
      submitBtn.disabled = false;
      if (!res.ok || !res.data) {
        JanValidate.showErrors(form, res.errors, res.message || 'Unable to submit request.');
        return;
      }
      document.getElementById('recRef').textContent = res.data.reference;
      document.getElementById('recSecret').textContent = res.data.tracking_secret;
      document.getElementById('trackNowBtn').href =
        'track.php?ref=' + encodeURIComponent(res.data.reference) +
        '&secret=' + encodeURIComponent(res.data.tracking_secret);
      formCard.hidden = true;
      receiptCard.hidden = false;
    });
  });

  document.getElementById('newReqBtn').addEventListener('click', function () {
    form.reset();
    receiptCard.hidden = true;
    formCard.hidden = false;
  });

  JanPublic.init(loadOptions);
});
</script>
