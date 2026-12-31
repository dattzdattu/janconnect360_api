<?php
$base   = '../../../';
$title  = 'View Polling Station';
$active = 'polling_stations';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Administration · Polling Station</div>
    <h1 id="pageTitle">Polling Station</h1>
    <p id="pageSub">Master details and location mapping.</p>
  </div>
  <div class="row">
    <a class="btn primary" id="editBtn" href="list.php">Edit</a>
    <a class="btn" href="list.php">Back to Polling Stations</a>
  </div>
</div>

<div class="card">
  <div class="grid-2" id="detailGrid">
    <div class="minor">Loading polling station details...</div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('editBtn').href = 'edit.php?id=' + encodeURIComponent(id);

  JanApi.get('polling-parts/' + encodeURIComponent(id)).then(function (res) {
    var grid = document.getElementById('detailGrid');
    if (!res.ok || !res.data) {
      grid.innerHTML = '<div class="minor">' + JanUI.esc(res.message || 'Polling station not found.') + '</div>';
      return;
    }
    var s = res.data;
    document.getElementById('pageTitle').textContent = s.booth_name || 'Polling Station';
    document.getElementById('pageSub').textContent = s.part_code || '';

    var wardTxt = s.ward_name ? ((s.ward_code ? s.ward_code + ' · ' : '') + s.ward_name) : '-';
    var isAct = String(s.active) === '1' || s.active === true;
    var badge = isAct ? '<span class="badge active">Active</span>' : '<span class="badge inactive">Inactive</span>';

    grid.innerHTML =
      '<div class="detail-item"><span class="detail-label">Part Code</span><div class="detail-val">' + JanUI.esc(s.part_code) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Status</span><div class="detail-val">' + badge + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Polling Station Name</span><div class="detail-val">' + JanUI.esc(s.booth_name) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Ward</span><div class="detail-val">' + JanUI.esc(wardTxt) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Station Address</span><div class="detail-val">' + JanUI.esc(s.station_address || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Village / City</span><div class="detail-val">' + JanUI.esc(s.village_city || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Taluka / Block</span><div class="detail-val">' + JanUI.esc(s.taluka || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">District</span><div class="detail-val">' + JanUI.esc(s.district || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">State</span><div class="detail-val">' + JanUI.esc(s.state || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">PIN Code</span><div class="detail-val">' + JanUI.esc(s.pin || '-') + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Eligible Electors</span><div class="detail-val">' + JanUI.esc(String(s.eligible_total ?? 0)) + '</div></div>' +
      '<div class="detail-item"><span class="detail-label">Updated</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(s.updated_at)) + '</div></div>';
  });
});
</script>

