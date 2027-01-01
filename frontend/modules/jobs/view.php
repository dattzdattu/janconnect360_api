<?php
$base   = '../../../';
$title  = 'View Job Opportunity';
$active = 'jobs';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Jobs &amp; Livelihoods · Job Opportunity</div>
    <h1 id="pageTitle">Job Opportunity</h1>
    <p id="pageSub">-</p>
  </div>
  <div class="row">
    <a class="btn primary" id="editBtn" href="list.php">Edit Opportunity</a>
    <a class="btn" href="applications.php">All Applications</a>
    <a class="btn" href="list.php">Back to Job Portal</a>
  </div>
</div>

<div class="stack">
  <div class="card">
    <h3 class="section-title">Opportunity Details</h3>
    <div class="grid-2" id="detailGrid">
      <div class="minor">Loading job details...</div>
    </div>
    <div class="detail-item" style="margin-top:14px">
      <span class="detail-label">Job Description</span>
      <div class="detail-val" id="vDesc">-</div>
    </div>
    <div class="detail-item" style="margin-top:14px">
      <span class="detail-label">Requirements</span>
      <div class="detail-val" id="vReq">-</div>
    </div>
  </div>

  <div class="card">
    <h3 class="section-title">Applications for this Opportunity</h3>
    <div id="appsBox" class="minor">Loading applications...</div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('editBtn').href = 'edit.php?id=' + encodeURIComponent(id);

  Promise.all([
    JanApi.get('jobs/' + encodeURIComponent(id)),
    JanApi.get('job-applications?job_id=' + encodeURIComponent(id))
  ]).then(function (results) {
    var jRes = results[0];
    var aRes = results[1];
    var grid = document.getElementById('detailGrid');

    if (!jRes.ok || !jRes.data) {
      grid.innerHTML = '<div class="minor">' + JanUI.esc(jRes.message || 'Job opportunity not found.') + '</div>';
      return;
    }
    var j = jRes.data;
    document.getElementById('pageTitle').textContent = j.title;
    document.getElementById('pageSub').textContent = (j.employer || '') + (j.ward_name ? ' · ' + j.ward_name : '');

    grid.innerHTML =
      '<div class="detail-item"><span class="detail-label">Status</span><div class="detail-val">' + JanUI.pill(j.status) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Employer</span><div class="detail-val">' + JanUI.esc(j.employer || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Employment Type</span><div class="detail-val">' + JanUI.esc(j.employment_type_label || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Ward</span><div class="detail-val">' + JanUI.esc(j.ward_name || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Application Deadline</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(j.deadline_on)) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Openings</span><div class="detail-val">' + JanUI.esc(String(j.openings || 1)) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Pay or Stipend</span><div class="detail-val">' + JanUI.esc(j.pay_information || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Created</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(j.created_at)) + '</div></div>';

    document.getElementById('vDesc').textContent = j.description || '-';
    document.getElementById('vReq').textContent = j.requirements || '-';

    var appsBox = document.getElementById('appsBox');
    var apps = (aRes.ok && aRes.data && Array.isArray(aRes.data.items)) ? aRes.data.items : [];
    if (!apps.length) {
      appsBox.textContent = 'No applications submitted yet.';
    } else {
      appsBox.innerHTML = '<div class="tablewrap"><table class="table"><thead><tr><th>Applicant</th><th>Skills</th><th>Experience</th><th>Status</th><th>Applied</th><th>Actions</th></tr></thead><tbody>' +
        apps.map(function (a) {
          return '<tr>' +
            '<td><a href="../citizens/view.php?id=' + encodeURIComponent(a.resident_id) + '"><strong>' + JanUI.esc(a.applicant_name || '-') + '</strong></a>' +
              '<div class="minor"><code>' + JanUI.esc(a.resident_ref || '') + '</code></div></td>' +
            '<td>' + JanUI.esc(a.relevant_skills || '-') + '</td>' +
            '<td>' + JanUI.esc(a.experience || '-') + '</td>' +
            '<td>' + JanUI.pill(a.status) + '</td>' +
            '<td>' + JanUI.esc(JanUI.formatDate(a.created_at)) + '</td>' +
            '<td><a class="btn small" href="review.php?id=' + encodeURIComponent(a.id) + '">Review</a></td>' +
          '</tr>';
        }).join('') +
        '</tbody></table></div>';
    }
  });
});
</script>

