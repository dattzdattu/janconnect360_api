<?php
$base      = '';
$title     = 'Job Portal';
$public    = true;
$pubActive = 'jobs';
include __DIR__ . '/frontend/includes/header.php';
include __DIR__ . '/frontend/includes/public_nav.php';
?>
<div class="stack" style="gap:16px">
  <div class="page-banner" style="margin-bottom:0">
    <div>
      <div class="overline">Public Web</div>
      <h1>Job portal</h1>
      <p>Find opportunities announced by constituency offices across all wards.</p>
    </div>
  </div>

  <div class="card">
    <div class="filters-bar">
      <div class="filter-search">
        <input type="text" id="filterQuery" placeholder="Search title, employer, constituency, or ward...">
      </div>
      <div class="filter-select" style="min-width:170px">
        <select id="filterStatus" class="no-select2">
          <option value="">All statuses</option>
          <option value="published">Open</option>
          <option value="closed">Closed</option>
        </select>
      </div>
      <button type="button" class="btn" id="resetBtn">Reset filters</button>
    </div>

    <div id="pubJobsGrid" class="grid-3">
      <div class="minor">Loading job opportunities...</div>
    </div>
    <div id="pubJobsPagination" class="pagination-bar" hidden></div>
  </div>

  <div class="card" id="jobDetailCard" hidden>
    <div class="row between" style="margin-bottom:12px">
      <div>
        <div class="overline" id="jdMeta">-</div>
        <h2 id="jdTitle" style="margin:2px 0 0"></h2>
      </div>
      <button type="button" class="btn small" id="closeDetailBtn">Close</button>
    </div>
    <div class="grid-2" id="jdGrid" style="margin-bottom:14px"></div>
    <div class="detail-item" style="margin-bottom:10px">
      <span class="detail-label">Job Description</span>
      <div class="detail-val" id="jdDesc">-</div>
    </div>
    <div class="detail-item">
      <span class="detail-label">Requirements</span>
      <div class="detail-val" id="jdReq">-</div>
    </div>
  </div>
</div>

</div>
<?php include __DIR__ . '/frontend/includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var grid = document.getElementById('pubJobsGrid');
  var pager = document.getElementById('pubJobsPagination');
  var queryInput = document.getElementById('filterQuery');
  var statusSel = document.getElementById('filterStatus');
  var detailCard = document.getElementById('jobDetailCard');
  var allJobs = [];
  var currentPage = 1;
  var pageSize = 9;

  function openDetail(job) {
    document.getElementById('jdMeta').textContent = (job.constituency_name || '') + (job.ward_name ? ' · ' + job.ward_name : '');
    document.getElementById('jdTitle').textContent = job.title;
    document.getElementById('jdGrid').innerHTML =
      '<div class="detail-item"><span class="detail-label">Employer</span><div class="detail-val">' + JanUI.esc(job.employer || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Employment Type</span><div class="detail-val">' + JanUI.esc(job.employment_type_label || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Application Deadline</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(job.deadline_on)) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Openings · Pay</span><div class="detail-val">' + JanUI.esc(String(job.openings || 1)) + (job.pay_information ? ' · ' + JanUI.esc(job.pay_information) : '') + '</div></div>';
    document.getElementById('jdDesc').textContent = job.description || '-';
    document.getElementById('jdReq').textContent = job.requirements || '-';
    detailCard.hidden = false;
    detailCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function render() {
    var q = queryInput.value.trim().toLowerCase();
    var st = statusSel.value;
    var list = allJobs.filter(function (j) {
      if (st && j.status !== st) return false;
      if (!q) return true;
      var hay = [j.title, j.employer, j.constituency_name, j.ward_name, j.employment_type_label, j.description, j.requirements].join(' ').toLowerCase();
      return hay.indexOf(q) !== -1;
    });

    var totalPages = Math.max(1, Math.ceil(list.length / pageSize));
    if (currentPage > totalPages) currentPage = totalPages;
    var start = (currentPage - 1) * pageSize;
    var slice = list.slice(start, start + pageSize);

    if (!slice.length) {
      grid.innerHTML = '<div class="minor">No opportunities match these filters.</div>';
      pager.hidden = true;
      return;
    }

    grid.innerHTML = slice.map(function (j) {
      var stLabel = (j.status === 'published') ? 'Open' : 'Closed';
      var stClass = (j.status === 'published') ? 'badge active' : 'badge';
      return '<article style="border:1px solid var(--line);border-radius:12px;padding:16px;background:var(--white);display:flex;flex-direction:column;justify-content:space-between;gap:12px">' +
        '<div>' +
          '<span class="' + stClass + '">' + stLabel + '</span>' +
          '<h3 style="margin:8px 0 4px;font-size:1.02rem">' + JanUI.esc(j.title) + '</h3>' +
          '<div class="minor">' + JanUI.esc(j.employer) + (j.constituency_name ? ' · ' + JanUI.esc(j.constituency_name) : '') + (j.ward_name ? ' · ' + JanUI.esc(j.ward_name) : '') + '</div>' +
          '<div class="minor" style="margin-top:6px">' + JanUI.esc(j.employment_type_label || 'Open') + ' · ' + JanUI.esc(JanUI.formatDate(j.deadline_on)) + '</div>' +
        '</div>' +
        '<div><button type="button" class="btn small" data-job-idx="' + allJobs.indexOf(j) + '">View opportunity</button></div>' +
      '</article>';
    }).join('');

    JanUI.renderPagination(pager, currentPage, pageSize, list.length, function (p) {
      currentPage = p;
      render();
    });

    grid.querySelectorAll('button[data-job-idx]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var job = allJobs[parseInt(this.getAttribute('data-job-idx'), 10)];
        if (job) openDetail(job);
      });
    });
  }

  JanApi.get('public/all/content/jobs').then(function (res) {
    allJobs = (res.ok && res.data && Array.isArray(res.data.items)) ? res.data.items : [];
    render();
  });

  queryInput.addEventListener('input', function () { currentPage = 1; render(); });
  statusSel.addEventListener('change', function () { currentPage = 1; render(); });
  document.getElementById('resetBtn').addEventListener('click', function () {
    queryInput.value = '';
    statusSel.value = '';
    currentPage = 1;
    render();
  });
  document.getElementById('closeDetailBtn').addEventListener('click', function () {
    detailCard.hidden = true;
  });
});
</script>
