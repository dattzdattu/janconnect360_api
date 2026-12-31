<?php
$base   = '../../../';
$title  = 'Add Household';
$active = 'households';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Households</div>
    <h1>Add Household</h1>
    <p>Register a household record in a constituency ward.</p>
  </div>
  <div class="row">
    <a class="btn" href="list.php">Back to Households</a>
  </div>
</div>

<div class="card">
  <form id="householdNewForm" class="stack" novalidate>
    <div class="form-alert" data-form-alert hidden></div>

    <div class="grid-2">
      <label style="grid-column:1/-1">
        <span>Household Label <span class="req">*</span></span>
        <input type="text" name="label" maxlength="160" placeholder="e.g. Naik Family — House 14, Miramar" required>
      </label>

      <label>
        <span>Ward <span class="req">*</span></span>
        <select name="ward_id" id="wardSelect" required>
          <option value="">Loading wards...</option>
        </select>
      </label>

      <label>
        <span>Service Landmark</span>
        <input type="text" name="landmark" maxlength="200" placeholder="e.g. Near Municipal Garden">
      </label>

      <label>
        <span>Verification Status <span class="req">*</span></span>
        <select name="verification_status" required>
          <option value="unverified" selected>Unverified</option>
          <option value="needs_review">Needs Review</option>
          <option value="verified">Verified</option>
        </select>
      </label>
    </div>

    <label>
      <span>Office Note</span>
      <textarea name="office_note" maxlength="2000" placeholder="Optional office service note..."></textarea>
    </label>

    <div class="row">
      <button type="submit" class="btn primary" id="saveHouseholdBtn">Save Household</button>
      <a class="btn" href="list.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('householdNewForm');
  var btn = document.getElementById('saveHouseholdBtn');
  var wardSel = document.getElementById('wardSelect');

  JanApi.get('options/wards').then(function (res) {
    if (!res.ok || !res.data || !Array.isArray(res.data.items)) return;
    wardSel.innerHTML = '<option value="">Select ward...</option>' + res.data.items.map(function (w) {
      return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc(w.code + ' · ' + w.label) + '</option>';
    }).join('');
    if (window.jQuery) jQuery(wardSel).trigger('change.select2');
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var ok = JanValidate.checkForm(form, {
      label: { required: true, label: 'Household Label' },
      ward_id: { required: true, label: 'Ward' }
    });
    if (!ok) return;

    btn.disabled = true;
    btn.textContent = 'Saving...';

    JanApi.post('households', {
      label: form.label.value.trim(),
      ward_id: parseInt(form.ward_id.value, 10),
      landmark: form.landmark.value.trim() || null,
      verification_status: form.verification_status.value,
      office_note: form.office_note.value.trim() || null
    }).then(function (res) {
      btn.disabled = false;
      btn.textContent = 'Save Household';
      if (!res.ok || !res.data) {
        JanValidate.showErrors(form, res.errors, res.message || 'Unable to create household.');
        return;
      }
      JanUI.swalSuccess('Household Created', 'Reference: ' + res.data.household_ref).then(function () {
        location.href = 'view.php?id=' + encodeURIComponent(res.data.id);
      });
    });
  });
});
</script>

