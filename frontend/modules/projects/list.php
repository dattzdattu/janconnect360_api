<?php
$base   = '../../../';
$title  = 'Development Works';
$active = 'projects';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Office &amp; Field</div>
    <h1>Development Works</h1>
    <p>Track constituency infrastructure projects, budgets, spending, milestones, and public publication.</p>
  </div>
  <div class="row">
    <a class="btn primary" href="new.php">+ Add Development Work</a>
  </div>
</div>

<div class="card">
  <div class="filters-bar">
    <div class="filter-select" style="min-width:170px">
      <select id="filterStatus">
        <option value="">All Statuses</option>
        <option value="planned">Planned</option>
        <option value="approved">Approved</option>
        <option value="in_progress">In Progress</option>
        <option value="blocked">Blocked</option>
        <option value="completed">Completed</option>
        <option value="cancelled">Cancelled</option>
      </select>
    </div>
    <div class="filter-select" style="min-width:180px">
      <select id="filterWard">
        <option value="">All Wards</option>
      </select>
    </div>
    <div class="filter-select" style="min-width:190px">
      <select id="filterDept">
        <option value="">All Departments</option>
      </select>
    </div>
    <div class="filter-search">
      <input type="text" id="filterQuery" placeholder="Search by title, contractor, funding, or approval ref...">
    </div>
    <button type="button" class="btn" id="resetFilterBtn">Reset</button>
  </div>

  <div class="tablewrap">
    <table class="table">
      <thead>
        <tr>
          <th>Work Title</th>
          <th>Department &amp; Ward</th>
          <th>Progress</th>
          <th>Budget / Spend (INR)</th>
          <th>Target Date</th>
          <th>Status</th>
          <th style="width:210px">Actions</th>
        </tr>
      </thead>
      <tbody id="projectsTbody">
        <tr><td colspan="7" class="minor">Loading development works...</td></tr>
      </tbody>
    </table>
  </div>
  <div id="projectsPagination" class="pagination-bar" hidden></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var statusSel = document.getElementById('filterStatus');
  var wardSel = document.getElementById('filterWard');
  var deptSel = document.getElementById('filterDept');
  var queryInput = document.getElementById('filterQuery');
  var resetBtn = document.getElementById('resetFilterBtn');
  var tbody = document.getElementById('projectsTbody');
  var pager = document.getElementById('projectsPagination');

  var allItems = [];
  var currentPage = 1;
  var pageSize = 10;

  Promise.all([
    JanApi.get('wards'),
    JanApi.get('masters?kind=departments&active=1')
  ]).then(function (results) {
    var wards = (results[0].ok && results[0].data && results[0].data.items) ? results[0].data.items : [];
    var depts = (results[1].ok && results[1].data && results[1].data.items) ? results[1].data.items : [];

    wardSel.innerHTML = '<option value="">All Wards</option>' + wards.map(function (w) {
      return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc((w.ward_code ? w.ward_code + ' · ' : '') + w.ward_name) + '</option>';
    }).join('');
    deptSel.innerHTML = '<option value="">All Departments</option>' + depts.map(function (d) {
      return '<option value="' + JanUI.esc(d.id) + '">' + JanUI.esc(d.label) + '</option>';
    }).join('');

    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#filterWard').select2({ width: '100%', minimumResultsForSearch: 0 });
      jQuery('#filterDept').select2({ width: '100%', minimumResultsForSearch: 0 });
    }
  });

  function formatMoney(v) {
    if (v === null || v === undefined || v === '') return '-';
    var n = Number(v);
    return isNaN(n) ? JanUI.esc(v) : '₹' + n.toLocaleString('en-IN', { maximumFractionDigits: 0 });
  }

  function renderPage() {
    var st = statusSel.value;
    var wid = wardSel.value;
    var did = deptSel.value;
    var q = queryInput.value.trim().toLowerCase();

    var filtered = allItems.filter(function (p) {
      if (st && p.status !== st) return false;
      if (wid && String(p.ward_id) !== String(wid)) return false;
      if (did && String(p.department_id) !== String(did)) return false;
      if (q) {
        var hay = [p.title, p.department_label, p.ward_name, p.funding_source, p.implementing_partner, p.approval_reference].join(' ').toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });

    var totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
    if (currentPage > totalPages) currentPage = totalPages;
    var start = (currentPage - 1) * pageSize;
    var slice = filtered.slice(start, start + pageSize);

    if (!slice.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="minor">No development works found.</td></tr>';
      pager.hidden = true;
      return;
    }

    tbody.innerHTML = slice.map(function (p) {
      var pct = Math.max(0, Math.min(100, parseInt(p.completion_pct || 0, 10)));
      var bar = '<div style="display:flex;align-items:center;gap:8px">' +
        '<div style="flex:1;min-width:60px;height:7px;background:var(--soft);border-radius:99px;overflow:hidden">' +
        '<div style="width:' + pct + '%;height:100%;background:var(--purple)"></div></div>' +
        '<small><strong>' + pct + '%</strong></small></div>';

      var pubBadge = p.public_status === 'published'
        ? ' <span class="badge active">Public</span>'
        : '';

      return '<tr>' +
        '<td><strong>' + JanUI.esc(p.title) + '</strong>' +
          (p.current_milestone ? '<div class="minor">' + JanUI.esc(p.current_milestone) + '</div>' : '') + '</td>' +
        '<td>' + JanUI.esc(p.department_label || '-') + '<div class="minor">' + JanUI.esc(p.ward_name || '-') + '</div></td>' +
        '<td>' + bar + '</td>' +
        '<td>' + formatMoney(p.approved_budget) + '<div class="minor">Spent: ' + formatMoney(p.recorded_spend) + '</div></td>' +
        '<td>' + JanUI.esc(JanUI.formatDate(p.target_on)) + '</td>' +
        '<td>' + JanUI.pill(p.status) + pubBadge + '</td>' +
        '<td><div class="actions">' +
          '<a class="btn small" href="view.php?id=' + encodeURIComponent(p.id) + '">View</a>' +
          '<a class="btn small" href="edit.php?id=' + encodeURIComponent(p.id) + '">Edit</a>' +
          '<a class="btn small" href="progress.php?id=' + encodeURIComponent(p.id) + '">Progress</a>' +
        '</div></td>' +
      '</tr>';
    }).join('');

    JanUI.renderPagination(pager, currentPage, pageSize, filtered.length, function (p) {
      currentPage = p;
      renderPage();
    });
  }

  function loadProjects() {
    tbody.innerHTML = '<tr><td colspan="7" class="minor">Loading development works...</td></tr>';
    JanApi.get('projects').then(function (res) {
      if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
        tbody.innerHTML = '<tr><td colspan="7" class="minor">' + JanUI.esc(res.message || 'Failed to load development works.') + '</td></tr>';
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
    jQuery(wardSel).on('change', function () { currentPage = 1; renderPage(); });
    jQuery(deptSel).on('change', function () { currentPage = 1; renderPage(); });
  }

  resetBtn.addEventListener('click', function () {
    queryInput.value = '';
    if (window.jQuery) {
      jQuery(statusSel).val('').trigger('change');
      jQuery(wardSel).val('').trigger('change');
      jQuery(deptSel).val('').trigger('change');
    } else {
      statusSel.value = '';
      wardSel.value = '';
      deptSel.value = '';
      currentPage = 1;
      renderPage();
    }
  });

  loadProjects();
});
</script>

