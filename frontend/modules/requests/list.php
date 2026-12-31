<?php
$base   = '../../../';
$title  = 'Requests';
$active = 'requests';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services</div>
    <h1>Requests &amp; Grievances</h1>
    <p>Record, assign, follow up, and close citizen service requests.</p>
  </div>
  <div class="row">
    <a class="btn primary" href="new.php">+ New Request</a>
  </div>
</div>

<div class="card">
  <div class="filters-bar">
    <div class="filter-search">
      <input type="text" id="filterQuery" placeholder="Search by reference or title...">
    </div>
    <div class="filter-select">
      <select id="filterStatus">
        <option value="">All Statuses</option>
        <option value="received">Received</option>
        <option value="assigned">Assigned</option>
        <option value="in_progress">In Progress</option>
        <option value="referred">Referred</option>
        <option value="resolved">Resolved</option>
        <option value="closed">Closed</option>
        <option value="reopened">Reopened</option>
        <option value="rejected">Rejected</option>
      </select>
    </div>
    <div class="filter-select">
      <select id="filterWard">
        <option value="">All Wards</option>
      </select>
    </div>
    <label style="display:flex;align-items:center;gap:6px;font-weight:550;cursor:pointer">
      <input type="checkbox" id="filterOverdue" style="width:16px;min-height:16px"> Overdue only
    </label>
    <button type="button" class="btn" id="resetFilterBtn">Reset</button>
  </div>

  <div class="bulk-actions" id="bulkBar">
    <span class="minor" id="bulkLabel">Select open requests for bulk assignment</span>
    <div class="row" id="bulkBtns" hidden>
      <a class="btn primary small" id="bulkGoBtn" href="bulk_assign.php">Assign selected</a>
      <button type="button" class="btn small" id="bulkClearBtn">Clear selection</button>
    </div>
  </div>

  <div class="tablewrap">
    <table class="table">
      <thead>
        <tr>
          <th style="width:34px"><input type="checkbox" id="selectAllCases" aria-label="Select all open requests" style="width:16px;min-height:16px"></th>
          <th>Reference</th>
          <th>Title</th>
          <th>Category</th>
          <th>Ward</th>
          <th>Priority</th>
          <th>Due Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="requestsTbody">
        <tr><td colspan="9" class="minor">Loading requests...</td></tr>
      </tbody>
    </table>
  </div>
  <div id="requestsPagination" class="pagination-bar" hidden></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var tbody = document.getElementById('requestsTbody');
  var pagerEl = document.getElementById('requestsPagination');
  var queryInput = document.getElementById('filterQuery');
  var statusSelect = document.getElementById('filterStatus');
  var wardSelect = document.getElementById('filterWard');
  var overdueCheck = document.getElementById('filterOverdue');
  var resetBtn = document.getElementById('resetFilterBtn');
  var selectAll = document.getElementById('selectAllCases');
  var bulkLabel = document.getElementById('bulkLabel');
  var bulkBtns = document.getElementById('bulkBtns');
  var bulkGoBtn = document.getElementById('bulkGoBtn');
  var bulkClearBtn = document.getElementById('bulkClearBtn');

  var PAGE_SIZE = 10;
  var currentPage = 1;
  var allItems = [];
  var selectedIds = {};
  var timer = null;

  JanApi.get('options/wards').then(function (res) {
    if (!res.ok || !res.data || !Array.isArray(res.data.items)) return;
    wardSelect.innerHTML = '<option value="">All Wards</option>' + res.data.items.map(function (w) {
      return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc(w.code + ' · ' + w.label) + '</option>';
    }).join('');
    if (window.jQuery) jQuery(wardSelect).trigger('change.select2');
  });

  function syncBulkBar() {
    var ids = Object.keys(selectedIds);
    if (ids.length === 0) {
      bulkLabel.textContent = 'Select open requests for bulk assignment';
      bulkBtns.hidden = true;
    } else {
      bulkLabel.innerHTML = '<strong>' + ids.length + ' selected</strong>';
      bulkBtns.hidden = false;
      bulkGoBtn.href = 'bulk_assign.php?ids=' + encodeURIComponent(ids.join(','));
    }
  }

  function renderPage() {
    var total = allItems.length;
    if (total === 0) {
      tbody.innerHTML = '<tr><td colspan="9" class="minor">No requests found.</td></tr>';
      JanUI.renderPagination(pagerEl, 1, PAGE_SIZE, 0);
      return;
    }

    var totalPages = Math.max(1, Math.ceil(total / PAGE_SIZE));
    if (currentPage > totalPages) currentPage = totalPages;
    var startIdx = (currentPage - 1) * PAGE_SIZE;
    var pageItems = allItems.slice(startIdx, startIdx + PAGE_SIZE);

    tbody.innerHTML = pageItems.map(function (c) {
      var assignable = ['received', 'assigned', 'in_progress', 'reopened'].indexOf(c.status) !== -1;
      var checked = selectedIds[c.id] ? ' checked' : '';
      var disabled = assignable ? '' : ' disabled';
      var dueText = c.follow_up_due_at ? JanUI.formatDate(c.follow_up_due_at) : '-';
      if (c.overdue) dueText += ' <span class="pill bad">Overdue</span>';
      return '<tr>' +
        '<td><input type="checkbox" class="case-pick" value="' + JanUI.esc(c.id) + '" style="width:16px;min-height:16px"' + checked + disabled + '></td>' +
        '<td><code>' + JanUI.esc(c.reference) + '</code></td>' +
        '<td><strong>' + JanUI.esc(c.title) + '</strong></td>' +
        '<td>' + JanUI.esc(c.category_label || '-') + '</td>' +
        '<td>' + JanUI.esc(c.ward_name || '-') + '</td>' +
        '<td>' + JanUI.pill(c.priority) + '</td>' +
        '<td>' + dueText + '</td>' +
        '<td>' + JanUI.pill(c.status) + '</td>' +
        '<td><div class="actions">' +
          '<a class="btn small" href="view.php?id=' + encodeURIComponent(c.id) + '">View</a>' +
          '<a class="btn small" href="edit.php?id=' + encodeURIComponent(c.id) + '">Edit</a>' +
        '</div></td>' +
      '</tr>';
    }).join('');

    var picks = tbody.querySelectorAll('.case-pick');
    for (var i = 0; i < picks.length; i++) {
      picks[i].addEventListener('change', function () {
        if (this.checked) selectedIds[this.value] = true;
        else delete selectedIds[this.value];
        syncBulkBar();
      });
    }

    JanUI.renderPagination(pagerEl, currentPage, PAGE_SIZE, total, function (p) {
      currentPage = p;
      renderPage();
    });
  }

  selectAll.addEventListener('change', function () {
    var picks = tbody.querySelectorAll('.case-pick:not(:disabled)');
    for (var i = 0; i < picks.length; i++) {
      picks[i].checked = selectAll.checked;
      if (selectAll.checked) selectedIds[picks[i].value] = true;
      else delete selectedIds[picks[i].value];
    }
    syncBulkBar();
  });

  bulkClearBtn.addEventListener('click', function () {
    selectedIds = {};
    selectAll.checked = false;
    syncBulkBar();
    renderPage();
  });

  function loadRequests() {
    var qs = ['limit=100'];
    var q = queryInput.value.trim();
    var st = statusSelect.value;
    var wd = wardSelect.value;
    if (q) qs.push('q=' + encodeURIComponent(q));
    if (st) qs.push('status=' + encodeURIComponent(st));
    if (wd) qs.push('ward_id=' + encodeURIComponent(wd));
    if (overdueCheck.checked) qs.push('overdue=1');

    tbody.innerHTML = '<tr><td colspan="9" class="minor">Loading...</td></tr>';
    JanApi.get('cases?' + qs.join('&')).then(function (res) {
      if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
        tbody.innerHTML = '<tr><td colspan="9" class="minor">' + JanUI.esc(res.message || 'Failed to load requests.') + '</td></tr>';
        return;
      }
      allItems = res.data.items;
      currentPage = 1;
      renderPage();
    });
  }

  queryInput.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(loadRequests, 250);
  });

  if (window.jQuery) {
    jQuery(statusSelect).on('change', loadRequests);
    jQuery(wardSelect).on('change', loadRequests);
  } else {
    statusSelect.addEventListener('change', loadRequests);
    wardSelect.addEventListener('change', loadRequests);
  }
  overdueCheck.addEventListener('change', loadRequests);

  var langSel = document.getElementById('langSelect');
  if (langSel) langSel.addEventListener('change', loadRequests);

  resetBtn.addEventListener('click', function () {
    queryInput.value = '';
    overdueCheck.checked = false;
    if (window.jQuery) {
      jQuery(statusSelect).val('').trigger('change.select2');
      jQuery(wardSelect).val('').trigger('change.select2');
    } else {
      statusSelect.value = '';
      wardSelect.value = '';
    }
    loadRequests();
  });

  loadRequests();
});
</script>
