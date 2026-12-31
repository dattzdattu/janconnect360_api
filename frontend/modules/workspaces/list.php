<?php
$base   = '../../../';
$title  = 'Constituencies';
$active = 'workspaces';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Administration</div>
    <h1>Constituencies</h1>
    <p>Create and manage MLA constituency workspaces across the platform.</p>
  </div>
  <div class="row">
    <a class="btn primary" href="new.php">+ Add Constituency</a>
  </div>
</div>

<div class="card">
  <div class="filters-bar">
    <div class="filter-search">
      <input type="text" id="filterQuery" placeholder="Search by constituency name, assembly, or code...">
    </div>
    <div class="filter-select" style="min-width:190px">
      <select id="filterStatus">
        <option value="">All Statuses</option>
        <option value="active">Active</option>
        <option value="draft">Draft</option>
        <option value="suspended">Suspended</option>
        <option value="archived">Archived</option>
      </select>
    </div>
    <button type="button" class="btn" id="resetFilterBtn">Reset</button>
  </div>

  <div class="tablewrap">
    <table class="table">
      <thead>
        <tr>
          <th>Constituency</th>
          <th>Assembly</th>
          <th>District / State</th>
          <th>Representative</th>
          <th>Status</th>
          <th style="width:280px">Actions</th>
        </tr>
      </thead>
      <tbody id="workspacesTbody">
        <tr><td colspan="6" class="minor">Loading constituencies...</td></tr>
      </tbody>
    </table>
  </div>
  <div id="workspacesPagination" class="pagination-bar" hidden></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var tbody = document.getElementById('workspacesTbody');
  var pager = document.getElementById('workspacesPagination');
  var queryInput = document.getElementById('filterQuery');
  var statusSelect = document.getElementById('filterStatus');
  var resetBtn = document.getElementById('resetFilterBtn');

  var allItems = [];
  var currentPage = 1;
  var pageSize = 10;

  function statusBadge(s) {
    if (s === 'active') return '<span class="badge active">Active</span>';
    if (s === 'draft') return '<span class="badge">Draft</span>';
    return '<span class="badge inactive">' + JanUI.esc(s || 'inactive') + '</span>';
  }

  function renderPage() {
    var q = queryInput.value.trim().toLowerCase();
    var st = statusSelect.value;

    var filtered = allItems.filter(function (item) {
      if (st && item.status !== st) return false;
      if (q) {
        var hay = [item.name, item.slug, item.assembly_name, item.assembly_code, item.district_name, item.state_name, item.representative_name].join(' ').toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });

    var totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
    if (currentPage > totalPages) currentPage = totalPages;
    var start = (currentPage - 1) * pageSize;
    var slice = filtered.slice(start, start + pageSize);

    if (!slice.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="minor">No constituencies found.</td></tr>';
      pager.hidden = true;
      return;
    }

    tbody.innerHTML = slice.map(function (w) {
      var asm = (w.assembly_code ? w.assembly_code + ' · ' : '') + (w.assembly_name || '-');
      var loc = [w.district_name, w.state_name].filter(Boolean).join(', ') || '-';
      var nextStatus = w.status === 'active' ? 'suspended' : 'active';
      var nextLabel = w.status === 'active' ? 'Suspend' : 'Activate';

      return '<tr>' +
        '<td><strong>' + JanUI.esc(w.name) + '</strong><div class="minor">' + JanUI.esc(w.slug) + '</div></td>' +
        '<td>' + JanUI.esc(asm) + '</td>' +
        '<td>' + JanUI.esc(loc) + '</td>' +
        '<td>' + JanUI.esc(w.representative_name || '-') + '</td>' +
        '<td>' + statusBadge(w.status) + '</td>' +
        '<td><div class="row" style="gap:6px">' +
          '<a class="btn sm" href="view.php?id=' + encodeURIComponent(w.id) + '">View</a>' +
          '<a class="btn sm" href="../imports/electoral_roll.php?workspace_id=' + encodeURIComponent(w.id) + '">Import Roll</a>' +
          '<button type="button" class="btn sm" data-trans-id="' + JanUI.esc(w.id) + '" data-next="' + nextStatus + '" data-ver="' + JanUI.esc(w.row_version) + '" data-name="' + JanUI.esc(w.name) + '">' + nextLabel + '</button>' +
        '</div></td>' +
      '</tr>';
    }).join('');

    JanUI.renderPagination(pager, currentPage, totalPages, filtered.length, function (p) {
      currentPage = p;
      renderPage();
    });

    var btns = tbody.querySelectorAll('button[data-trans-id]');
    for (var i = 0; i < btns.length; i++) {
      btns[i].addEventListener('click', handleTransition);
    }
  }

  function handleTransition() {
    var btn = this;
    var id = btn.getAttribute('data-trans-id');
    var nextStatus = btn.getAttribute('data-next');
    var ver = btn.getAttribute('data-ver');
    var name = btn.getAttribute('data-name');
    var verb = nextStatus === 'active' ? 'Activate' : 'Suspend';

    JanUI.swalConfirm(
      verb + ' "' + name + '"?',
      'Change constituency workspace status to ' + nextStatus + '.',
      'Yes, ' + verb
    ).then(function (result) {
      if (!result.isConfirmed) return;
      JanApi.post('platform/workspaces/' + encodeURIComponent(id) + '/transition', { status: nextStatus }, '"' + ver + '"').then(function (res) {
        if (!res.ok) {
          JanUI.swalError('Update Failed', res.message || 'Unable to update constituency status.');
          return;
        }
        JanUI.swalSuccess('Updated', '"' + name + '" is now ' + nextStatus + '.');
        loadWorkspaces();
      });
    });
  }

  function loadWorkspaces() {
    tbody.innerHTML = '<tr><td colspan="6" class="minor">Loading constituencies...</td></tr>';
    JanApi.get('platform/workspaces').then(function (res) {
      if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
        tbody.innerHTML = '<tr><td colspan="6" class="minor">' + JanUI.esc(res.message || 'Failed to load constituencies (Superadmin access required).') + '</td></tr>';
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

  loadWorkspaces();
});
</script>

