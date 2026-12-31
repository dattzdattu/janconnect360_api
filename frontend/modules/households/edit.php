<?php
$base   = '../../../';
$title  = 'Edit Household';
$active = 'households';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Households</div>
    <h1 id="editHeading">Edit Household</h1>
    <p id="editSub">Update household details and verification status.</p>
  </div>
  <div class="row">
    <a class="btn" id="backViewBtn" href="list.php">Back to Household</a>
  </div>
</div>

<div class="card">
  <form id="householdEditForm" class="stack" novalidate>
    <div class="form-alert" data-form-alert hidden></div>

    <div class="grid-2">
      <label style="grid-column:1/-1">
        <span>Household Label <span class="req">*</span></span>
        <input type="text" name="label" maxlength="160" required>
      </label>

      <label>
        <span>Ward <span class="req">*</span></span>
        <select name="ward_id" id="wardSelect" required>
          <option value="">Loading wards...</option>
        </select>
      </label>

      <label>
        <span>Service Landmark</span>
        <input type="text" name="landmark" maxlength="200">
      </label>

      <label>
        <span>Verification Status <span class="req">*</span></span>
        <select name="verification_status" required>
          <option value="unverified">Unverified</option>
          <option value="needs_review">Needs Review</option>
          <option value="verified">Verified</option>
        </select>
      </label>
    </div>

    <label>
      <span>Office Note</span>
      <textarea name="office_note" maxlength="2000"></textarea>
    </label>

    <div class="row">
      <button type="submit" class="btn primary" id="updateHouseholdBtn">Save Changes</button>
      <a class="btn" id="cancelEditBtn" href="list.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  var form = document.getElementById('householdEditForm');
  var btn = document.getElementById('updateHouseholdBtn');
  var wardSel = document.getElementById('wardSelect');
  var currentEtag = null;

  var viewHref = 'view.php?id=' + encodeURIComponent(id);
  document.getElementById('backViewBtn').href = viewHref;
  document.getElementById('cancelEditBtn').href = viewHref;

  Promise.all([
    JanApi.get('options/wards'),
    JanApi.get('households/' + encodeURIComponent(id))
  ]).then(function (results) {
    if (results[0].ok && results[0].data && Array.isArray(results[0].data.items)) {
      wardSel.innerHTML = '<option value="">Select ward...</option>' + results[0].data.items.map(function (w) {
        return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc(w.code + ' · ' + w.label) + '</option>';
      }).join('');
    }
    var res = results[1];
    if (!res.ok || !res.data) {
      JanValidate.showAlert(form, res.message || 'Household not found.', 'error');
      return;
    }
    var h = res.data;
    currentEtag = res.etag || ('"' + h.row_version + '"');
    document.getElementById('editHeading').textContent = 'Edit ' + h.household_ref;
    document.getElementById('editSub').textContent = h.label + ' · Updated ' + JanUI.formatDate(h.updated_at);

    form.label.value = h.label || '';
    form.landmark.value = h.landmark || '';
    form.office_note.value = h.office_note || '';
    if (window.jQuery) {
      jQuery(wardSel).val(String(h.ward_id)).trigger('change.select2');
      jQuery(form.verification_status).val(h.verification_status || 'unverified').trigger('change.select2');
    } else {
      wardSel.value = String(h.ward_id);
      form.verification_status.value = h.verification_status || 'unverified';
    }
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!JanValidate.checkForm(form, {
      label: { required: true, label: 'Household Label' },
      ward_id: { required: true, label: 'Ward' }
    })) return;

    btn.disabled = true;
    btn.textContent = 'Saving...';

    JanApi.patch('households/' + encodeURIComponent(id), {
      label: form.label.value.trim(),
      ward_id: parseInt(wardSel.value, 10),
      landmark: form.landmark.value.trim() || null,
      verification_status: form.verification_status.value,
      office_note: form.office_note.value.trim() || null
    }, currentEtag).then(function (res) {
      btn.disabled = false;
      btn.textContent = 'Save Changes';

      if (!res.ok || !res.data) {
        JanValidate.showErrors(form, res.errors, res.message || 'Failed to update household.');
        return;
      }
      JanUI.swalSuccess('Updated', 'Household "' + res.data.household_ref + '" has been updated.').then(function () {
        location.href = viewHref;
      });
    });
  });
});
</script>

