<?php
$base   = '../../../';
$title  = 'Review Job Application';
$active = 'jobs';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Jobs &amp; Livelihoods · Job Application</div>
    <h1 id="pageTitle">Review Job Application</h1>
    <p id="pageSub">-</p>
  </div>
  <div class="row">
    <a class="btn" href="applications.php">Back to Applications</a>
  </div>
</div>

<div class="stack">
  <div class="card">
    <h3 class="section-title">1. Applicant Details</h3>
    <div class="grid-2" id="detailGrid">
      <div class="minor">Loading application...</div>
    </div>
    <div class="detail-item" style="margin-top:14px">
      <span class="detail-label">Application Note</span>
      <div class="detail-val" id="vNote">-</div>
    </div>
  </div>

  <div class="card">
    <h3 class="section-title">2. Office Review</h3>
    <form id="reviewForm" class="stack" novalidate>
      <div class="grid-2">
        <label>
          <span>Application Status <span class="req">*</span></span>
          <select id="rStatus">
            <option value="submitted">Submitted</option>
            <option value="under_review">Under Review</option>
            <option value="shortlisted">Shortlisted</option>
            <option value="selected">Selected</option>
            <option value="declined">Declined</option>
          </select>
        </label>

        <label>
          <span>Reviewer</span>
          <select id="rReviewer">
            <option value="">Select reviewer...</option>
          </select>
        </label>

        <label style="grid-column:1/-1">
          <span>Update for the Applicant</span>
          <textarea id="rNote" rows="3" maxlength="2000" placeholder="Shortlist notes, interview schedule, or feedback..."></textarea>
        </label>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn primary" id="saveBtn">Save Review</button>
        <a class="btn" href="applications.php">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'applications.php'; return; }

  var statusSel = document.getElementById('rStatus');
  var revSel = document.getElementById('rReviewer');
  var saveBtn = document.getElementById('saveBtn');
  var currentVer = '1';

  function downloadResume(fileId, fileName) {
    jQuery.ajax({
      url: '<?= $base ?>api/v1/files/' + encodeURIComponent(fileId) + '/download',
      method: 'GET',
      headers: { 'Authorization': 'Bearer ' + JanAuth.getToken() },
      xhrFields: { responseType: 'blob' },
      success: function (blob) {
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = fileName || ('resume-' + fileId);
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
      },
      error: function () {
        JanUI.swalError('Download Failed', 'Unable to download resume.');
      }
    });
  }

  Promise.all([
    JanApi.get('job-applications/' + encodeURIComponent(id)),
    JanApi.get('users')
  ]).then(function (results) {
    var aRes = results[0];
    var users = (results[1].ok && results[1].data && results[1].data.items) ? results[1].data.items : [];

    revSel.innerHTML = '<option value="">Select reviewer...</option>' + users.map(function (u) {
      return '<option value="' + JanUI.esc(u.id) + '">' + JanUI.esc(u.display_name + ' (' + u.email + ')') + '</option>';
    }).join('');

    var grid = document.getElementById('detailGrid');
    if (!aRes.ok || !aRes.data) {
      grid.innerHTML = '<div class="minor">' + JanUI.esc(aRes.message || 'Application not found.') + '</div>';
      return;
    }
    var a = aRes.data;
    currentVer = a.row_version || '1';
    document.getElementById('pageTitle').textContent = a.job_title || 'Review Application';
    document.getElementById('pageSub').textContent = (a.applicant_name || '') + (a.resident_ref ? ' · ' + a.resident_ref : '');

    var citizenHtml = '<a href="../citizens/view.php?id=' + encodeURIComponent(a.resident_id) + '">' +
      JanUI.esc((a.applicant_name || '-') + (a.resident_ref ? ' (' + a.resident_ref + ')' : '')) + '</a>';
    var resumeHtml = a.resume_file_id
      ? '<button type="button" class="btn small" id="dlResumeBtn">Download ' + JanUI.esc(a.resume_file_name || 'Resume') + '</button>'
      : '-';

    grid.innerHTML =
      '<div class="detail-item"><span class="detail-label">Citizen Reference</span><div class="detail-val">' + citizenHtml + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Current Status</span><div class="detail-val">' + JanUI.pill(a.status) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Relevant Skills</span><div class="detail-val">' + JanUI.esc(a.relevant_skills || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Experience / Qualification</span><div class="detail-val">' + JanUI.esc(a.experience || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Resume</span><div class="detail-val">' + resumeHtml + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Applied On</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(a.created_at)) + '</div></div>';

    document.getElementById('vNote').textContent = a.note || '-';
    if (a.resume_file_id) {
      document.getElementById('dlResumeBtn').addEventListener('click', function () {
        downloadResume(a.resume_file_id, a.resume_file_name);
      });
    }

    statusSel.value = a.status || 'submitted';
    if (a.reviewer_user_id) revSel.value = String(a.reviewer_user_id);
    else {
      var curUser = window.JanAuth && JanAuth.getUser ? JanAuth.getUser() : null;
      if (curUser && curUser.id && users.some(function (u) { return String(u.id) === String(curUser.id); })) {
        revSel.value = String(curUser.id);
      } else if (users.length === 1) {
        revSel.value = String(users[0].id);
      }
    }
    document.getElementById('rNote').value = a.review_note || '';

    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#rStatus').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
      jQuery('#rReviewer').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
    }
  });

  document.getElementById('reviewForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var payload = {
      status: statusSel.value,
      reviewer_user_id: revSel.value ? parseInt(revSel.value, 10) : '',
      review_note: document.getElementById('rNote').value.trim() || null
    };

    saveBtn.disabled = true;
    JanApi.post('job-applications/' + encodeURIComponent(id) + '/transition', payload, { 'If-Match': '"' + currentVer + '"' }).then(function (res) {
      saveBtn.disabled = false;
      if (!res.ok) {
        JanUI.swalError('Save Failed', res.message || 'Unable to save review.');
        return;
      }
      JanUI.swalSuccess('Review Saved', 'Application status updated to ' + res.data.status + '.').then(function () {
        location.href = 'applications.php';
      });
    });
  });
});
</script>

