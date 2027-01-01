<?php
$base   = '../../../';
$title  = 'Add Welfare Scheme';
$active = 'schemes';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Welfare Schemes</div>
    <h1>Add Welfare Scheme</h1>
    <p>Define a welfare scheme, its eligibility criteria, department, and required documents.</p>
  </div>
  <div class="row">
    <a class="btn" href="list.php">Back to Schemes</a>
  </div>
</div>

<div class="card">
  <form id="schemeNewForm" class="stack" novalidate>
    <div class="grid-2">
      <label style="grid-column:1/-1">
        <span>Scheme Title <span class="req">*</span></span>
        <input type="text" id="sTitle" maxlength="160" required placeholder="e.g. Senior Citizen Assistance">
      </label>

      <label>
        <span>Service Category <span class="req">*</span></span>
        <select id="sCategory" required>
          <option value="">Loading categories...</option>
        </select>
      </label>

      <label>
        <span>Department</span>
        <select id="sDepartment">
          <option value="">Loading departments...</option>
        </select>
      </label>

      <label>
        <span>Status <span class="req">*</span></span>
        <select id="sStatus">
          <option value="active" selected>Active</option>
          <option value="draft">Draft</option>
          <option value="expired">Expired</option>
          <option value="archived">Archived</option>
        </select>
      </label>

      <label>
        <span>Target Date <span class="req">*</span></span>
        <input type="date" id="sTargetOn" required value="<?= date('Y-m-d') ?>" placeholder="dd-MMM-yyyy">
      </label>

      <label>
        <span>Application Deadline</span>
        <input type="date" id="sDeadlineOn" placeholder="dd-MMM-yyyy">
      </label>

      <label>
        <span>Application Link (HTTPS)</span>
        <input type="url" id="sAppLink" placeholder="https://services.example.gov/scheme">
      </label>

      <label style="grid-column:1/-1">
        <span>Required Documents</span>
        <select id="sDocs" multiple>
        </select>
      </label>

      <label style="grid-column:1/-1">
        <span>Eligibility Criteria</span>
        <textarea id="sEligibility" rows="3" placeholder="Who is eligible for this scheme..."></textarea>
      </label>

      <label style="grid-column:1/-1">
        <span>YouTube Video URL <small class="minor">(optional)</small></span>
        <input type="url" id="sYoutube" placeholder="https://www.youtube.com/watch?v=...">
      </label>

      <label style="grid-column:1/-1">
        <span>Details <span class="req">*</span></span>
        <textarea id="sDetails" rows="4" required placeholder="Describe the scheme benefits and how citizens can apply..."></textarea>
      </label>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn primary" id="saveBtn">Save Scheme</button>
      <a class="btn" href="list.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var catSel = document.getElementById('sCategory');
  var deptSel = document.getElementById('sDepartment');
  var docsSel = document.getElementById('sDocs');
  var saveBtn = document.getElementById('saveBtn');

  Promise.all([
    JanApi.get('masters?kind=service_categories&active=1'),
    JanApi.get('masters?kind=departments&active=1'),
    JanApi.get('masters?kind=required_documents&active=1')
  ]).then(function (results) {
    var cats = (results[0].ok && results[0].data && results[0].data.items) ? results[0].data.items : [];
    var depts = (results[1].ok && results[1].data && results[1].data.items) ? results[1].data.items : [];
    var docs = (results[2].ok && results[2].data && results[2].data.items) ? results[2].data.items : [];

    catSel.innerHTML = '<option value="">Select category...</option>' + cats.map(function (c) {
      return '<option value="' + JanUI.esc(c.label) + '">' + JanUI.esc(c.label) + '</option>';
    }).join('');
    deptSel.innerHTML = '<option value="">Select department (optional)...</option>' + depts.map(function (d) {
      return '<option value="' + JanUI.esc(d.id) + '">' + JanUI.esc(d.label) + '</option>';
    }).join('');
    docsSel.innerHTML = docs.map(function (d) {
      return '<option value="' + JanUI.esc(d.label) + '">' + JanUI.esc(d.label) + '</option>';
    }).join('');

    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#sCategory').select2({ width: '100%', minimumResultsForSearch: 0 });
      jQuery('#sDepartment').select2({ width: '100%', minimumResultsForSearch: 0 });
      jQuery('#sDocs').select2({ width: '100%', placeholder: 'Select required documents...' });
    }
  });

  document.getElementById('schemeNewForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var selectedDocs = [];
    for (var i = 0; i < docsSel.options.length; i++) {
      if (docsSel.options[i].selected) selectedDocs.push(docsSel.options[i].value);
    }

    var payload = {
      title: document.getElementById('sTitle').value.trim(),
      service_category: catSel.value.trim(),
      department_id: deptSel.value ? parseInt(deptSel.value, 10) : null,
      status: document.getElementById('sStatus').value,
      target_on: document.getElementById('sTargetOn').value.trim(),
      deadline_on: document.getElementById('sDeadlineOn').value.trim() || null,
      application_link: document.getElementById('sAppLink').value.trim() || null,
      required_documents: selectedDocs.length ? selectedDocs.join(', ') : null,
      eligibility: document.getElementById('sEligibility').value.trim() || null,
      youtube_url: document.getElementById('sYoutube').value.trim() || null,
      details: document.getElementById('sDetails').value.trim()
    };

    if (!payload.title || !payload.service_category || !payload.target_on || !payload.details) {
      JanUI.swalError('Validation Error', 'Scheme Title, Service Category, Target Date, and Details are required.');
      return;
    }

    saveBtn.disabled = true;
    JanApi.post('schemes', payload).then(function (res) {
      saveBtn.disabled = false;
      if (!res.ok) {
        JanUI.swalError('Create Failed', res.message || 'Unable to save scheme.');
        return;
      }
      JanUI.swalSuccess('Scheme Saved', '"' + payload.title + '" has been created.').then(function () {
        location.href = 'list.php';
      });
    });
  });
});
</script>

