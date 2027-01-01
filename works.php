<?php
$base      = '';
$title     = 'Development Works';
$public    = true;
$pubActive = 'works';
include __DIR__ . '/frontend/includes/header.php';
include __DIR__ . '/frontend/includes/public_nav.php';
?>
<div class="stack" style="gap:16px">
  <div class="page-banner" style="margin-bottom:0">
    <div>
      <div class="overline">Public Web</div>
      <h1>Development works</h1>
      <p>Follow published public infrastructure works, milestones, and progress in your constituency.</p>
    </div>
  </div>

  <div class="card">
    <div class="filters-bar">
      <div class="filter-search">
        <input type="text" id="filterQuery" placeholder="Search by work title, ward, department, or milestone...">
      </div>
      <button type="button" class="btn" id="resetBtn">Reset filters</button>
    </div>

    <div id="pubWorksGrid" class="grid-3">
      <div class="minor">Loading public development works...</div>
    </div>
  </div>
</div>

</div>
</div>
<?php include __DIR__ . '/frontend/includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var grid = document.getElementById('pubWorksGrid');
  var queryInput = document.getElementById('filterQuery');
  var allWorks = [];

  function render() {
    var q = queryInput.value.trim().toLowerCase();
    var list = allWorks.filter(function (p) {
      if (!q) return true;
      var hay = [p.title, p.ward_name, p.department_label, p.current_milestone, p.details].join(' ').toLowerCase();
      return hay.indexOf(q) !== -1;
    });

    if (!list.length) {
      grid.innerHTML = '<div class="minor">No published development works found for this constituency.</div>';
      return;
    }

    grid.innerHTML = list.map(function (p) {
      var pct = Math.max(0, Math.min(100, parseInt(p.completion_pct || 0, 10)));
      return '<article style="border:1px solid var(--line);border-radius:12px;padding:16px;background:var(--white);display:flex;flex-direction:column;justify-content:space-between;gap:10px">' +
        '<div style="display:grid;gap:8px">' +
          '<div class="row between">' +
            JanUI.pill(p.status) +
            '<strong>' + pct + '%</strong>' +
          '</div>' +
          '<h3 style="margin:2px 0;font-size:1.02rem">' + JanUI.esc(p.title) + '</h3>' +
          '<div class="minor">' + JanUI.esc(p.department_label || '-') + (p.ward_name ? ' · ' + JanUI.esc(p.ward_name) : '') + '</div>' +
          '<div style="height:7px;background:var(--soft);border-radius:99px;overflow:hidden"><div style="width:' + pct + '%;height:100%;background:var(--purple)"></div></div>' +
          (p.current_milestone ? '<div class="minor"><strong>Milestone:</strong> ' + JanUI.esc(p.current_milestone) + '</div>' : '') +
          '<div class="minor"><strong>Target Date:</strong> ' + JanUI.esc(JanUI.formatDate(p.target_on)) + '</div>' +
          '<div style="font-size:.88rem">' + JanUI.esc(p.details || '') + '</div>' +
        '</div>' +
        '<div><a class="btn small" href="work_view.php?id=' + encodeURIComponent(p.id) + '">View details</a></div>' +
      '</article>';
    }).join('');
  }

  JanPublic.init(function (slug) {
    if (!slug) return;
    grid.innerHTML = '<div class="minor">Loading public development works...</div>';
    JanApi.get('public/' + encodeURIComponent(slug) + '/content/projects').then(function (res) {
      allWorks = (res.ok && res.data && Array.isArray(res.data.items)) ? res.data.items : [];
      render();
    });
  });

  queryInput.addEventListener('input', render);
  document.getElementById('resetBtn').addEventListener('click', function () {
    queryInput.value = '';
    render();
  });
});
</script>

