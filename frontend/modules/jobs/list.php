<?php
$base   = '../../../';
$title  = 'Job Portal';
$active = 'jobs';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Jobs &amp; Livelihoods</div>
    <h1>Job Portal</h1>
    <p>Announce local job opportunities, manage openings, and review citizen applications.</p>
  </div>
  <div class="row">
    <a class="btn" href="applications.php">Review Applications</a>
    <a class="btn primary" href="new.php">+ Announce Opportunity</a>
  </div>
</div>

<div class="card">
  <div class="filters-bar">
    <div class="filter-select" style="min-width:170px">
      <select id="filterStatus">
        <option value="">All Statuses</option>
        <option value="published">Published</option>
        <option value="draft">Draft</option>
        <option value="closed">Closed</option>
        <option value="archived">Archived</option>
      </select>
    </div>
    <div class="filter-select" style="min-width:180px">
      <select id="filterType">
        <option value="">All Employment Types</option>
      </select>
    </div>
    <div class="filter-select" style="min-width:180px">
      <select id="filterWard">
        <option value="">All Wards</option>
      </select>
    </div>
    <div class="filter-search">
      <input type="text" id="filterQuery" placeholder="Search by job title, employer, or requirements...">
    </div>
    <button type="button" class="btn" id="resetFilterBtn">Reset</button>
  </div>

  <div id="jobsGrid" class="grid-2" style="margin-top:8px">
    <div class="minor">Loading job opportunities...</div>
  </div>
  <div id="jobsPagination" class="pagination-bar" hidden></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var statusSel = document.getElementById('filterStatus');
  var typeSel = document.getElementById('filterType');
  var wardSel = document.getElementById('filterWard');
  var queryInput = document.getElementById('filterQuery');
  var resetBtn = document.getElementById('resetFilterBtn');
  var grid = document.getElementById('jobsGrid');
  var pager = document.getElementById('jobsPagination');

  var allItems = [];
  var currentPage = 1;
  var pageSize = 8;

  Promise.all([
    JanApi.get('masters?kind=employment_types&active=1'),
    JanApi.get('wards')
  ]).then(function (results) {
    var types = (results[0].ok && results[0].data && results[0].data.items) ? results[0].data.items : [];
    var wards = (results[1].ok && results[1].data && results[1].data.items) ? results[1].data.items : [];

    typeSel.innerHTML = '<option value="">All Employment Types</option>' + types.map(function (t) {
      return '<option value="' + JanUI.esc(t.id) + '">' + JanUI.esc(t.label) + '</option>';
    }).join('');
    wardSel.innerHTML = '<option value="">All Wards</option>' + wards.map(function (w) {
      return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc((w.ward_code ? w.ward_code + ' · ' : '') + w.ward_name) + '</option>';
    }).join('');

    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#filterType').select2({ width: '100%', minimumResultsForSearch: 0 });
      jQuery('#filterWard').select2({ width: '100%', minimumResultsForSearch: 0 });
    }
  });

  function renderPage() {
    var st = statusSel.value;
    var tid = typeSel.value;
    var wid = wardSel.value;
    var q = queryInput.value.trim().toLowerCase();

    var filtered = allItems.filter(function (j) {
      if (st && j.status !== st) return false;
      if (tid && String(j.employment_type_id) !== String(tid)) return false;
      if (wid && String(j.ward_id) !== String(wid)) return false;
      if (q) {
        var hay = [j.title, j.employer, j.ward_name, j.employment_type_label, j.requirements, j.pay_information].join(' ').toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });

    var totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
    if (currentPage > totalPages) currentPage = totalPages;
    var start = (currentPage - 1) * pageSize;
    var slice = filtered.slice(start, start + pageSize);

    if (!slice.length) {
      grid.innerHTML = '<div class="minor">No opportunities match these filters.</div>';
      pager.hidden = true;
      return;
    }

    grid.innerHTML = slice.map(function (j) {
      return '<article style="border:1px solid var(--line);border-radius:12px;padding:16px;background:var(--white);display:flex;flex-direction:column;justify-content:space-between;gap:10px">' +
        '<div>' +
          '<div class="row between" style="margin-bottom:6px">' +
            JanUI.pill(j.status) +
            '<small class="minor">' + JanUI.esc(String(j.openings || 1)) + ' opening' + (Number(j.openings) === 1 ? '' : 's') + '</small>' +
          '</div>' +
          '<h3 style="margin:4px 0 4px">' + JanUI.esc(j.title) + '</h3>' +
          '<div class="minor">' + JanUI.esc(j.employer) + (j.ward_name ? ' · ' + JanUI.esc(j.ward_name) : '') + '</div>' +
          '<div class="minor" style="margin-top:6px">' +
            JanUI.esc(j.employment_type_label || '-') + ' · Deadline: ' + JanUI.esc(JanUI.formatDate(j.deadline_on)) +
            (j.pay_information ? ' · ' + JanUI.esc(j.pay_information) : '') +
          '</div>' +
        '</div>' +
        '<div class="row" style="gap:8px">' +
          '<a class="btn small primary" href="view.php?id=' + encodeURIComponent(j.id) + '">View Opportunity</a>' +
          '<a class="btn small" href="edit.php?id=' + encodeURIComponent(j.id) + '">Edit</a>' +
        '</div>' +
      '</article>';
    }).join('');

    JanUI.renderPagination(pager, currentPage, pageSize, filtered.length, function (p) {
      currentPage = p;
      renderPage();
    });
  }

  function loadJobs() {
    grid.innerHTML = '<div class="minor">Loading job opportunities...</div>';
    JanApi.get('jobs').then(function (res) {
      if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
        grid.innerHTML = '<div class="minor">' + JanUI.esc(res.message || 'Failed to load jobs.') + '</div>';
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
    jQuery(typeSel).on('change', function () { currentPage = 1; renderPage(); });
    jQuery(wardSel).on('change', function () { currentPage = 1; renderPage(); });
  }

  resetBtn.addEventListener('click', function () {
    queryInput.value = '';
    if (window.jQuery) {
      jQuery(statusSel).val('').trigger('change');
      jQuery(typeSel).val('').trigger('change');
      jQuery(wardSel).val('').trigger('change');
    } else {
      statusSel.value = '';
      typeSel.value = '';
      wardSel.value = '';
      currentPage = 1;
      renderPage();
    }
  });

  loadJobs();
});
</script>

