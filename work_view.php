<?php
$base      = '';
$title     = 'View Development Work';
$public    = true;
$pubActive = 'works';
include __DIR__ . '/frontend/includes/header.php';
include __DIR__ . '/frontend/includes/public_nav.php';
?>
<div class="stack" style="gap:16px">
  <div class="page-banner" style="margin-bottom:0">
    <div>
      <div class="overline" id="wMeta">Public Web · Development Work</div>
      <h1 id="wTitle">Development Work</h1>
      <p id="wSub">-</p>
    </div>
    <div class="row">
      <a class="btn" href="works.php">Back to Development Works</a>
    </div>
  </div>

  <div class="card">
    <h3 class="section-title">Work Overview</h3>
    <div id="wBarWrap" style="margin-bottom:14px"></div>
    <div class="grid-2" id="wGrid">
      <div class="minor">Loading development work...</div>
    </div>
    <div class="detail-item" style="margin-top:14px">
      <span class="detail-label">Details</span>
      <div class="detail-val" id="wDetails">-</div>
    </div>
  </div>

  <div class="card">
    <h3 class="section-title">Public Progress Timeline</h3>
    <div id="wTimeline" class="stack minor">Loading progress updates...</div>
  </div>
</div>

</div>
</div>
<?php include __DIR__ . '/frontend/includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'works.php'; return; }

  JanPublic.init(function (slug) {
    if (!slug) return;
    JanApi.get('public/' + encodeURIComponent(slug) + '/projects/' + encodeURIComponent(id)).then(function (res) {
      var grid = document.getElementById('wGrid');
      if (!res.ok || !res.data) {
        grid.innerHTML = '<div class="minor">' + JanUI.esc(res.message || 'Development work not found.') + '</div>';
        return;
      }
      var p = res.data;
      document.getElementById('wMeta').textContent = (p.department_label || 'Development Work') + (p.ward_name ? ' · ' + p.ward_name : '');
      document.getElementById('wTitle').textContent = p.title;
      document.getElementById('wSub').textContent = p.current_milestone || '';

      var pct = Math.max(0, Math.min(100, parseInt(p.completion_pct || 0, 10)));
      document.getElementById('wBarWrap').innerHTML =
        '<div style="display:flex;justify-content:space-between;margin-bottom:4px"><span><strong>Physical Progress</strong></span><span><strong>' + pct + '%</strong></span></div>' +
        '<div style="height:10px;background:var(--soft);border-radius:99px;overflow:hidden"><div style="width:' + pct + '%;height:100%;background:var(--purple)"></div></div>';

      grid.innerHTML =
        '<div class="detail-item"><span class="detail-label">Status</span><div class="detail-val">' + JanUI.pill(p.status) + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Completion Target</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(p.target_on)) + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Department</span><div class="detail-val">' + JanUI.esc(p.department_label || '-') + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Ward</span><div class="detail-val">' + JanUI.esc(p.ward_name || '-') + '</div></div>' +
        '<div class="detail-item" style="grid-column:1/-1"><span class="detail-label">Current Milestone</span><div class="detail-val">' + JanUI.esc(p.current_milestone || '-') + '</div></div>';

      document.getElementById('wDetails').textContent = p.details || '-';

      var tlBox = document.getElementById('wTimeline');
      var updates = Array.isArray(p.updates) ? p.updates : [];
      if (!updates.length) {
        tlBox.textContent = 'No public progress updates published yet.';
        return;
      }
      tlBox.innerHTML = updates.map(function (u) {
        return '<div style="border:1px solid var(--line);border-radius:12px;padding:14px;background:var(--bg)">' +
          '<div class="row between" style="margin-bottom:8px">' +
            '<div class="row" style="gap:8px">' +
              '<strong>' + JanUI.esc(JanUI.formatDate(u.inspection_on)) + '</strong>' +
              JanUI.pill(u.status) +
              '<span class="badge">' + JanUI.esc(String(u.completion_pct || 0)) + '%</span>' +
            '</div>' +
          '</div>' +
          '<div class="grid-2">' +
            '<div class="detail-item"><span class="detail-label">Milestone Reached</span><div class="detail-val">' + JanUI.esc(u.milestone_reached || '-') + '</div></div>' +
            '<div class="detail-item"><span class="detail-label">Next Milestone</span><div class="detail-val">' + JanUI.esc(u.next_milestone || '-') + '</div></div>' +
          '</div>' +
          (u.public_summary ? '<div class="detail-item" style="margin-top:8px"><span class="detail-label">Progress Summary</span><div class="detail-val">' + JanUI.esc(u.public_summary) + '</div></div>' : '') +
        '</div>';
      }).join('');
    });
  });
});
</script>
