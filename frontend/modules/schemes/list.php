<?php
$base   = '../../../';
$title  = 'Welfare Schemes';
$active = 'schemes';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services</div>
    <h1>Welfare Schemes</h1>
    <p>Manage welfare schemes, eligibility criteria, departments, and required document checklists.</p>
  </div>
  <div class="row">
    <a class="btn primary" href="new.php">+ Add Scheme</a>
  </div>
</div>

<div class="card">
  <div class="filters-bar">
    <div class="filter-select" style="min-width:200px">
      <select id="filterStatus">
        <option value="">All Statuses</option>
        <option value="active">Active</option>
        <option value="draft">Draft</option>
        <option value="expired">Expired</option>
        <option value="archived">Archived</option>
      </select>
    </div>
    <div class="filter-search">
      <input type="text" id="filterQuery" placeholder="Search by scheme title, category, or department...">
    </div>
    <button type="button" class="btn" id="resetFilterBtn">Reset</button>
  </div>

  <div class="tablewrap">
    <table class="table">
      <thead>
        <tr>
          <th>Scheme Title</th>
          <th>Service Category</th>
          <th>Department</th>
          <th>Target Date</th>
          <th>Status</th>
          <th style="width:170px">Actions</th>
        </tr>
      </thead>
      <tbody id="schemesTbody">
        <tr><td colspan="6" class="minor">Loading schemes...</td></tr>
      </tbody>
    </table>
  </div>
  <div id="schemesPagination" class="pagination-bar" hidden></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var statusSelect = document.getElementById('filterStatus');
  var queryInput = document.getElementById('filterQuery');
  var resetBtn = document.getElementById('resetFilterBtn');
  var tbody = document.getElementById('schemesTbody');
  var pager = document.getElementById('schemesPagination');

  var allItems = [];
  var currentPage = 1;
  var pageSize = 10;

  function renderPage() {
    var st = statusSelect.value;
    var q = queryInput.value.trim().toLowerCase();

    var filtered = allItems.filter(function (s) {
      if (st && s.status !== st) return false;
      if (q) {
        var hay = [s.title, s.service_category, s.department_name, s.required_documents].join(' ').toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });

    var totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
    if (currentPage > totalPages) currentPage = totalPages;
    var start = (currentPage - 1) * pageSize;
    var slice = filtered.slice(start, start + pageSize);

    if (!slice.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="minor">No schemes found.</td></tr>';
      pager.hidden = true;
      return;
    }

    tbody.innerHTML = slice.map(function (s) {
      return '<tr>' +
        '<td><strong>' + JanUI.esc(s.title) + '</strong></td>' +
        '<td>' + JanUI.esc(s.service_category || '-') + '</td>' +
        '<td>' + JanUI.esc(s.department_name || '-') + '</td>' +
        '<td>' + JanUI.esc(JanUI.formatDate(s.target_on)) + '</td>' +
        '<td>' + JanUI.pill(s.status) + '</td>' +
        '<td><div class="actions">' +
          '<a class="btn small" href="view.php?id=' + encodeURIComponent(s.id) + '">View</a>' +
          '<a class="btn small" href="edit.php?id=' + encodeURIComponent(s.id) + '">Edit</a>' +
        '</div></td>' +
      '</tr>';
    }).join('');

    JanUI.renderPagination(pager, currentPage, pageSize, filtered.length, function (p) {
      currentPage = p;
      renderPage();
    });
  }

  function loadSchemes() {
    tbody.innerHTML = '<tr><td colspan="6" class="minor">Loading schemes...</td></tr>';
    JanApi.get('schemes').then(function (res) {
      if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
        tbody.innerHTML = '<tr><td colspan="6" class="minor">' + JanUI.esc(res.message || 'Failed to load schemes.') + '</td></tr>';
        return;
      }
      allItems = res.data.items;
      currentPage = 1;
      renderPage();
    });
  }

  queryInput.addEventListener('input', function () { currentPage = 1; renderPage(); });
  if (window.jQuery) jQuery(statusSelect).on('change', function () { currentPage = 1; renderPage(); });
  else statusSelect.addEventListener('change', function () { currentPage = 1; renderPage(); });

  resetBtn.addEventListener('click', function () {
    queryInput.value = '';
    if (window.jQuery) jQuery(statusSelect).val('').trigger('change');
    else { statusSelect.value = ''; currentPage = 1; renderPage(); }
  });

  loadSchemes();
});
</script>

