<?php
$base   = '../../../';
$title  = 'View Welfare Scheme';
$active = 'schemes';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Welfare Scheme</div>
    <h1 id="pageTitle">Welfare Scheme</h1>
    <p id="pageSub">-</p>
  </div>
  <div class="row">
    <a class="btn primary" id="editBtn" href="list.php">Edit</a>
    <a class="btn" href="list.php">Back to Schemes</a>
  </div>
</div>

<div class="card">
  <div class="grid-2" id="detailGrid">
    <div class="minor">Loading scheme details...</div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('editBtn').href = 'edit.php?id=' + encodeURIComponent(id);

  JanApi.get('schemes/' + encodeURIComponent(id)).then(function (res) {
    var grid = document.getElementById('detailGrid');
    if (!res.ok || !res.data) {
      grid.innerHTML = '<div class="minor">' + JanUI.esc(res.message || 'Scheme not found.') + '</div>';
      return;
    }
    var s = res.data;
    document.getElementById('pageTitle').textContent = s.title;
    document.getElementById('pageSub').textContent = s.service_category || '';

    var linkHtml = s.application_link
      ? '<a href="' + JanUI.esc(s.application_link) + '" target="_blank" rel="noopener">' + JanUI.esc(s.application_link) + '</a>'
      : '-';

    grid.innerHTML =
      '<div class="detail-item"><span class="detail-label">Scheme Title</span><div class="detail-val">' + JanUI.esc(s.title) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Status</span><div class="detail-val">' + JanUI.pill(s.status) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Service Category</span><div class="detail-val">' + JanUI.esc(s.service_category || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Department</span><div class="detail-val">' + JanUI.esc(s.department_name || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Target Date</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(s.target_on)) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Application Deadline</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(s.deadline_on)) + '</div></div>' +
      '<div class="detail-item" style="grid-column:1/-1"><span class="detail-label">Required Documents</span><div class="detail-val">' + JanUI.esc(s.required_documents || '-') + '</div></div>' +
      '<div class="detail-item" style="grid-column:1/-1"><span class="detail-label">Eligibility Criteria</span><div class="detail-val">' + JanUI.esc(s.eligibility || '-') + '</div></div>' +
      '<div class="detail-item" style="grid-column:1/-1"><span class="detail-label">Application Link</span><div class="detail-val">' + linkHtml + '</div></div>' +
      '<div class="detail-item" style="grid-column:1/-1"><span class="detail-label">Details</span><div class="detail-val">' + JanUI.esc(s.details || '-') + '</div></div>';
  });
});
</script>

