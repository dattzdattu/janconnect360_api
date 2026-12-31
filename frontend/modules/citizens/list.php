<?php
$base   = '../../../';
$title  = 'Citizens';
$active = 'citizens';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services</div>
    <h1>Citizen Register</h1>
    <p>Manage constituency citizen profiles, ward/booth links, and communication consents.</p>
  </div>
  <div class="row">
    <a class="btn primary" href="new.php">+ Add Citizen</a>
  </div>
</div>

<div class="card">
  <div class="filters-bar">
    <div class="filter-search">
      <input type="text" id="filterQuery" placeholder="Search by name, RES reference, or mobile...">
    </div>
    <div class="filter-select">
      <select id="filterWard">
        <option value="">All Wards</option>
      </select>
    </div>
    <div class="filter-select">
      <select id="filterBooth">
        <option value="">All Polling Stations</option>
      </select>
    </div>
    <div class="filter-select">
      <select id="filterStatus">
        <option value="">All Active Statuses</option>
        <option value="active">Active</option>
        <option value="pending">Needs review</option>
        <option value="inactive">Inactive</option>
        <option value="archived">Archived</option>
      </select>
    </div>
    <button type="button" class="btn" id="resetFilterBtn">Reset</button>
  </div>

  <div class="tablewrap">
    <table class="table">
      <thead>
        <tr>
          <th>Reference</th>
          <th>Name</th>
          <th>Ward</th>
          <th>Polling Station</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="citizensTbody">
        <tr><td colspan="6" class="minor">Loading citizens...</td></tr>
      </tbody>
    </table>
  </div>
  <div id="citizensPagination" class="pagination-bar" hidden></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var tbody = document.getElementById('citizensTbody');
  var pagerEl = document.getElementById('citizensPagination');
  var queryInput = document.getElementById('filterQuery');
  var wardSelect = document.getElementById('filterWard');
  var boothSelect = document.getElementById('filterBooth');
  var statusSelect = document.getElementById('filterStatus');
  var resetBtn = document.getElementById('resetFilterBtn');

  var PAGE_SIZE = 10;
  var currentPage = 1;
  var allItems = [];
  var wardMap = {};
  var timer = null;

  JanApi.get('options/wards').then(function (res) {
    if (!res.ok || !res.data || !Array.isArray(res.data.items)) return;
    res.data.items.forEach(function (w) { wardMap[w.id] = w.code + ' · ' + w.label; });
    wardSelect.innerHTML = '<option value="">All Wards</option>' + res.data.items.map(function (w) {
      return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc(w.code + ' · ' + w.label) + '</option>';
    }).join('');
    if (window.jQuery) jQuery(wardSelect).trigger('change.select2');
    if (allItems.length) renderPage();
  });

  JanApi.get('polling-parts').then(function (res) {
    if (!res.ok || !res.data || !Array.isArray(res.data.items)) return;
    boothSelect.innerHTML = '<option value="">All Polling Stations</option>' + res.data.items.map(function (p) {
      return '<option value="' + JanUI.esc(p.id) + '">' + JanUI.esc(p.part_code + ' · ' + p.booth_name) + '</option>';
    }).join('');
    if (window.jQuery) jQuery(boothSelect).trigger('change.select2');
  });

  function renderPage() {
    var total = allItems.length;
    if (total === 0) {
      tbody.innerHTML = '<tr><td colspan="7" class="minor">No citizens found.</td></tr>';
      JanUI.renderPagination(pagerEl, 1, PAGE_SIZE, 0);
      return;
    }

    var totalPages = Math.max(1, Math.ceil(total / PAGE_SIZE));
    if (currentPage > totalPages) currentPage = totalPages;
    var startIdx = (currentPage - 1) * PAGE_SIZE;
    var pageItems = allItems.slice(startIdx, startIdx + PAGE_SIZE);

    tbody.innerHTML = pageItems.map(function (r) {
      var archBtn = r.status !== 'archived'
        ? '<button type="button" class="btn small" data-arch-id="' + r.id + '" data-ver="' + r.row_version + '" data-name="' + JanUI.esc(r.display_name) + '">Archive</button>'
        : '';
      return '<tr>' +
        '<td><code>' + JanUI.esc(r.resident_ref) + '</code></td>' +
        '<td><strong>' + JanUI.esc(r.display_name) + '</strong></td>' +
        '<td>' + JanUI.esc(wardMap[r.ward_id] || r.ward_id || '-') + '</td>' +
        '<td>' + JanUI.esc(r.polling_part_label || '-') + '</td>' +
        '<td>' + JanUI.pill(r.status) + '</td>' +
        '<td><div class="actions">' +
          '<a class="btn small" href="view.php?id=' + encodeURIComponent(r.id) + '">View</a>' +
          '<a class="btn small" href="edit.php?id=' + encodeURIComponent(r.id) + '">Edit</a>' +
          archBtn +
        '</div></td>' +
      '</tr>';
    }).join('');

    var archBtns = tbody.querySelectorAll('button[data-arch-id]');
    for (var i = 0; i < archBtns.length; i++) {
      archBtns[i].addEventListener('click', function () {
        var cid = this.getAttribute('data-arch-id');
        var ver = this.getAttribute('data-ver');
        var name = this.getAttribute('data-name');
        JanUI.swalConfirm('Archive "' + name + '"?', 'This citizen will be marked as archived.', 'Yes, Archive').then(function (res) {
          if (!res.isConfirmed) return;
          JanApi.patch('residents/' + encodeURIComponent(cid), { status: 'archived' }, '"' + ver + '"').then(function (pRes) {
            if (!pRes.ok) {
              JanUI.swalError('Failed', pRes.message || 'Unable to archive citizen.');
              return;
            }
            JanUI.swalSuccess('Archived', '"' + name + '" has been archived.');
            loadCitizens();
          });
        });
      });
    }

    JanUI.renderPagination(pagerEl, currentPage, PAGE_SIZE, total, function (p) {
      currentPage = p;
      renderPage();
    });
  }

  function loadCitizens() {
    var qs = ['limit=100'];
    var q = queryInput.value.trim();
    var wd = wardSelect.value;
    var pp = boothSelect.value;
    var st = statusSelect.value;
    if (q) qs.push('q=' + encodeURIComponent(q));
    if (wd) qs.push('ward_id=' + encodeURIComponent(wd));
    if (pp) qs.push('polling_part_id=' + encodeURIComponent(pp));
    if (st) qs.push('status=' + encodeURIComponent(st));

    tbody.innerHTML = '<tr><td colspan="7" class="minor">Loading...</td></tr>';
    JanApi.get('residents?' + qs.join('&')).then(function (res) {
      if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
        tbody.innerHTML = '<tr><td colspan="7" class="minor">' + JanUI.esc(res.message || 'Failed to load citizens.') + '</td></tr>';
        return;
      }
      allItems = res.data.items;
      currentPage = 1;
      renderPage();
    });
  }

  queryInput.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(loadCitizens, 250);
  });

  if (window.jQuery) {
    jQuery(wardSelect).on('change', loadCitizens);
    jQuery(boothSelect).on('change', loadCitizens);
    jQuery(statusSelect).on('change', loadCitizens);
  } else {
    wardSelect.addEventListener('change', loadCitizens);
    boothSelect.addEventListener('change', loadCitizens);
    statusSelect.addEventListener('change', loadCitizens);
  }

  resetBtn.addEventListener('click', function () {
    queryInput.value = '';
    if (window.jQuery) {
      jQuery(wardSelect).val('').trigger('change.select2');
      jQuery(boothSelect).val('').trigger('change.select2');
      jQuery(statusSelect).val('').trigger('change.select2');
    } else {
      wardSelect.value = '';
      boothSelect.value = '';
      statusSelect.value = '';
    }
    loadCitizens();
  });

  loadCitizens();
});
</script>

