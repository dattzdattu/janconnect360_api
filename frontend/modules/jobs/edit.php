<?php
$base   = '../../../';
$title  = 'Edit Job Opportunity';
$active = 'jobs';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Jobs &amp; Livelihoods · Job Portal</div>
    <h1 id="pageTitle">Edit Job Opportunity</h1>
    <p id="pageSub">Update job posting details, deadline, openings, and status.</p>
  </div>
  <div class="row">
    <a class="btn" id="viewBtn" href="list.php">View</a>
    <a class="btn" href="list.php">Back to Job Portal</a>
  </div>
</div>

<div class="card">
  <form id="jobEditForm" class="stack" novalidate>
    <div class="grid-2">
      <label style="grid-column:1/-1">
        <span>Job Title <span class="req">*</span></span>
        <input type="text" id="jTitle" maxlength="160" required>
      </label>

      <label>
        <span>Employer or Organiser <span class="req">*</span></span>
        <input type="text" id="jEmployer" maxlength="160" required>
      </label>

      <label>
        <span>Employment Type <span class="req">*</span></span>
        <select id="jType" required></select>
      </label>

      <label>
        <span>Ward <span class="req">*</span></span>
        <select id="jWard" required></select>
      </label>

      <label>
        <span>Application Deadline <span class="req">*</span></span>
        <input type="date" id="jDeadline" required placeholder="dd-MMM-yyyy">
      </label>

      <label>
        <span>Number of Openings <span class="req">*</span></span>
        <input type="number" id="jOpenings" min="1" max="5000" required>
      </label>

      <label>
        <span>Pay or Stipend Information <small class="minor">(optional)</small></span>
        <input type="text" id="jPay" maxlength="200">
      </label>

      <label>
        <span>Status</span>
        <select id="jStatus">
          <option value="published">Published</option>
          <option value="draft">Draft</option>
          <option value="closed">Closed</option>
          <option value="archived">Archived</option>
        </select>
      </label>

      <label style="grid-column:1/-1">
        <span>Job Description <span class="req">*</span></span>
        <textarea id="jDesc" rows="4" required></textarea>
      </label>

      <label style="grid-column:1/-1">
        <span>Requirements <span class="req">*</span></span>
        <textarea id="jReq" rows="3" required></textarea>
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
  var typeSel = document.getElementById('jType');
  var wardSel = document.getElementById('jWard');
  var saveBtn = document.getElementById('saveBtn');
  var currentVer = '1';

  Promise.all([
    JanApi.get('masters?kind=employment_types&active=1'),
    JanApi.get('wards'),
    JanApi.get('jobs/' + encodeURIComponent(id))
  ]).then(function (results) {
    var types = (results[0].ok && results[0].data && results[0].data.items) ? results[0].data.items : [];
    var wards = (results[1].ok && results[1].data && results[1].data.items) ? results[1].data.items : [];
    var jRes = results[2];

    typeSel.innerHTML = '<option value="">Select employment type...</option>' + types.map(function (t) {
      return '<option value="' + JanUI.esc(t.id) + '">' + JanUI.esc(t.label) + '</option>';
    }).join('');
    wardSel.innerHTML = '<option value="">Select ward...</option>' + wards.map(function (w) {
      return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc((w.ward_code ? w.ward_code + ' · ' : '') + w.ward_name) + '</option>';
    }).join('');

    if (!jRes.ok || !jRes.data) {
      JanUI.swalError('Not Found', jRes.message || 'Job opportunity not found.');
      return;
    }
    var j = jRes.data;
    currentVer = j.row_version || '1';
    document.getElementById('pageTitle').textContent = j.title;
    document.getElementById('pageSub').textContent = (j.employer || '') + (j.ward_name ? ' · ' + j.ward_name : '');

    document.getElementById('jTitle').value = j.title || '';
    document.getElementById('jEmployer').value = j.employer || '';
    typeSel.value = String(j.employment_type_id || '');
    wardSel.value = String(j.ward_id || '');
    document.getElementById('jDeadline').value = j.deadline_on || '';
    if (document.getElementById('jDeadline')._flatpickr && j.deadline_on) {
      document.getElementById('jDeadline')._flatpickr.setDate(j.deadline_on, true);
    }
    document.getElementById('jOpenings').value = j.openings || 1;
    document.getElementById('jPay').value = j.pay_information || '';
    document.getElementById('jStatus').value = j.status || 'draft';
    document.getElementById('jDesc').value = j.description || '';
    document.getElementById('jReq').value = j.requirements || '';

    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#jType').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
      jQuery('#jWard').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
      jQuery('#jStatus').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
    }
  });

  document.getElementById('jobEditForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var payload = {
      title: document.getElementById('jTitle').value.trim(),
      employer: document.getElementById('jEmployer').value.trim(),
      employment_type_id: typeSel.value ? parseInt(typeSel.value, 10) : '',
      ward_id: wardSel.value ? parseInt(wardSel.value, 10) : '',
      deadline_on: document.getElementById('jDeadline').value.trim(),
      openings: parseInt(document.getElementById('jOpenings').value || '1', 10),
      pay_information: document.getElementById('jPay').value.trim() || null,
      status: document.getElementById('jStatus').value,
      description: document.getElementById('jDesc').value.trim(),
      requirements: document.getElementById('jReq').value.trim()
    };

    if (!payload.title || !payload.employer || !payload.employment_type_id || !payload.ward_id || !payload.deadline_on || !payload.description || !payload.requirements) {
      JanUI.swalError('Validation Error', 'Please complete all required job opportunity fields.');
      return;
    }

    saveBtn.disabled = true;
    JanApi.patch('jobs/' + encodeURIComponent(id), payload, '"' + currentVer + '"').then(function (res) {
      saveBtn.disabled = false;
      if (!res.ok) {
        JanUI.swalError('Update Failed', res.message || 'Unable to update job opportunity.');
        return;
      }
      JanUI.swalSuccess('Updated', 'Job opportunity updated.').then(function () {
        location.href = 'view.php?id=' + encodeURIComponent(id);
      });
    });
  });
});
</script>

