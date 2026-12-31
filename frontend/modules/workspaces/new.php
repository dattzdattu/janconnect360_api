<?php
$base   = '../../../';
$title  = 'Add Constituency';
$active = 'workspaces';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Administration · Constituencies</div>
    <h1>Add Constituency</h1>
    <p>Provision a private constituency workspace for an MLA office.</p>
  </div>
  <div class="row">
    <a class="btn" href="list.php">Back to Constituencies</a>
  </div>
</div>

<div class="card">
  <form id="newWorkspaceForm" class="stack" novalidate>
    <div class="grid-2">
      <label>
        <span>Constituency Office Name <span class="req">*</span></span>
        <input type="text" id="wName" required placeholder="e.g. Tivim Constituency Office">
      </label>
      <label>
        <span>Workspace Slug <span class="req">*</span></span>
        <input type="text" id="wSlug" required placeholder="e.g. tivim-office">
      </label>

      <label>
        <span>Assembly Name <span class="req">*</span></span>
        <input type="text" id="wAsmName" required placeholder="e.g. Tivim">
      </label>
      <label>
        <span>Assembly Code <span class="req">*</span></span>
        <input type="text" id="wAsmCode" required placeholder="e.g. GA-04">
      </label>

      <label>
        <span>State <span class="req">*</span></span>
        <input type="text" id="wState" required value="Goa" placeholder="e.g. Goa">
      </label>
      <label>
        <span>District <span class="req">*</span></span>
        <input type="text" id="wDistrict" required placeholder="e.g. North Goa">
      </label>

      <label>
        <span>Local Body <span class="req">*</span></span>
        <input type="text" id="wLocalBody" required placeholder="e.g. Village Panchayats of Tivim">
      </label>
      <label>
        <span>Representative (MLA) Name <span class="req">*</span></span>
        <input type="text" id="wRepName" required placeholder="e.g. Nilkanth Halarnkar">
      </label>

      <label>
        <span>Target Wards</span>
        <input type="number" id="wWardTarget" min="1" value="1">
      </label>
      <label>
        <span>Target Polling Stations</span>
        <input type="number" id="wBoothTarget" min="1" value="1">
      </label>

      <label>
        <span>Default Language</span>
        <select id="wLocale">
          <option value="en">English</option>
          <option value="hi">Hindi</option>
          <option value="mr">Marathi</option>
          <option value="kok">Konkani</option>
          <option value="kn">Kannada</option>
          <option value="tcy">Tulu</option>
        </select>
      </label>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn primary" id="saveBtn">Create Constituency</button>
      <a class="btn" href="list.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var nameInput = document.getElementById('wName');
  var slugInput = document.getElementById('wSlug');
  var asmInput  = document.getElementById('wAsmName');
  var slugEdited = false;

  slugInput.addEventListener('input', function () { slugEdited = true; });
  nameInput.addEventListener('input', function () {
    if (!slugEdited) {
      slugInput.value = nameInput.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    }
    if (!asmInput.value.trim()) {
      asmInput.placeholder = 'e.g. ' + (nameInput.value.split(' ')[0] || 'Tivim');
    }
  });

  var form = document.getElementById('newWorkspaceForm');
  var saveBtn = document.getElementById('saveBtn');

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var payload = {
      name: document.getElementById('wName').value.trim(),
      slug: document.getElementById('wSlug').value.trim().toLowerCase(),
      assembly_name: document.getElementById('wAsmName').value.trim(),
      assembly_code: document.getElementById('wAsmCode').value.trim(),
      state_name: document.getElementById('wState').value.trim(),
      district_name: document.getElementById('wDistrict').value.trim(),
      local_body: document.getElementById('wLocalBody').value.trim(),
      representative_name: document.getElementById('wRepName').value.trim(),
      ward_target: parseInt(document.getElementById('wWardTarget').value || '1', 10),
      polling_part_target: parseInt(document.getElementById('wBoothTarget').value || '1', 10),
      default_locale: document.getElementById('wLocale').value || 'en'
    };

    if (!payload.name || !payload.slug || !payload.assembly_name || !payload.assembly_code || !payload.state_name || !payload.district_name || !payload.local_body || !payload.representative_name) {
      JanUI.swalError('Validation Error', 'Please fill in all required constituency fields.');
      return;
    }

    saveBtn.disabled = true;
    JanApi.post('platform/workspaces', payload).then(function (res) {
      saveBtn.disabled = false;
      if (!res.ok) {
        JanUI.swalError('Create Failed', res.message || 'Unable to create constituency.');
        return;
      }
      JanUI.swalSuccess('Constituency Created', '"' + payload.name + '" has been provisioned.').then(function () {
        location.href = 'list.php';
      });
    });
  });
});
</script>
