<?php
$base   = '../../../';
$title  = 'View Master Value';
$active = 'masters';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Configuration · Masters</div>
    <h1 id="viewTitle">Master Value</h1>
    <p id="viewSub">Details and multilingual translations.</p>
  </div>
  <div class="row">
    <a class="btn primary" id="editLinkBtn" href="list.php">Edit</a>
    <a class="btn" id="backLinkBtn" href="list.php">Back to Masters</a>
  </div>
</div>

<div class="card">
  <div class="grid-2" id="viewDetails">
    <div class="detail-item"><span class="detail-label">Type</span><div class="detail-val" id="vType">-</div></div>
    <div class="detail-item"><span class="detail-label">Status</span><div class="detail-val" id="vStatus">-</div></div>
    <div class="detail-item"><span class="detail-label">Name</span><div class="detail-val" id="vName">-</div></div>
    <div class="detail-item"><span class="detail-label">Code</span><div class="detail-val" id="vCode">-</div></div>
    <div class="detail-item"><span class="detail-label">Created</span><div class="detail-val" id="vCreated">-</div></div>
    <div class="detail-item"><span class="detail-label">Updated</span><div class="detail-val" id="vUpdated">-</div></div>
  </div>
  <div class="detail-item" style="margin-top:14px">
    <span class="detail-label">Internal Note</span>
    <div class="detail-val" id="vNote">-</div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('editLinkBtn').href = 'edit.php?id=' + encodeURIComponent(id);

  JanApi.get('masters/' + encodeURIComponent(id)).then(function (res) {
    if (!res.ok || !res.data) {
      JanUI.swalError('Not Found', res.message || 'Master record not found.');
      return;
    }
    var m = res.data;
    document.getElementById('viewTitle').textContent = m.label;
    document.getElementById('viewSub').textContent = m.kind.replace(/_/g, ' ');
    document.getElementById('backLinkBtn').href = 'list.php?kind=' + encodeURIComponent(m.kind);
    document.getElementById('vType').textContent = m.kind.replace(/_/g, ' ');
    document.getElementById('vStatus').innerHTML = JanUI.pill(m.active ? 'active' : 'inactive');
    document.getElementById('vName').textContent = m.label;
    document.getElementById('vCode').textContent = m.code;
    document.getElementById('vCreated').textContent = JanUI.formatDate(m.created_at);
    document.getElementById('vUpdated').textContent = JanUI.formatDate(m.updated_at);
    document.getElementById('vNote').textContent = m.internal_note || '-';
  });
});
</script>

