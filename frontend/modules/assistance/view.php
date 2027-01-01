<?php
$base   = '../../../';
$title  = 'View Scheme Assistance';
$active = 'assistance';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Scheme Assistance</div>
    <h1 id="pageTitle">Scheme Assistance</h1>
    <p id="pageSub">-</p>
  </div>
  <div class="row">
    <a class="btn primary" id="editBtn" href="list.php">Update Assistance</a>
    <a class="btn" id="citizenBtn" href="../citizens/list.php" hidden>View Citizen</a>
    <a class="btn" href="list.php">Back to Scheme Assistance</a>
  </div>
</div>

<div class="stack">
  <div class="card">
    <h3 class="section-title">Assistance Case Details</h3>
    <div class="grid-2" id="detailGrid">
      <div class="minor">Loading assistance case...</div>
    </div>
    <div class="detail-item" style="margin-top:14px">
      <span class="detail-label">Screening, Documents &amp; Follow-up Notes</span>
      <div class="detail-val" id="vNotes">-</div>
    </div>
  </div>

  <div class="card">
    <h3 class="section-title">Scheme Criteria &amp; Document Checklist</h3>
    <div class="grid-2">
      <div class="detail-item"><span class="detail-label">Eligibility</span><div class="detail-val" id="vEligibility">-</div></div>
      <div class="detail-item"><span class="detail-label">Required Documents</span><div class="detail-val" id="vReqDocs">-</div></div>
    </div>
  </div>

  <div class="card">
    <h3 class="section-title">Assistance Timeline</h3>
    <div id="vTimeline" class="minor">Loading timeline...</div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('editBtn').href = 'edit.php?id=' + encodeURIComponent(id);

  JanApi.get('assistance/' + encodeURIComponent(id)).then(function (res) {
    var grid = document.getElementById('detailGrid');
    if (!res.ok || !res.data) {
      grid.innerHTML = '<div class="minor">' + JanUI.esc(res.message || 'Assistance record not found.') + '</div>';
      return;
    }
    var a = res.data;
    document.getElementById('pageTitle').textContent = a.scheme_title || 'Scheme Assistance';
    document.getElementById('pageSub').textContent = (a.resident_name || '') + (a.resident_ref ? ' · ' + a.resident_ref : '');

    var citizenBtn = document.getElementById('citizenBtn');
    if (a.resident_id) {
      citizenBtn.href = '../citizens/view.php?id=' + encodeURIComponent(a.resident_id);
      citizenBtn.hidden = false;
    }

    var citizenLink = '<a href="../citizens/view.php?id=' + encodeURIComponent(a.resident_id) + '">' +
      JanUI.esc((a.resident_name || '-') + (a.resident_ref ? ' (' + a.resident_ref + ')' : '')) + '</a>';

    grid.innerHTML =
      '<div class="detail-item"><span class="detail-label">Scheme</span><div class="detail-val">' + JanUI.esc(a.scheme_title || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Status</span><div class="detail-val">' + JanUI.pill(a.status) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Citizen</span><div class="detail-val">' + citizenLink + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Case Owner</span><div class="detail-val">' + JanUI.esc(a.owner_name || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Intake Channel</span><div class="detail-val">' + JanUI.esc(a.intake_label || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Priority</span><div class="detail-val">' + JanUI.esc(a.priority || 'normal') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Department Reference</span><div class="detail-val">' + JanUI.esc(a.department_reference || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Documents Checked</span><div class="detail-val">' + (a.documents_checked ? 'Yes' : 'No') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Follow-up Deadline</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(a.follow_up_on)) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Benefit Received On</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(a.benefit_on)) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Benefit Amount (INR)</span><div class="detail-val">' + (a.benefit_amount ? '₹' + JanUI.esc(a.benefit_amount) : '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Created</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(a.created_at)) + '</div></div>';

    document.getElementById('vNotes').textContent = a.notes || '-';
    document.getElementById('vEligibility').textContent = a.scheme_eligibility || '-';
    document.getElementById('vReqDocs').textContent = a.scheme_required_documents || '-';

    var tlBox = document.getElementById('vTimeline');
    var tl = Array.isArray(a.timeline) ? a.timeline : [];
    if (!tl.length) {
      tlBox.textContent = 'No stage updates recorded yet.';
    } else {
      tlBox.innerHTML = '<div class="tablewrap"><table class="table"><thead><tr><th>Date</th><th>Action</th><th>Stage / Details</th><th>By</th></tr></thead><tbody>' +
        tl.map(function (ev) {
          var det = ev.detail || {};
          var desc = ev.action === 'assistance.create'
            ? 'Initial screening recorded'
            : ((det.from ? det.from.replace(/_/g, ' ') : '-') + ' → ' + (det.to ? det.to.replace(/_/g, ' ') : '-'));
          return '<tr>' +
            '<td>' + JanUI.esc(JanUI.formatDate(ev.created_at)) + '</td>' +
            '<td><code>' + JanUI.esc(ev.action) + '</code></td>' +
            '<td>' + JanUI.esc(desc) + '</td>' +
            '<td>' + JanUI.esc(ev.actor_name || 'System') + '</td>' +
          '</tr>';
        }).join('') +
        '</tbody></table></div>';
    }
  });
});
</script>

