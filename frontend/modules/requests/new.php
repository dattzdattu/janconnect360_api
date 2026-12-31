<?php
$base   = '../../../';
$title  = 'New Request';
$active = 'requests';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Requests</div>
    <h1>New Request</h1>
    <p>Log a citizen complaint or service request and generate a tracking reference.</p>
  </div>
  <div class="row">
    <a class="btn" href="list.php">Back to Requests</a>
  </div>
</div>

<div class="card">
  <form id="requestNewForm" class="stack" novalidate>
    <div class="form-alert" data-form-alert hidden></div>

    <div class="grid-2">
      <label style="grid-column:1/-1">
        <span>Request Title <span class="req">*</span></span>
        <input type="text" name="title" maxlength="160" placeholder="e.g. Broken streetlight near market square" required>
      </label>

      <label>
        <span>Category <span class="req">*</span></span>
        <select name="category_id" id="categorySelect" required>
          <option value="">Loading categories...</option>
        </select>
      </label>

      <label>
        <span>Ward <span class="req">*</span></span>
        <select name="ward_id" id="wardSelect" required>
          <option value="">Loading wards...</option>
        </select>
      </label>

      <label>
        <span>Intake Channel <span class="req">*</span></span>
        <select name="intake_id" id="intakeSelect" required>
          <option value="">Loading channels...</option>
        </select>
      </label>

      <label>
        <span>Priority</span>
        <select name="priority">
          <option value="normal" selected>Normal</option>
          <option value="low">Low</option>
          <option value="high">High</option>
          <option value="urgent">Urgent</option>
        </select>
      </label>

      <label>
        <span>Preferred Contact Channel</span>
        <select name="preferred_channel">
          <option value="in_app" selected>In-App</option>
          <option value="phone">Phone</option>
          <option value="whatsapp">WhatsApp</option>
          <option value="sms">SMS</option>
          <option value="email">Email</option>
        </select>
      </label>

      <label>
        <span>Assign To <small class="minor">(optional)</small></span>
        <select name="owner_user_id" id="ownerSelect">
          <option value="">Unassigned (keep in Received)</option>
        </select>
      </label>

      <label>
        <span>Landmark / Location</span>
        <input type="text" name="landmark" maxlength="200" placeholder="e.g. Opposite Municipal Garden">
      </label>

      <label>
        <span>Supporting Document <small class="minor">(optional, PDF or image, max 10 MB)</small></span>
        <input type="file" name="support_doc" id="supportDocInput" accept=".pdf,image/jpeg,image/png,image/webp">
      </label>
    </div>

    <label>
      <span>Description <span class="req">*</span></span>
      <textarea name="description" maxlength="8000" placeholder="Describe the issue in detail..." required></textarea>
    </label>

    <div class="row">
      <button type="submit" class="btn primary" id="saveReqBtn">Submit Request</button>
      <a class="btn" href="list.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('requestNewForm');
  var btn = document.getElementById('saveReqBtn');
  var fileInput = document.getElementById('supportDocInput');

  function fillSelect(sel, items, placeholder, formatFn) {
    sel.innerHTML = '<option value="">' + placeholder + '</option>' + items.map(function (it) {
      return '<option value="' + JanUI.esc(it.id) + '">' + JanUI.esc(formatFn ? formatFn(it) : it.label) + '</option>';
    }).join('');
    if (window.jQuery) jQuery(sel).trigger('change.select2');
  }

  Promise.all([
    JanApi.get('options/case_categories'),
    JanApi.get('options/wards'),
    JanApi.get('options/intake_channels'),
    JanApi.get('options/users')
  ]).then(function (results) {
    if (results[0].ok && results[0].data) fillSelect(document.getElementById('categorySelect'), results[0].data.items || [], 'Select category...');
    if (results[1].ok && results[1].data) fillSelect(document.getElementById('wardSelect'), results[1].data.items || [], 'Select ward...', function (w) { return w.code + ' · ' + w.label; });
    if (results[2].ok && results[2].data) fillSelect(document.getElementById('intakeSelect'), results[2].data.items || [], 'Select intake channel...');
    if (results[3].ok && results[3].data) fillSelect(document.getElementById('ownerSelect'), results[3].data.items || [], 'Unassigned (keep in Received)', function (u) { return u.label + ' (' + u.email + ')'; });
  });

  function uploadFileIfSelected() {
    var file = fileInput && fileInput.files && fileInput.files[0];
    if (!file) return Promise.resolve(null);
    var fd = new FormData();
    fd.append('file', file);
    fd.append('purpose', 'case_evidence');
    return JanApi.post('files', fd);
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var ok = JanValidate.checkForm(form, {
      title: { required: true, label: 'Request Title' },
      category_id: { required: true, label: 'Category' },
      ward_id: { required: true, label: 'Ward' },
      intake_id: { required: true, label: 'Intake Channel' },
      description: { required: true, label: 'Description' }
    });
    if (!ok) return;

    btn.disabled = true;
    btn.textContent = 'Submitting...';

    uploadFileIfSelected().then(function (fileRes) {
      if (fileRes && !fileRes.ok) {
        btn.disabled = false;
        btn.textContent = 'Submit Request';
        JanValidate.showAlert(form, fileRes.message || 'Supporting document upload failed.', 'error');
        return;
      }

      var desc = form.description.value.trim();
      if (fileRes && fileRes.data) {
        desc += '\n\n[Attachment #' + fileRes.data.id + ': ' + fileRes.data.original_name + ']';
      }

      var payload = {
        title: form.title.value.trim(),
        category_id: parseInt(form.category_id.value, 10),
        ward_id: parseInt(form.ward_id.value, 10),
        intake_id: parseInt(form.intake_id.value, 10),
        priority: form.priority.value,
        preferred_channel: form.preferred_channel.value,
        landmark: form.landmark.value.trim() || null,
        description: desc
      };
      if (form.owner_user_id.value) {
        payload.owner_user_id = parseInt(form.owner_user_id.value, 10);
      }

      var idemKey = 'web-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);
      JanApi.post('cases', payload, { 'Idempotency-Key': idemKey }).then(function (res) {
        btn.disabled = false;
        btn.textContent = 'Submit Request';

        if (!res.ok || !res.data) {
          JanValidate.showErrors(form, res.errors, res.message || 'Unable to create request.');
          return;
        }
        JanUI.swalSuccess('Request Created', 'Reference: ' + res.data.reference).then(function () {
          location.href = 'view.php?id=' + encodeURIComponent(res.data.id);
        });
      });
    });
  });
});
</script>
