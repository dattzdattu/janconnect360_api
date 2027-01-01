<?php
$base   = '../../../';
$title  = 'Scheme Assistance';
$active = 'assistance';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services</div>
    <h1>Scheme Assistance</h1>
    <p>Screen citizens, verify documents, refer to departments, and track welfare benefits through receipt.</p>
  </div>
  <div class="row">
    <a class="btn primary" href="new.php">+ Start Screening</a>
  </div>
</div>

<div class="card">
  <div class="filters-bar">
    <div class="filter-select" style="min-width:200px">
      <select id="filterStatus">
        <option value="">All Statuses</option>
        <option value="screening">Screening</option>
        <option value="documents_pending">Documents Pending</option>
        <option value="eligible">Eligible</option>
        <option value="ineligible">Ineligible</option>
        <option value="submitted">Submitted</option>
        <option value="approved">Approved</option>
        <option value="rejected">Rejected</option>
        <option value="benefit_received">Benefit Received</option>
        <option value="closed">Closed</option>
      </select>
    </div>
    <div class="filter-select" style="min-width:220px">
      <select id="filterScheme">
        <option value="">All Schemes</option>
      </select>
    </div>
    <div class="filter-search">
      <input type="text" id="filterQuery" placeholder="Search by citizen name, reference, scheme, or dept ref...">
    </div>
    <button type="button" class="btn" id="resetFilterBtn">Reset</button>
  </div>

  <div class="tablewrap">
    <table class="table">
      <thead>
        <tr>
          <th>Scheme Name</th>
          <th>Citizen Reference</th>
          <th>Owner</th>
          <th>Follow-up / Benefit</th>
          <th>Status</th>
          <th style="width:170px">Actions</th>
        </tr>
      </thead>
      <tbody id="assistanceTbody">
        <tr><td colspan="6" class="minor">Loading assistance cases...</td></tr>
      </tbody>
    </table>
  </div>
  <div id="assistancePagination" class="pagination-bar" hidden></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var statusSelect = document.getElementById('filterStatus');
  var schemeSelect = document.getElementById('filterScheme');
  var queryInput = document.getElementById('filterQuery');
  var resetBtn = document.getElementById('resetFilterBtn');
  var tbody = document.getElementById('assistanceTbody');
  var pager = document.getElementById('assistancePagination');

  var allItems = [];
  var currentPage = 1;
  var pageSize = 10;

  JanApi.get('schemes').then(function (res) {
    var list = (res.ok && res.data && Array.isArray(res.data.items)) ? res.data.items : [];
    schemeSelect.innerHTML = '<option value="">All Schemes</option>' + list.map(function (s) {
      return '<option value="' + JanUI.esc(s.id) + '">' + JanUI.esc(s.title) + '</option>';
    }).join('');
    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#filterScheme').select2({ width: '100%', minimumResultsForSearch: 0 });
    }
  });

  function renderPage() {
    var st = statusSelect.value;
    var scId = schemeSelect.value;
    var q = queryInput.value.trim().toLowerCase();

    var filtered = allItems.filter(function (a) {
      if (st && a.status !== st) return false;
      if (scId && String(a.scheme_id) !== String(scId)) return false;
      if (q) {
        var hay = [a.scheme_title, a.resident_name, a.resident_ref, a.owner_name, a.department_reference].join(' ').toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });

    var totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
    if (currentPage > totalPages) currentPage = totalPages;
    var start = (currentPage - 1) * pageSize;
    var slice = filtered.slice(start, start + pageSize);

    if (!slice.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="minor">No assistance cases found.</td></tr>';
      pager.hidden = true;
      return;
    }

    tbody.innerHTML = slice.map(function (a) {
      var citizenHtml = '<a href="../citizens/view.php?id=' + encodeURIComponent(a.resident_id) + '"><strong>' +
        JanUI.esc(a.resident_name || '-') + '</strong></a>' +
        '<div class="minor"><code>' + JanUI.esc(a.resident_ref || '-') + '</code></div>';

      var dateTxt = a.benefit_on
        ? JanUI.formatDate(a.benefit_on) + (a.benefit_amount ? ' · ₹' + JanUI.esc(a.benefit_amount) : '')
        : (a.follow_up_on ? 'Due ' + JanUI.formatDate(a.follow_up_on) : '-');

      return '<tr>' +
        '<td><strong>' + JanUI.esc(a.scheme_title || '-') + '</strong></td>' +
        '<td>' + citizenHtml + '</td>' +
        '<td>' + JanUI.esc(a.owner_name || '-') + '</td>' +
        '<td>' + JanUI.esc(dateTxt) + '</td>' +
        '<td>' + JanUI.pill(a.status) + '</td>' +
        '<td><div class="actions">' +
          '<a class="btn small" href="view.php?id=' + encodeURIComponent(a.id) + '">View</a>' +
          '<a class="btn small" href="edit.php?id=' + encodeURIComponent(a.id) + '">Edit</a>' +
        '</div></td>' +
      '</tr>';
    }).join('');

    JanUI.renderPagination(pager, currentPage, pageSize, filtered.length, function (p) {
      currentPage = p;
      renderPage();
    });
  }

  function loadAssistance() {
    tbody.innerHTML = '<tr><td colspan="6" class="minor">Loading assistance cases...</td></tr>';
    JanApi.get('assistance').then(function (res) {
      if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
        tbody.innerHTML = '<tr><td colspan="6" class="minor">' + JanUI.esc(res.message || 'Failed to load assistance cases.') + '</td></tr>';
        return;
      }
      allItems = res.data.items;
      currentPage = 1;
      renderPage();
    });
  }

  queryInput.addEventListener('input', function () { currentPage = 1; renderPage(); });
  if (window.jQuery) {
    jQuery(statusSelect).on('change', function () { currentPage = 1; renderPage(); });
    jQuery(schemeSelect).on('change', function () { currentPage = 1; renderPage(); });
  } else {
    statusSelect.addEventListener('change', function () { currentPage = 1; renderPage(); });
    schemeSelect.addEventListener('change', function () { currentPage = 1; renderPage(); });
  }

  resetBtn.addEventListener('click', function () {
    queryInput.value = '';
    if (window.jQuery) {
      jQuery(statusSelect).val('').trigger('change');
      jQuery(schemeSelect).val('').trigger('change');
    } else {
      statusSelect.value = '';
      schemeSelect.value = '';
      currentPage = 1;
      renderPage();
    }
  });

  loadAssistance();
});
</script>

