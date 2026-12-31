<?php
$base   = '../../../';
$title  = 'Households';
$active = 'households';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services</div>
    <h1>Households</h1>
    <p>Manage household associations, verified members, and link reviews.</p>
  </div>
  <div class="row">
    <a class="btn primary" href="new.php">+ Add Household</a>
  </div>
</div>

<div class="tiles">
  <div class="card stat">
    <small>Total Households</small>
    <strong id="statTotal">-</strong>
    <p>Registered in workspace</p>
  </div>
  <div class="card stat">
    <small>Verified Households</small>
    <strong id="statVerified">-</strong>
    <p>With confirmed membership</p>
  </div>
  <div class="card stat">
    <small>Awaiting Link Review</small>
    <strong id="statPending">-</strong>
    <p>Pending membership proposals</p>
  </div>
</div>

<div class="stack">
  <div class="card">
    <div class="filters-bar">
      <div class="filter-search">
        <input type="text" id="filterQuery" placeholder="Search by reference, label, or landmark...">
      </div>
      <div class="filter-select">
        <select id="filterWard">
          <option value="">All Wards</option>
        </select>
      </div>
      <div class="filter-select">
        <select id="filterStatus">
          <option value="">All Statuses</option>
          <option value="unverified">Unverified</option>
          <option value="needs_review">Needs Review</option>
          <option value="verified">Verified</option>
        </select>
      </div>
      <button type="button" class="btn" id="resetFilterBtn">Reset</button>
    </div>

    <div class="tablewrap">
      <table class="table">
        <thead>
          <tr>
            <th>Household</th>
            <th>Ward</th>
            <th>Verified Members</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="householdsTbody">
          <tr><td colspan="5" class="minor">Loading households...</td></tr>
        </tbody>
      </table>
    </div>
    <div id="householdsPagination" class="pagination-bar" hidden></div>
  </div>

  <div class="card">
    <h2>Household Link Review Queue</h2>
    <p style="margin-bottom:10px">Proposals waiting for independent office review.</p>
    <div class="tablewrap">
      <table class="table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Household</th>
            <th>Citizen</th>
            <th>Action</th>
            <th>Relationship</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="queueTbody">
          <tr><td colspan="7" class="minor">Loading review queue...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var tbody = document.getElementById('householdsTbody');
  var pagerEl = document.getElementById('householdsPagination');
  var queueTbody = document.getElementById('queueTbody');
  var queryInput = document.getElementById('filterQuery');
  var wardSelect = document.getElementById('filterWard');
  var statusSelect = document.getElementById('filterStatus');
  var resetBtn = document.getElementById('resetFilterBtn');

  var PAGE_SIZE = 10;
  var currentPage = 1;
  var rawItems = [];
  var filteredItems = [];

  JanApi.get('options/wards').then(function (res) {
    if (!res.ok || !res.data || !Array.isArray(res.data.items)) return;
    wardSelect.innerHTML = '<option value="">All Wards</option>' + res.data.items.map(function (w) {
      return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc(w.code + ' · ' + w.label) + '</option>';
    }).join('');
    if (window.jQuery) jQuery(wardSelect).trigger('change.select2');
  });

  function applySearch() {
    var q = queryInput.value.trim().toLowerCase();
    filteredItems = !q ? rawItems : rawItems.filter(function (h) {
      return (h.household_ref || '').toLowerCase().indexOf(q) !== -1 ||
             (h.label || '').toLowerCase().indexOf(q) !== -1 ||
             (h.landmark || '').toLowerCase().indexOf(q) !== -1;
    });
    currentPage = 1;
    renderPage();
  }

  function renderPage() {
    var total = filteredItems.length;
    if (total === 0) {
      tbody.innerHTML = '<tr><td colspan="5" class="minor">No households found.</td></tr>';
      JanUI.renderPagination(pagerEl, 1, PAGE_SIZE, 0);
      return;
    }

    var totalPages = Math.max(1, Math.ceil(total / PAGE_SIZE));
    if (currentPage > totalPages) currentPage = totalPages;
    var startIdx = (currentPage - 1) * PAGE_SIZE;
    var pageItems = filteredItems.slice(startIdx, startIdx + PAGE_SIZE);

    tbody.innerHTML = pageItems.map(function (h) {
      return '<tr>' +
        '<td><strong>' + JanUI.esc(h.label) + '</strong><br><small class="minor">' + JanUI.esc(h.household_ref) + '</small></td>' +
        '<td>' + JanUI.esc(h.ward_name || h.ward_id || '-') + '</td>' +
        '<td>' + JanUI.esc(h.verified_members_count) + '</td>' +
        '<td>' + JanUI.pill(h.verification_status) + '</td>' +
        '<td><div class="actions">' +
          '<a class="btn small" href="view.php?id=' + encodeURIComponent(h.id) + '">View</a>' +
          '<a class="btn small" href="edit.php?id=' + encodeURIComponent(h.id) + '">Edit</a>' +
        '</div></td>' +
      '</tr>';
    }).join('');

    JanUI.renderPagination(pagerEl, currentPage, PAGE_SIZE, total, function (p) {
      currentPage = p;
      renderPage();
    });
  }

  function loadHouseholds() {
    var qs = ['limit=100'];
    if (wardSelect.value) qs.push('ward_id=' + encodeURIComponent(wardSelect.value));
    if (statusSelect.value) qs.push('status=' + encodeURIComponent(statusSelect.value));
    tbody.innerHTML = '<tr><td colspan="5" class="minor">Loading...</td></tr>';

    JanApi.get('households?' + qs.join('&')).then(function (res) {
      if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
        tbody.innerHTML = '<tr><td colspan="5" class="minor">' + JanUI.esc(res.message || 'Failed to load households.') + '</td></tr>';
        return;
      }
      rawItems = res.data.items;
      if (!wardSelect.value && !statusSelect.value) {
        document.getElementById('statTotal').textContent = String(rawItems.length);
        document.getElementById('statVerified').textContent = String(rawItems.filter(function (x) { return x.verification_status === 'verified'; }).length);
      }
      applySearch();
    });
  }

  function loadQueue() {
    JanApi.get('household-reviews').then(function (res) {
      if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
        queueTbody.innerHTML = '<tr><td colspan="7" class="minor">No review queue access.</td></tr>';
        return;
      }
      var items = res.data.items;
      var pendingCount = items.filter(function (x) { return x.status === 'pending'; }).length;
      document.getElementById('statPending').textContent = String(pendingCount);

      if (items.length === 0) {
        queueTbody.innerHTML = '<tr><td colspan="7" class="minor">No household link requests yet.</td></tr>';
        return;
      }
      queueTbody.innerHTML = items.slice(0, 15).map(function (r) {
        var actBtn = r.status === 'pending'
          ? '<a class="btn small primary" href="review.php?id=' + encodeURIComponent(r.id) + '">Review</a>'
          : '<a class="btn small" href="view.php?id=' + encodeURIComponent(r.household_id) + '">View</a>';
        return '<tr>' +
          '<td>' + JanUI.formatDate(r.created_at) + '</td>' +
          '<td><code>' + JanUI.esc(r.household_ref || r.household_id) + '</code></td>' +
          '<td><strong>' + JanUI.esc(r.resident_name || r.resident_ref) + '</strong></td>' +
          '<td>' + JanUI.esc(r.action) + '</td>' +
          '<td>' + JanUI.esc(r.relationship_code) + '</td>' +
          '<td>' + JanUI.pill(r.status) + '</td>' +
          '<td>' + actBtn + '</td>' +
        '</tr>';
      }).join('');
    });
  }

  queryInput.addEventListener('input', applySearch);

  if (window.jQuery) {
    jQuery(wardSelect).on('change', loadHouseholds);
    jQuery(statusSelect).on('change', loadHouseholds);
  } else {
    wardSelect.addEventListener('change', loadHouseholds);
    statusSelect.addEventListener('change', loadHouseholds);
  }

  resetBtn.addEventListener('click', function () {
    queryInput.value = '';
    if (window.jQuery) {
      jQuery(wardSelect).val('').trigger('change.select2');
      jQuery(statusSelect).val('').trigger('change.select2');
    } else {
      wardSelect.value = '';
      statusSelect.value = '';
    }
    loadHouseholds();
  });

  loadHouseholds();
  loadQueue();
});
</script>
