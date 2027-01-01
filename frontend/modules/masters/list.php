<?php
$base   = '../../../';
$title  = 'Masters';
$active = 'masters';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Configuration</div>
    <h1>Master Registers</h1>
    <p>Choose a Master Type to view, add, or update lookup values.</p>
  </div>
  <div class="row">
    <a class="btn primary" id="addMasterBtn" href="new.php">+ Add Master Value</a>
  </div>
</div>

<div class="card">
  <div class="filters-bar">
    <div class="filter-select" style="min-width:260px">
      <select id="filterType">
        <option value="">Select Master Type...</option>
        <option value="case_categories">Case Categories</option>
        <option value="departments">Departments</option>
        <option value="intake_channels">Intake Channels</option>
        <option value="employment_types">Employment Types</option>
        <option value="industries">Industries</option>
        <option value="skills">Skills</option>
        <option value="task_types">Task Types</option>
        <option value="programme_categories">Programme Categories</option>
        <option value="work_situations">Work Situations</option>
        <option value="donor_contact_channels">Donor Contact Channels</option>
        <option value="service_categories">Service Categories</option>
        <option value="required_documents">Required Documents</option>
      </select>
    </div>
    <div class="filter-search">
      <input type="text" id="filterQuery" placeholder="Search by name...">
    </div>
    <button type="button" class="btn" id="resetFilterBtn">Reset</button>
  </div>

  <div id="selectTypePrompt" class="form-alert info">
    Please select a <strong>Master Type</strong> above to view its values.
  </div>

  <div id="mastersTableBox" hidden>
    <div class="tablewrap">
      <table class="table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Status</th>
            <th style="width:260px">Actions</th>
          </tr>
        </thead>
        <tbody id="mastersTbody"></tbody>
      </table>
    </div>
    <div id="mastersPagination" class="pagination-bar" hidden></div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var params = new URLSearchParams(location.search);
  var typeSelect = document.getElementById('filterType');
  var queryInput = document.getElementById('filterQuery');
  var resetBtn = document.getElementById('resetFilterBtn');
  var addBtn = document.getElementById('addMasterBtn');
  var promptBox = document.getElementById('selectTypePrompt');
  var tableBox = document.getElementById('mastersTableBox');
  var tbody = document.getElementById('mastersTbody');
  var pagerEl = document.getElementById('mastersPagination');

  var PAGE_SIZE = 10;
  var currentPage = 1;
  var allItems = [];
  var timer = null;

  function syncAddLink() {
    var k = typeSelect.value;
    addBtn.href = k ? ('new.php?kind=' + encodeURIComponent(k)) : 'new.php';
  }

  function renderPage() {
    var total = allItems.length;
    if (total === 0) {
      tbody.innerHTML = '<tr><td colspan="3" class="minor">No values found for this Master Type.</td></tr>';
      JanUI.renderPagination(pagerEl, 1, PAGE_SIZE, 0);
      return;
    }

    var totalPages = Math.max(1, Math.ceil(total / PAGE_SIZE));
    if (currentPage > totalPages) currentPage = totalPages;
    var startIdx = (currentPage - 1) * PAGE_SIZE;
    var pageItems = allItems.slice(startIdx, startIdx + PAGE_SIZE);

    tbody.innerHTML = pageItems.map(function (m) {
      var toggleLabel = m.active ? 'Deactivate' : 'Activate';
      var nameDisplay = m.localized_label && m.localized_label !== m.label
        ? (JanUI.esc(m.label) + ' <small class="minor">(' + JanUI.esc(m.localized_label) + ')</small>')
        : JanUI.esc(m.label);

      return '<tr>' +
        '<td><strong>' + nameDisplay + '</strong></td>' +
        '<td>' + JanUI.pill(m.active ? 'active' : 'inactive') + '</td>' +
        '<td><div class="actions">' +
          '<a class="btn small" href="view.php?id=' + encodeURIComponent(m.id) + '">View</a>' +
          '<a class="btn small" href="edit.php?id=' + encodeURIComponent(m.id) + '">Edit</a>' +
          '<button type="button" class="btn small" data-toggle-id="' + m.id + '" data-active="' + (m.active ? '1' : '0') + '" data-ver="' + m.row_version + '" data-name="' + JanUI.esc(m.label) + '">' + toggleLabel + '</button>' +
        '</div></td>' +
      '</tr>';
    }).join('');

    JanUI.renderPagination(pagerEl, currentPage, PAGE_SIZE, total, function (p) {
      currentPage = p;
      renderPage();
    });

    var toggleBtns = tbody.querySelectorAll('button[data-toggle-id]');
    for (var i = 0; i < toggleBtns.length; i++) {
      toggleBtns[i].addEventListener('click', handleToggle);
    }
  }

  function handleToggle() {
    var btn = this;
    var id = btn.getAttribute('data-toggle-id');
    var isActive = btn.getAttribute('data-active') === '1';
    var ver = btn.getAttribute('data-ver');
    var name = btn.getAttribute('data-name');
    var nextActive = !isActive;
    var verb = nextActive ? 'Activate' : 'Deactivate';

    JanUI.swalConfirm(
      verb + ' "' + name + '"?',
      nextActive ? 'This value will be available in dropdowns again.' : 'This value will be hidden from new selections.',
      'Yes, ' + verb
    ).then(function (result) {
      if (!result.isConfirmed) return;
      JanApi.patch('masters/' + encodeURIComponent(id), { active: nextActive }, '"' + ver + '"').then(function (res) {
        if (!res.ok) {
          JanUI.swalError('Update Failed', res.message || 'Unable to update status.');
          return;
        }
        JanUI.swalSuccess('Updated', '"' + name + '" is now ' + (nextActive ? 'Active' : 'Inactive') + '.');
        loadMasters();
      });
    });
  }

  function loadMasters() {
    syncAddLink();
    var k = typeSelect.value;
    if (!k) {
      promptBox.hidden = false;
      tableBox.hidden = true;
      allItems = [];
      return;
    }

    promptBox.hidden = true;
    tableBox.hidden = false;
    tbody.innerHTML = '<tr><td colspan="3" class="minor">Loading...</td></tr>';

    var url = 'masters?kind=' + encodeURIComponent(k);
    var q = queryInput.value.trim();
    if (q) url += '&q=' + encodeURIComponent(q);

    JanApi.get(url).then(function (res) {
      if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
        tbody.innerHTML = '<tr><td colspan="3" class="minor">' + JanUI.esc(res.message || 'Failed to load masters.') + '</td></tr>';
        return;
      }
      allItems = res.data.items;
      currentPage = 1;
      renderPage();
    });
  }

  queryInput.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(loadMasters, 250);
  });

  if (window.jQuery) {
    jQuery(typeSelect).on('change', loadMasters);
  } else {
    typeSelect.addEventListener('change', loadMasters);
  }

  var langSel = document.getElementById('langSelect');
  if (langSel) langSel.addEventListener('change', loadMasters);

  resetBtn.addEventListener('click', function () {
    queryInput.value = '';
    if (window.jQuery) jQuery(typeSelect).val('').trigger('change');
    else { typeSelect.value = ''; loadMasters(); }
  });

  var initialKind = params.get('kind');
  if (initialKind) {
    if (window.jQuery) jQuery(typeSelect).val(initialKind).trigger('change');
    else { typeSelect.value = initialKind; loadMasters(); }
  } else {
    syncAddLink();
  }
});
</script>
