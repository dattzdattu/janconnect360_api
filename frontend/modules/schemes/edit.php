<?php
$base   = '../../../';
$title  = 'Edit Welfare Scheme';
$active = 'schemes';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Welfare Schemes</div>
    <h1 id="pageTitle">Edit Welfare Scheme</h1>
    <p id="pageSub">Update scheme criteria, department, and required documents.</p>
  </div>
  <div class="row">
    <a class="btn" id="viewBtn" href="list.php">View</a>
    <a class="btn" href="list.php">Back to Schemes</a>
  </div>
</div>

<div class="card">
  <form id="schemeEditForm" class="stack" novalidate>
    <div class="grid-2">
      <label style="grid-column:1/-1">
        <span>Scheme Title <span class="req">*</span></span>
        <input type="text" id="sTitle" maxlength="160" required>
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
          <option value="active">Active</option>
          <option value="draft">Draft</option>
          <option value="expired">Expired</option>
          <option value="archived">Archived</option>
        </select>
      </label>

      <label>
        <span>Target Date <span class="req">*</span></span>
        <input type="date" id="sTargetOn" required placeholder="dd-MMM-yyyy">
      </label>

      <label>
        <span>Application Deadline</span>
        <input type="date" id="sDeadlineOn" placeholder="dd-MMM-yyyy">
      </label>

      <label>
        <span>Application Link (HTTPS)</span>
        <input type="url" id="sAppLink">
      </label>

      <label style="grid-column:1/-1">
        <span>Required Documents</span>
        <select id="sDocs" multiple></select>
      </label>

      <label style="grid-column:1/-1">
        <span>Eligibility Criteria</span>
        <textarea id="sEligibility" rows="3"></textarea>
      </label>

      <label style="grid-column:1/-1">
        <span>YouTube Video URL <small class="minor">(optional)</small></span>
        <input type="url" id="sYoutube">
      </label>

      <label style="grid-column:1/-1">
        <span>Details <span class="req">*</span></span>
        <textarea id="sDetails" rows="4" required></textarea>
      </label>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn primary" id="saveBtn">Save Changes</button>
      <a class="btn" href="list.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('viewBtn').href = 'view.php?id=' + encodeURIComponent(id);
  var catSel = document.getElementById('sCategory');
  var deptSel = document.getElementById('sDepartment');
  var docsSel = document.getElementById('sDocs');
  var saveBtn = document.getElementById('saveBtn');
  var currentVer = '1';

  Promise.all([
    JanApi.get('masters?kind=service_categories&active=1'),
    JanApi.get('masters?kind=departments&active=1'),
    JanApi.get('masters?kind=required_documents&active=1'),
    JanApi.get('schemes/' + encodeURIComponent(id))
  ]).then(function (results) {
    var cats = (results[0].ok && results[0].data && results[0].data.items) ? results[0].data.items : [];
    var depts = (results[1].ok && results[1].data && results[1].data.items) ? results[1].data.items : [];
    var docs = (results[2].ok && results[2].data && results[2].data.items) ? results[2].data.items : [];
    var sRes = results[3];

    catSel.innerHTML = '<option value="">Select category...</option>' + cats.map(function (c) {
      return '<option value="' + JanUI.esc(c.label) + '">' + JanUI.esc(c.label) + '</option>';
    }).join('');
    deptSel.innerHTML = '<option value="">Select department (optional)...</option>' + depts.map(function (d) {
      return '<option value="' + JanUI.esc(d.id) + '">' + JanUI.esc(d.label) + '</option>';
    }).join('');
    docsSel.innerHTML = docs.map(function (d) {
      return '<option value="' + JanUI.esc(d.label) + '">' + JanUI.esc(d.label) + '</option>';
    }).join('');

    if (!sRes.ok || !sRes.data) {
      JanUI.swalError('Not Found', sRes.message || 'Scheme not found.');
      return;
    }
    var s = sRes.data;
    currentVer = s.row_version || '1';
    document.getElementById('pageTitle').textContent = s.title;
    document.getElementById('pageSub').textContent = s.service_category || '';

    document.getElementById('sTitle').value = s.title || '';
    document.getElementById('sTargetOn').value = s.target_on || '';
    if (document.getElementById('sTargetOn')._flatpickr && s.target_on) {
      document.getElementById('sTargetOn')._flatpickr.setDate(s.target_on, true);
    }
    document.getElementById('sDeadlineOn').value = s.deadline_on || '';
    if (document.getElementById('sDeadlineOn')._flatpickr && s.deadline_on) {
      document.getElementById('sDeadlineOn')._flatpickr.setDate(s.deadline_on, true);
    }
    document.getElementById('sAppLink').value = s.application_link || '';
    document.getElementById('sEligibility').value = s.eligibility || '';
    document.getElementById('sYoutube').value = s.youtube_url || '';
    document.getElementById('sDetails').value = s.details || '';

    catSel.value = s.service_category || '';
    deptSel.value = s.department_id ? String(s.department_id) : '';
    document.getElementById('sStatus').value = s.status || 'active';

    var existingDocs = (s.required_documents || '').split(',').map(function (x) { return x.trim(); }).filter(Boolean);
    for (var i = 0; i < docsSel.options.length; i++) {
      if (existingDocs.indexOf(docsSel.options[i].value) !== -1) {
        docsSel.options[i].selected = true;
      }
    }

    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#sCategory').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
      jQuery('#sDepartment').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
      jQuery('#sStatus').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
      jQuery('#sDocs').select2({ width: '100%', placeholder: 'Select required documents...' }).trigger('change');
    }
  });

  document.getElementById('schemeEditForm').addEventListener('submit', function (e) {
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
    JanApi.patch('schemes/' + encodeURIComponent(id), payload, '"' + currentVer + '"').then(function (res) {
      saveBtn.disabled = false;
      if (!res.ok) {
        JanUI.swalError('Update Failed', res.message || 'Unable to update scheme.');
        return;
      }
      JanUI.swalSuccess('Scheme Updated', '"' + payload.title + '" has been updated.').then(function () {
        location.href = 'view.php?id=' + encodeURIComponent(id);
      });
    });
  });
});
</script>

