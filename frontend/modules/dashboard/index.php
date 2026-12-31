<?php
$base   = '../../../';
$title  = 'Dashboard';
$active = 'dashboard';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline" id="dashOverline">Workspace Overview</div>
    <h1 data-t="Dashboard">Dashboard</h1>
    <p id="dashSubtitle">Constituency operations overview.</p>
  </div>
  <div class="row">
    <a class="btn primary" href="<?= $base ?>frontend/modules/masters/list.php">Manage Masters</a>
  </div>
</div>

<div class="tiles" id="dashTiles">
  <div class="card stat">
    <small>Active Role</small>
    <strong id="dashRole">-</strong>
    <p>Current signed-in role</p>
  </div>
  <div class="card stat">
    <small>Workspace</small>
    <strong id="dashWorkspace">-</strong>
    <p>Private constituency space</p>
  </div>
  <div class="card stat">
    <small>Master Registers</small>
    <strong id="dashMasterCount">-</strong>
    <p>Configured dropdown values</p>
  </div>
</div>

<div class="card">
  <h2>Quick Access</h2>
  <p>Use the left navigation to manage Masters. Additional modules (Requests, Visits, Citizens, Works, Reports) will appear here as we build them.</p>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var role = JanAuth.getPrimaryRole();
  var ws = JanAuth.getWorkspace();
  var roleMap = {
    platform_admin: 'Platform Administration',
    representative: 'MLA Command Centre',
    councillor: 'Councillor View',
    office_supervisor: 'Constituency Office Portal',
    case_officer: 'Case Officer Queue',
    data_steward: 'Data Stewardship'
  };
  document.getElementById('dashOverline').textContent = roleMap[role] || 'Workspace Overview';
  document.getElementById('dashRole').textContent = role ? role.replace(/_/g, ' ') : '-';
  document.getElementById('dashWorkspace').textContent = ws ? (ws.slug || ws.name) : '-';

  JanApi.get('masters').then(function (res) {
    if (res.ok && res.data && Array.isArray(res.data.items)) {
      document.getElementById('dashMasterCount').textContent = String(res.data.items.length);
    }
  });
});
</script>

