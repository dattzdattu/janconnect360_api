<?php
$base   = '../../../';
$title  = 'View Constituency';
$active = 'workspaces';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Administration · Constituency</div>
    <h1 id="pageTitle">Constituency Details</h1>
    <p id="pageSub">Workspace configuration and lifecycle status.</p>
  </div>
  <div class="row">
    <a class="btn primary" id="importBtn" href="../imports/electoral_roll.php">Import Electoral Roll</a>
    <a class="btn" id="editBtn" href="list.php">Edit Status</a>
    <a class="btn" href="list.php">Back to Constituencies</a>
  </div>
</div>

<div class="card">
  <div class="grid-2" id="detailGrid">
    <div class="minor">Loading constituency details...</div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var params = new URLSearchParams(location.search);
  var id = params.get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('importBtn').href = '../imports/electoral_roll.php?workspace_id=' + encodeURIComponent(id);
  document.getElementById('editBtn').href = 'edit.php?id=' + encodeURIComponent(id);

  JanApi.get('platform/workspaces/' + encodeURIComponent(id)).then(function (res) {
    var grid = document.getElementById('detailGrid');
    var w = (res.ok && res.data) ? (res.data.workspace || res.data) : null;
    if (!w || !w.id) {
      grid.innerHTML = '<div class="minor">' + JanUI.esc(res.message || 'Unable to load constituency.') + '</div>';
      return;
    }
    document.getElementById('pageTitle').textContent = w.name;
    document.getElementById('pageSub').textContent = (w.assembly_code ? w.assembly_code + ' · ' : '') + (w.assembly_name || '');

    var badge = w.status === 'active'
      ? '<span class="badge active">Active</span>'
      : '<span class="badge inactive">' + JanUI.esc(w.status) + '</span>';

    grid.innerHTML =
      '<div class="detail-item"><span class="detail-label">Workspace Name</span><div class="detail-val">' + JanUI.esc(w.name) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Slug</span><div class="detail-val">' + JanUI.esc(w.slug) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Assembly Name</span><div class="detail-val">' + JanUI.esc(w.assembly_name) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Assembly Code</span><div class="detail-val">' + JanUI.esc(w.assembly_code) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">District</span><div class="detail-val">' + JanUI.esc(w.district_name) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">State</span><div class="detail-val">' + JanUI.esc(w.state_name) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Local Body</span><div class="detail-val">' + JanUI.esc(w.local_body) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Representative (MLA)</span><div class="detail-val">' + JanUI.esc(w.representative_name) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Status</span><div class="detail-val">' + badge + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Default Language</span><div class="detail-val">' + JanUI.esc(w.default_locale || 'en') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Created</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(w.created_at)) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Updated</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(w.updated_at)) + '</div></div>';
  });
});
</script>
