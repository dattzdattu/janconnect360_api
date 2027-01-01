<?php
$base   = '../../../';
$title  = 'Add Master Value';
$active = 'masters';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Configuration · Masters</div>
    <h1>Add Master Value</h1>
    <p>Create a new lookup value for dropdowns across the constituency workspace.</p>
  </div>
  <div class="row">
    <a class="btn" id="backMastersBtn" href="list.php">Back to Masters</a>
  </div>
</div>

<div class="card">
  <form id="masterNewForm" class="stack" novalidate>
    <div class="form-alert" data-form-alert hidden></div>

    <div class="grid-2">
      <label>
        <span>Master Type <span class="req">*</span></span>
        <select name="kind" id="masterTypeSelect" required>
          <option value="">Select master type...</option>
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
          <option value="1" selected>Active</option>
          <option value="0">Inactive</option>
        </select>
      </label>

      <label>
        <span>Name <span class="req">*</span></span>
        <input type="text" name="label" maxlength="120" placeholder="e.g. Street Lights" required>
      </label>

      <label>
        <span>Code <small class="minor">(optional, auto-generated if blank)</small></span>
        <input type="text" name="code" maxlength="64" placeholder="e.g. street_lights">
      </label>
    </div>

    <label>
      <span>Internal Note</span>
      <textarea name="internal_note" maxlength="1000" placeholder="Optional office note..."></textarea>
    </label>

    <div class="row">
      <button type="submit" class="btn primary" id="saveMasterBtn">Save Master Value</button>
      <a class="btn" id="cancelMastersBtn" href="list.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var params = new URLSearchParams(location.search);
  var form = document.getElementById('masterNewForm');
  var btn = document.getElementById('saveMasterBtn');
  var typeSel = document.getElementById('masterTypeSelect');

  var preKind = params.get('kind');
  if (preKind) {
    if (window.jQuery) jQuery(typeSel).val(preKind).trigger('change');
    else typeSel.value = preKind;
    var backHref = 'list.php?kind=' + encodeURIComponent(preKind);
    document.getElementById('backMastersBtn').href = backHref;
    document.getElementById('cancelMastersBtn').href = backHref;
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var ok = JanValidate.checkForm(form, {
      kind: { required: true, label: 'Master Type' },
      label: { required: true, label: 'Name' }
    });
    if (!ok) return;

    btn.disabled = true;
    btn.textContent = 'Saving...';

    var payload = {
      kind: form.kind.value,
      label: form.label.value.trim(),
      active: form.active.value === '1',
      internal_note: form.internal_note.value.trim() || null
    };
    var code = form.code.value.trim();
    if (code) payload.code = code;

    JanApi.post('masters', payload).then(function (res) {
      btn.disabled = false;
      btn.textContent = 'Save Master Value';

      if (!res.ok || !res.data) {
        JanValidate.showErrors(form, res.errors, res.message || 'Unable to save master value.');
        return;
      }
      JanUI.swalSuccess('Saved', 'Master value "' + res.data.label + '" has been created.').then(function () {
        location.href = 'list.php?kind=' + encodeURIComponent(res.data.kind);
      });
    });
  });
});
</script>
