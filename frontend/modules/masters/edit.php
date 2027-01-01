<?php
$base   = '../../../';
$title  = 'Edit Master Value';
$active = 'masters';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Configuration · Masters</div>
    <h1 id="editHeading">Edit Master Value</h1>
    <p id="editSub">Update master value details.</p>
  </div>
  <div class="row">
    <a class="btn" id="backMastersBtn" href="list.php">Back to Masters</a>
  </div>
</div>

<div class="card">
  <form id="masterEditForm" class="stack" novalidate>
    <div class="form-alert" data-form-alert hidden></div>

    <div class="grid-2">
      <label>
        <span>Master Type</span>
        <select name="kind" id="editTypeSelect" disabled>
          <option value="case_categories">Case Categories</option>
          <option value="departments">Departments</option>
          <option value="intake_channels">Intake Channels</option>
          <option value="employment_types">Employment Types</option>
          <option value="industries">Industries</option>
          <option value="skills">Skills</option>
          <option value="task_types">Task Types</option>
          <option value="programme_categories">Programme Categories</option>
          <option value="work_situations">Work Situations</option>
          <option value="donor_contact_channels">Donor Contact Channels</option>
          <option value="service_categories">Service Categories</option>
          <option value="required_documents">Required Documents</option>
        </select>
      </label>

      <label>
        <span>Status <span class="req">*</span></span>
        <select name="active" required>
          <option value="1">Active</option>
          <option value="0">Inactive</option>
        </select>
      </label>

      <label>
        <span>Name <span class="req">*</span></span>
        <input type="text" name="label" maxlength="120" required>
      </label>

      <label>
        <span>Code</span>
        <input type="text" name="code" disabled>
      </label>
    </div>

    <label>
      <span>Internal Note</span>
      <textarea name="internal_note" maxlength="1000"></textarea>
    </label>

    <div class="row">
      <button type="submit" class="btn primary" id="updateMasterBtn">Save Changes</button>
      <a class="btn" id="cancelMastersBtn" href="list.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var params = new URLSearchParams(location.search);
  var id = params.get('id');
  var form = document.getElementById('masterEditForm');
  var updateBtn = document.getElementById('updateMasterBtn');
  var currentEtag = null;
  var currentKind = '';

  if (!id) {
    location.href = 'list.php';
    return;
  }

  function loadMaster() {
    JanApi.get('masters/' + encodeURIComponent(id)).then(function (res) {
      if (!res.ok || !res.data) {
        JanValidate.showAlert(form, res.message || 'Master record not found.', 'error');
        return;
      }
      var m = res.data;
      currentKind = m.kind;
      currentEtag = res.etag || ('"' + m.row_version + '"');
      document.getElementById('editHeading').textContent = m.label;
      document.getElementById('editSub').textContent = m.kind.replace(/_/g, ' ') + ' · Updated ' + JanUI.formatDate(m.updated_at);

      var backHref = 'list.php?kind=' + encodeURIComponent(m.kind);
      document.getElementById('backMastersBtn').href = backHref;
      document.getElementById('cancelMastersBtn').href = backHref;

      form.code.value = m.code;
      form.label.value = m.label;
      form.internal_note.value = m.internal_note || '';
      if (window.jQuery) {
        jQuery(form.kind).val(m.kind).trigger('change');
        jQuery(form.active).val(m.active ? '1' : '0').trigger('change');
      } else {
        form.kind.value = m.kind;
        form.active.value = m.active ? '1' : '0';
      }
    });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!JanValidate.checkForm(form, { label: { required: true, label: 'Name' } })) return;

    updateBtn.disabled = true;
    updateBtn.textContent = 'Saving...';

    JanApi.patch('masters/' + encodeURIComponent(id), {
      label: form.label.value.trim(),
      active: form.active.value === '1',
      internal_note: form.internal_note.value.trim() || null
    }, currentEtag).then(function (res) {
      updateBtn.disabled = false;
      updateBtn.textContent = 'Save Changes';

      if (!res.ok || !res.data) {
        JanValidate.showErrors(form, res.errors, res.message || 'Failed to update master.');
        return;
      }
      currentEtag = res.etag || ('"' + res.data.row_version + '"');
      JanUI.swalSuccess('Updated', 'Master value "' + res.data.label + '" has been updated.').then(function () {
        location.href = 'list.php?kind=' + encodeURIComponent(currentKind || res.data.kind);
      });
    });
  });

  loadMaster();
});
</script>
