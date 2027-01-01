<?php
$base   = '../../../';
$title  = 'Job Applications';
$active = 'jobs';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Jobs &amp; Livelihoods · Job Portal</div>
    <h1>Job Applications</h1>
    <p>Follow citizen job applications and update office review outcomes.</p>
  </div>
  <div class="row">
    <a class="btn" href="list.php">Back to Job Portal</a>
  </div>
</div>

<div class="card">
  <div class="filters-bar">
    <div class="filter-select" style="min-width:190px">
      <select id="filterStatus">
        <option value="">All Statuses</option>
        <option value="submitted">Submitted</option>
        <option value="under_review">Under Review</option>
        <option value="shortlisted">Shortlisted</option>
        <option value="selected">Selected</option>
        <option value="declined">Declined</option>
        <option value="withdrawn">Withdrawn</option>
      </select>
    </div>
    <div class="filter-select" style="min-width:220px">
      <select id="filterJob">
        <option value="">All Opportunities</option>
      </select>
    </div>
    <div class="filter-search">
      <input type="text" id="filterQuery" placeholder="Search by applicant, reference, job title, or skills...">
    </div>
    <button type="button" class="btn" id="resetFilterBtn">Reset</button>
  </div>

  <div class="tablewrap">
    <table class="table">
      <thead>
        <tr>
          <th>Opportunity</th>
          <th>Applicant</th>
          <th>Skills</th>
          <th>Reviewer</th>
          <th>Status</th>
          <th style="width:120px">Actions</th>
        </tr>
      </thead>
      <tbody id="appsTbody">
        <tr><td colspan="6" class="minor">Loading applications...</td></tr>
      </tbody>
    </table>
  </div>
  <div id="appsPagination" class="pagination-bar" hidden></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var statusSel = document.getElementById('filterStatus');
  var jobSel = document.getElementById('filterJob');
  var queryInput = document.getElementById('filterQuery');
  var resetBtn = document.getElementById('resetFilterBtn');
  var tbody = document.getElementById('appsTbody');
  var pager = document.getElementById('appsPagination');

  var allItems = [];
  var currentPage = 1;
  var pageSize = 10;

  JanApi.get('jobs').then(function (res) {
    var jobs = (res.ok && res.data && Array.isArray(res.data.items)) ? res.data.items : [];
    jobSel.innerHTML = '<option value="">All Opportunities</option>' + jobs.map(function (j) {
      return '<option value="' + JanUI.esc(j.id) + '">' + JanUI.esc(j.title) + '</option>';
    }).join('');
    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#filterJob').select2({ width: '100%', minimumResultsForSearch: 0 });
    }
  });

  function renderPage() {
    var st = statusSel.value;
    var jid = jobSel.value;
    var q = queryInput.value.trim().toLowerCase();

    var filtered = allItems.filter(function (a) {
      if (st && a.status !== st) return false;
      if (jid && String(a.job_id) !== String(jid)) return false;
      if (q) {
        var hay = [a.job_title, a.employer, a.applicant_name, a.resident_ref, a.relevant_skills, a.reviewer_name].join(' ').toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });

    var totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
    if (currentPage > totalPages) currentPage = totalPages;
    var start = (currentPage - 1) * pageSize;
    var slice = filtered.slice(start, start + pageSize);

    if (!slice.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="minor">No applications found.</td></tr>';
      pager.hidden = true;
      return;
    }

    tbody.innerHTML = slice.map(function (a) {
      return '<tr>' +
        '<td><strong>' + JanUI.esc(a.job_title || '-') + '</strong><div class="minor">' + JanUI.esc(a.employer || '') + '</div></td>' +
        '<td><a href="../citizens/view.php?id=' + encodeURIComponent(a.resident_id) + '"><strong>' + JanUI.esc(a.applicant_name || '-') + '</strong></a>' +
          '<div class="minor"><code>' + JanUI.esc(a.resident_ref || '') + '</code></div></td>' +
        '<td>' + JanUI.esc(a.relevant_skills || '-') + '</td>' +
        '<td>' + JanUI.esc(a.reviewer_name || '-') + '</td>' +
        '<td>' + JanUI.pill(a.status) + '</td>' +
        '<td><a class="btn small primary" href="review.php?id=' + encodeURIComponent(a.id) + '">Review</a></td>' +
      '</tr>';
    }).join('');

    JanUI.renderPagination(pager, currentPage, pageSize, filtered.length, function (p) {
      currentPage = p;
      renderPage();
    });
  }

  function loadApps() {
    tbody.innerHTML = '<tr><td colspan="6" class="minor">Loading applications...</td></tr>';
    JanApi.get('job-applications').then(function (res) {
      if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
        tbody.innerHTML = '<tr><td colspan="6" class="minor">' + JanUI.esc(res.message || 'Failed to load applications.') + '</td></tr>';
        return;
      }
      allItems = res.data.items;
      currentPage = 1;
      renderPage();
    });
  }

  queryInput.addEventListener('input', function () { currentPage = 1; renderPage(); });
  if (window.jQuery) {
    jQuery(statusSel).on('change', function () { currentPage = 1; renderPage(); });
    jQuery(jobSel).on('change', function () { currentPage = 1; renderPage(); });
  }

  resetBtn.addEventListener('click', function () {
    queryInput.value = '';
    if (window.jQuery) {
      jQuery(statusSel).val('').trigger('change');
      jQuery(jobSel).val('').trigger('change');
    } else {
      statusSel.value = '';
      jobSel.value = '';
      currentPage = 1;
      renderPage();
    }
  });

  loadApps();
});
</script>

