<?php
$base   = '../../../';
$title  = 'Edit Constituency';
$active = 'workspaces';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Administration · Constituencies</div>
    <h1 id="pageTitle">Update Constituency Status</h1>
    <p id="pageSub">Transition the workspace lifecycle status.</p>
  </div>
  <div class="row">
    <a class="btn" id="viewLink" href="list.php">View Details</a>
    <a class="btn" href="list.php">Back to Constituencies</a>
  </div>
</div>

<div class="card">
  <form id="editWorkspaceForm" class="stack" novalidate>
    <div class="grid-2">
      <label>
        <span>Constituency Name</span>
        <input type="text" id="wName" disabled>
      </label>
      <label>
        <span>Workspace Slug</span>
        <input type="text" id="wSlug" disabled>
      </label>
      <label>
        <span>Assembly</span>
        <input type="text" id="wAsm" disabled>
      </label>
      <label>
        <span>Lifecycle Status <span class="req">*</span></span>
        <select id="wStatus">
          <option value="draft">Draft</option>
          <option value="active">Active</option>
          <option value="suspended">Suspended</option>
          <option value="archived">Archived</option>
        </select>
      </label>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn primary" id="saveBtn">Update Status</button>
      <a class="btn" href="list.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var params = new URLSearchParams(location.search);
  var id = params.get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('viewLink').href = 'view.php?id=' + encodeURIComponent(id);
  var currentVer = '1';

  JanApi.get('platform/workspaces/' + encodeURIComponent(id)).then(function (res) {
    var w = (res.ok && res.data) ? (res.data.workspace || res.data) : null;
    if (!w || !w.id) {
      JanUI.swalError('Not Found', res.message || 'Unable to load constituency.');
      return;
    }
    currentVer = w.row_version || '1';
    document.getElementById('pageTitle').textContent = w.name;
    document.getElementById('pageSub').textContent = (w.assembly_code ? w.assembly_code + ' · ' : '') + (w.assembly_name || '');
    document.getElementById('wName').value = w.name || '';
    document.getElementById('wSlug').value = w.slug || '';
    document.getElementById('wAsm').value = (w.assembly_code ? w.assembly_code + ' - ' : '') + (w.assembly_name || '');
    if (window.jQuery) jQuery('#wStatus').val(w.status || 'active').trigger('change');
    else document.getElementById('wStatus').value = w.status || 'active';
  });

  document.getElementById('editWorkspaceForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var nextStatus = document.getElementById('wStatus').value;
    var saveBtn = document.getElementById('saveBtn');
    saveBtn.disabled = true;

    JanApi.post('platform/workspaces/' + encodeURIComponent(id) + '/transition', { status: nextStatus }, '"' + currentVer + '"').then(function (res) {
      saveBtn.disabled = false;
      if (!res.ok) {
        JanUI.swalError('Update Failed', res.message || 'Unable to update status.');
        return;
      }
      JanUI.swalSuccess('Status Updated', 'Constituency status is now ' + nextStatus + '.').then(function () {
        location.href = 'view.php?id=' + encodeURIComponent(id);
      });
    });
  });
});
</script>
