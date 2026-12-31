<?php
$base   = '../../../';
$title  = 'Polling Stations';
$active = 'polling_stations';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Administration</div>
    <h1>Polling Stations</h1>
    <p>View, add, edit, and manage polling station masters and their location details.</p>
  </div>
  <div class="row">
    <a class="btn primary" href="new.php">+ Add Polling Station</a>
  </div>
</div>

<div class="card">
  <div class="filters-bar">
    <div class="filter-select" style="min-width:220px">
      <select id="filterWard">
        <option value="">All Wards</option>
      </select>
    </div>
    <div class="filter-search">
      <input type="text" id="filterQuery" placeholder="Search by code, booth name, village, or district...">
    </div>
    <button type="button" class="btn" id="resetFilterBtn">Reset</button>
  </div>

  <div class="tablewrap">
    <table class="table">
      <thead>
        <tr>
          <th>Part Code</th>
          <th>Polling Station Name</th>
          <th>Ward</th>
          <th>Village / Taluka</th>
          <th>Status</th>
          <th style="width:240px">Actions</th>
        </tr>
      </thead>
      <tbody id="stationsTbody">
        <tr><td colspan="6" class="minor">Loading polling stations...</td></tr>
      </tbody>
    </table>
  </div>
  <div id="stationsPagination" class="pagination-bar" hidden></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var wardSelect = document.getElementById('filterWard');
  var queryInput = document.getElementById('filterQuery');
  var resetBtn = document.getElementById('resetFilterBtn');
  var tbody = document.getElementById('stationsTbody');
  var pager = document.getElementById('stationsPagination');

  var allItems = [];
  var currentPage = 1;
  var pageSize = 10;

  JanApi.get('wards').then(function (res) {
    var wards = (res.ok && res.data && Array.isArray(res.data.items)) ? res.data.items : [];
    wardSelect.innerHTML = '<option value="">All Wards</option>' + wards.map(function (w) {
      return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc((w.ward_code ? w.ward_code + ' · ' : '') + w.ward_name) + '</option>';
    }).join('');
    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#filterWard').select2({ width: '100%', minimumResultsForSearch: 0 });
    }
  });

  function renderPage() {
    var wid = wardSelect.value;
    var q = queryInput.value.trim().toLowerCase();

    var filtered = allItems.filter(function (item) {
      if (wid && String(item.ward_id) !== String(wid)) return false;
      if (q) {
        var hay = [item.part_code, item.booth_name, item.ward_code, item.ward_name, item.village_city, item.taluka, item.district, item.pin].join(' ').toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });

    var totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
    if (currentPage > totalPages) currentPage = totalPages;
    var start = (currentPage - 1) * pageSize;
    var slice = filtered.slice(start, start + pageSize);

    if (!slice.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="minor">No polling stations found.</td></tr>';
      pager.hidden = true;
      return;
    }

    tbody.innerHTML = slice.map(function (s) {
      var wardTxt = s.ward_name ? ((s.ward_code ? s.ward_code + ' · ' : '') + s.ward_name) : '-';
      var locTxt = [s.village_city, s.taluka, s.district].filter(Boolean).join(', ') || '-';
      var isAct = String(s.active) === '1' || s.active === true;
      var badge = isAct ? '<span class="badge active">Active</span>' : '<span class="badge inactive">Inactive</span>';
      var toggleLabel = isAct ? 'Deactivate' : 'Activate';

      return '<tr>' +
        '<td><strong>' + JanUI.esc(s.part_code) + '</strong></td>' +
        '<td>' + JanUI.esc(s.booth_name) + '</td>' +
        '<td>' + JanUI.esc(wardTxt) + '</td>' +
        '<td>' + JanUI.esc(locTxt) + '</td>' +
        '<td>' + badge + '</td>' +
        '<td><div class="row" style="gap:6px">' +
          '<a class="btn sm" href="view.php?id=' + encodeURIComponent(s.id) + '">View</a>' +
          '<a class="btn sm" href="edit.php?id=' + encodeURIComponent(s.id) + '">Edit</a>' +
          '<button type="button" class="btn sm" data-toggle-id="' + JanUI.esc(s.id) + '" data-active="' + (isAct ? '1' : '0') + '" data-ver="' + JanUI.esc(s.row_version) + '" data-name="' + JanUI.esc(s.booth_name) + '">' + toggleLabel + '</button>' +
        '</div></td>' +
      '</tr>';
    }).join('');

    JanUI.renderPagination(pager, currentPage, totalPages, filtered.length, function (p) {
      currentPage = p;
      renderPage();
    });

    var btns = tbody.querySelectorAll('button[data-toggle-id]');
    for (var i = 0; i < btns.length; i++) {
      btns[i].addEventListener('click', handleToggle);
    }
  }

  function handleToggle() {
    var btn = this;
    var id = btn.getAttribute('data-toggle-id');
    var isAct = btn.getAttribute('data-active') === '1';
    var ver = btn.getAttribute('data-ver');
    var name = btn.getAttribute('data-name');
    var nextActive = !isAct;
    var verb = nextActive ? 'Activate' : 'Deactivate';

    JanUI.swalConfirm(
      verb + ' "' + name + '"?',
      nextActive ? 'This polling station will appear in citizen & import dropdowns.' : 'This polling station will be marked inactive.',
      'Yes, ' + verb
    ).then(function (result) {
      if (!result.isConfirmed) return;
      JanApi.patch('polling-parts/' + encodeURIComponent(id), { active: nextActive }, '"' + ver + '"').then(function (res) {
        if (!res.ok) {
          JanUI.swalError('Update Failed', res.message || 'Unable to update polling station status.');
          return;
        }
        JanUI.swalSuccess('Updated', '"' + name + '" is now ' + (nextActive ? 'Active' : 'Inactive') + '.');
        loadStations();
      });
    });
  }

  function loadStations() {
    tbody.innerHTML = '<tr><td colspan="6" class="minor">Loading polling stations...</td></tr>';
    JanApi.get('polling-parts').then(function (res) {
      if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
        tbody.innerHTML = '<tr><td colspan="6" class="minor">' + JanUI.esc(res.message || 'Failed to load polling stations.') + '</td></tr>';
        return;
      }
      allItems = res.data.items;
      currentPage = 1;
      renderPage();
    });
  }

  queryInput.addEventListener('input', function () { currentPage = 1; renderPage(); });
  if (window.jQuery) jQuery(wardSelect).on('change', function () { currentPage = 1; renderPage(); });
  else wardSelect.addEventListener('change', function () { currentPage = 1; renderPage(); });

  resetBtn.addEventListener('click', function () {
    queryInput.value = '';
    if (window.jQuery) jQuery(wardSelect).val('').trigger('change');
    else { wardSelect.value = ''; currentPage = 1; renderPage(); }
  });

  loadStations();
});
</script>

