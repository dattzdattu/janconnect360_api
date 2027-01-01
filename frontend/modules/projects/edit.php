<?php
$base   = '../../../';
$title  = 'Edit Development Work';
$active = 'projects';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Office &amp; Field · Development Works</div>
    <h1 id="pageTitle">Edit Development Work</h1>
    <p id="pageSub">Update project details, milestones, budget, and spend.</p>
  </div>
  <div class="row">
    <a class="btn" id="viewBtn" href="list.php">View</a>
    <a class="btn" href="list.php">Back to Development Works</a>
  </div>
</div>

<div class="stack">
  <form id="projectEditForm" class="stack" novalidate>
    <div class="card">
      <h3 class="section-title">1. Work Details</h3>
      <div class="grid-2">
        <label style="grid-column:1/-1">
          <span>Work Title <span class="req">*</span></span>
          <input type="text" id="pTitle" maxlength="160" required>
        </label>

        <label>
          <span>Owning Department <span class="req">*</span></span>
          <select id="pDept" required></select>
        </label>

        <label>
          <span>Ward <span class="req">*</span></span>
          <select id="pWard" required></select>
        </label>

        <label>
          <span>Status <span class="req">*</span></span>
          <select id="pStatus">
            <option value="planned">Planned</option>
            <option value="approved">Approved</option>
            <option value="in_progress">In Progress</option>
            <option value="blocked">Blocked</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </label>

        <label>
          <span>Completion (%)</span>
          <input type="number" id="pPct" min="0" max="100">
        </label>

        <label>
          <span>Current Milestone</span>
          <input type="text" id="pMilestone" maxlength="160">
        </label>

        <label>
          <span>Completion Target <span class="req">*</span></span>
          <input type="date" id="pTarget" required placeholder="dd-MMM-yyyy">
        </label>

        <label style="grid-column:1/-1">
          <span>Details <span class="req">*</span></span>
          <textarea id="pDetails" rows="4" required></textarea>
        </label>
      </div>
    </div>

    <div class="card">
      <h3 class="section-title">2. Funding &amp; Delivery</h3>
      <div class="grid-2">
        <label>
          <span>Funding Source</span>
          <input type="text" id="pFunding" maxlength="160">
        </label>

        <label>
          <span>Approved Budget (INR)</span>
          <input type="number" id="pBudget" min="0" step="1">
        </label>

        <label>
          <span>Recorded Spend (INR)</span>
          <input type="number" id="pSpend" min="0" step="1">
        </label>

        <label>
          <span>Contractor / Implementing Partner</span>
          <input type="text" id="pPartner" maxlength="160">
        </label>

        <label>
          <span>Approval Reference</span>
          <input type="text" id="pRef" maxlength="100">
        </label>

        <label>
          <span>Supporting Document <small class="minor">(optional)</small></span>
          <input type="file" id="pFile" accept=".pdf,image/*,.docx,.xlsx">
          <small class="minor" id="pFileCurrent"></small>
        </label>
      </div>

      <div class="form-actions" style="margin-top:16px">
        <button type="submit" class="btn primary" id="saveBtn">Save Changes</button>
        <a class="btn" href="list.php">Cancel</a>
      </div>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('viewBtn').href = 'view.php?id=' + encodeURIComponent(id);
  var deptSel = document.getElementById('pDept');
  var wardSel = document.getElementById('pWard');
  var saveBtn = document.getElementById('saveBtn');
  var currentVer = '1';

  Promise.all([
    JanApi.get('masters?kind=departments&active=1'),
    JanApi.get('wards'),
    JanApi.get('projects/' + encodeURIComponent(id))
  ]).then(function (results) {
    var depts = (results[0].ok && results[0].data && results[0].data.items) ? results[0].data.items : [];
    var wards = (results[1].ok && results[1].data && results[1].data.items) ? results[1].data.items : [];
    var pRes = results[2];

    deptSel.innerHTML = '<option value="">Select department...</option>' + depts.map(function (d) {
      return '<option value="' + JanUI.esc(d.id) + '">' + JanUI.esc(d.label) + '</option>';
    }).join('');
    wardSel.innerHTML = '<option value="">Select ward...</option>' + wards.map(function (w) {
      return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc((w.ward_code ? w.ward_code + ' · ' : '') + w.ward_name) + '</option>';
    }).join('');

    if (!pRes.ok || !pRes.data) {
      JanUI.swalError('Not Found', pRes.message || 'Development work not found.');
      return;
    }
    var p = pRes.data;
    currentVer = p.row_version || '1';
    document.getElementById('pageTitle').textContent = p.title;
    document.getElementById('pageSub').textContent = (p.department_label || '') + (p.ward_name ? ' · ' + p.ward_name : '');

    document.getElementById('pTitle').value = p.title || '';
    deptSel.value = String(p.department_id || '');
    wardSel.value = String(p.ward_id || '');
    document.getElementById('pStatus').value = p.status || 'planned';
    document.getElementById('pPct').value = p.completion_pct ?? 0;
    document.getElementById('pMilestone').value = p.current_milestone || '';
    document.getElementById('pTarget').value = p.target_on || '';
    if (document.getElementById('pTarget')._flatpickr && p.target_on) {
      document.getElementById('pTarget')._flatpickr.setDate(p.target_on, true);
    }
    document.getElementById('pDetails').value = p.details || '';
    document.getElementById('pFunding').value = p.funding_source || '';
    document.getElementById('pBudget').value = p.approved_budget || '';
    document.getElementById('pSpend').value = p.recorded_spend || '';
    document.getElementById('pPartner').value = p.implementing_partner || '';
    document.getElementById('pRef').value = p.approval_reference || '';
    if (p.file_name) {
      document.getElementById('pFileCurrent').textContent = 'Current file: ' + p.file_name;
    }

    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#pDept').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
      jQuery('#pWard').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
      jQuery('#pStatus').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
    }
  });

  document.getElementById('projectEditForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var payload = {
      title: document.getElementById('pTitle').value.trim(),
      department_id: deptSel.value ? parseInt(deptSel.value, 10) : '',
      ward_id: wardSel.value ? parseInt(wardSel.value, 10) : '',
      status: document.getElementById('pStatus').value,
      completion_pct: parseInt(document.getElementById('pPct').value || '0', 10),
      current_milestone: document.getElementById('pMilestone').value.trim() || null,
      target_on: document.getElementById('pTarget').value.trim(),
      details: document.getElementById('pDetails').value.trim(),
      funding_source: document.getElementById('pFunding').value.trim() || null,
      approved_budget: document.getElementById('pBudget').value.trim() || null,
      recorded_spend: document.getElementById('pSpend').value.trim() || null,
      implementing_partner: document.getElementById('pPartner').value.trim() || null,
      approval_reference: document.getElementById('pRef').value.trim() || null
    };

    if (!payload.title || !payload.department_id || !payload.ward_id || !payload.target_on || !payload.details) {
      JanUI.swalError('Validation Error', 'Work Title, Department, Ward, Completion Target, and Details are required.');
      return;
    }

    saveBtn.disabled = true;
    var fileInput = document.getElementById('pFile');
    var file = fileInput && fileInput.files && fileInput.files[0];
    var uploadPromise = Promise.resolve(null);
    if (file) {
      var fd = new FormData();
      fd.append('file', file);
      fd.append('purpose', 'project_attachment');
      uploadPromise = JanApi.post('files', fd);
    }

    uploadPromise.then(function (uRes) {
      if (uRes && (!uRes.ok || !uRes.data || !uRes.data.id)) {
        saveBtn.disabled = false;
        JanUI.swalError('Upload Failed', (uRes && uRes.message) || 'Unable to upload supporting document.');
        return;
      }
      if (uRes && uRes.data && uRes.data.id) {
        payload.file_id = uRes.data.id;
      }
      JanApi.patch('projects/' + encodeURIComponent(id), payload, '"' + currentVer + '"').then(function (res) {
        saveBtn.disabled = false;
        if (!res.ok) {
          JanUI.swalError('Update Failed', res.message || 'Unable to update development work.');
          return;
        }
        JanUI.swalSuccess('Updated', 'Development work updated.').then(function () {
          location.href = 'view.php?id=' + encodeURIComponent(id);
        });
      });
    });
  });
});
</script>

