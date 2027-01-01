<?php
$base   = '../../../';
$title  = 'Record Development Progress';
$active = 'projects';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Office &amp; Field · Development Progress</div>
    <h1 id="pageTitle">Record Development Progress</h1>
    <p id="pageSub">Log physical progress, milestone, spend to date, and inspection evidence.</p>
  </div>
  <div class="row">
    <a class="btn" id="backWorkBtn" href="list.php">Back to Work</a>
  </div>
</div>

<div class="stack">
  <form id="progressForm" class="stack" novalidate>
    <div class="card">
      <h3 class="section-title">1. Progress &amp; Inspection Details</h3>
      <div class="grid-2">
        <label>
          <span>Inspection Date <span class="req">*</span></span>
          <input type="date" id="prDate" required value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" placeholder="dd-MMM-yyyy">
        </label>

        <label>
          <span>Physical Progress (%) <span class="req">*</span></span>
          <input type="number" id="prPct" min="0" max="100" required value="0">
        </label>

        <label>
          <span>Work Status <span class="req">*</span></span>
          <select id="prStatus">
            <option value="planned">Planned</option>
            <option value="approved">Approved</option>
            <option value="in_progress" selected>In Progress</option>
            <option value="blocked">Blocked</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </label>

        <label>
          <span>Issue Severity</span>
          <select id="prSeverity">
            <option value="none" selected>None</option>
            <option value="low">Low</option>
            <option value="medium">Medium</option>
            <option value="high">High</option>
          </select>
        </label>

        <label>
          <span>Milestone Reached</span>
          <input type="text" id="prMilestone" maxlength="160" placeholder="e.g. Trenching & pipe laying completed">
        </label>

        <label>
          <span>Next Milestone</span>
          <input type="text" id="prNextMilestone" maxlength="160" placeholder="e.g. Pressure testing">
        </label>

        <label>
          <span>Next Milestone Target</span>
          <input type="date" id="prNextTarget" placeholder="dd-MMM-yyyy">
        </label>

        <label>
          <span>Spend to Date (INR)</span>
          <input type="number" id="prSpend" min="0" step="1" placeholder="e.g. 450000">
        </label>

        <label>
          <span>Inspection / Dept Reference</span>
          <input type="text" id="prRef" maxlength="100" placeholder="Optional inspection memo or dept ref">
        </label>

        <label>
          <span>Supporting Evidence Document <small class="minor">(optional)</small></span>
          <input type="file" id="prFile" accept=".pdf,image/*,.docx,.xlsx">
        </label>

        <label style="grid-column:1/-1">
          <span>Progress Evidence or Blockers <span class="req">*</span></span>
          <textarea id="prNote" rows="4" required placeholder="Describe site inspection observations, work completed, or blockers..."></textarea>
        </label>
      </div>
    </div>

    <div class="card">
      <h3 class="section-title">2. Public Progress Summary</h3>
      <div class="stack">
        <label>
          <span>Public Summary <small class="minor">(optional)</small></span>
          <textarea id="prPublic" rows="2" maxlength="2000" placeholder="Short citizen-friendly summary if publishing this update..."></textarea>
        </label>

        <label class="check-row">
          <input type="checkbox" id="prPublish">
          <span>Publish public progress summary</span>
        </label>
      </div>

      <div class="form-actions" style="margin-top:16px">
        <button type="submit" class="btn primary" id="saveBtn">Save Progress</button>
        <a class="btn" id="cancelBtn" href="list.php">Cancel</a>
      </div>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('backWorkBtn').href = 'view.php?id=' + encodeURIComponent(id);
  document.getElementById('cancelBtn').href = 'view.php?id=' + encodeURIComponent(id);
  var saveBtn = document.getElementById('saveBtn');
  var statusSel = document.getElementById('prStatus');
  var pctInput = document.getElementById('prPct');

  function syncCompletedPct() {
    if (statusSel.value === 'completed' && parseInt(pctInput.value || '0', 10) < 100) {
      pctInput.value = '100';
    }
  }
  if (window.jQuery) jQuery(statusSel).on('change', syncCompletedPct);
  else statusSel.addEventListener('change', syncCompletedPct);

  JanApi.get('projects/' + encodeURIComponent(id)).then(function (res) {
    if (!res.ok || !res.data) return;
    var p = res.data;
    document.getElementById('pageTitle').textContent = 'Record Progress · ' + p.title;
    document.getElementById('pageSub').textContent = (p.department_label || '') + (p.ward_name ? ' · ' + p.ward_name : '');
    pctInput.value = p.completion_pct ?? 0;
    statusSel.value = p.status || 'in_progress';
    if (p.current_milestone) document.getElementById('prMilestone').value = p.current_milestone;
    if (p.recorded_spend) document.getElementById('prSpend').value = p.recorded_spend;
    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#prStatus').trigger('change');
    }
  });

  document.getElementById('progressForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var payload = {
      inspection_on: document.getElementById('prDate').value.trim(),
      completion_pct: parseInt(pctInput.value || '0', 10),
      status: statusSel.value,
      issue_severity: document.getElementById('prSeverity').value,
      milestone_reached: document.getElementById('prMilestone').value.trim() || null,
      next_milestone: document.getElementById('prNextMilestone').value.trim() || null,
      next_target_on: document.getElementById('prNextTarget').value.trim() || null,
      spend_to_date: document.getElementById('prSpend').value.trim() || null,
      inspection_reference: document.getElementById('prRef').value.trim() || null,
      evidence_note: document.getElementById('prNote').value.trim(),
      public_summary: document.getElementById('prPublic').value.trim() || null,
      publish: document.getElementById('prPublish').checked
    };

    if (!payload.inspection_on || !payload.evidence_note) {
      JanUI.swalError('Validation Error', 'Inspection Date and Progress Evidence Note are required.');
      return;
    }

    saveBtn.disabled = true;
    var fileInput = document.getElementById('prFile');
    var file = fileInput && fileInput.files && fileInput.files[0];
    var uploadPromise = Promise.resolve(null);
    if (file) {
      var fd = new FormData();
      fd.append('file', file);
      fd.append('purpose', 'project_progress_evidence');
      uploadPromise = JanApi.post('files', fd);
    }

    uploadPromise.then(function (uRes) {
      if (uRes && (!uRes.ok || !uRes.data || !uRes.data.id)) {
        saveBtn.disabled = false;
        JanUI.swalError('Upload Failed', (uRes && uRes.message) || 'Unable to upload evidence document.');
        return;
      }
      if (uRes && uRes.data && uRes.data.id) {
        payload.file_id = uRes.data.id;
      }
      JanApi.post('projects/' + encodeURIComponent(id) + '/progress', payload).then(function (res) {
        saveBtn.disabled = false;
        if (!res.ok) {
          JanUI.swalError('Save Failed', res.message || 'Unable to save progress update.');
          return;
        }
        JanUI.swalSuccess('Progress Saved', 'Development progress has been recorded.').then(function () {
          location.href = 'view.php?id=' + encodeURIComponent(id);
        });
      });
    });
  });
});
</script>
