<?php
$base      = '';
$title     = 'Welfare Schemes';
$public    = true;
$pubActive = 'schemes';
include __DIR__ . '/frontend/includes/header.php';
include __DIR__ . '/frontend/includes/public_nav.php';
?>
<div class="stack" style="gap:16px">
  <div class="page-banner" style="margin-bottom:0">
    <div>
      <div class="overline">Public Web</div>
      <h1>Welfare schemes</h1>
      <p>Check eligibility criteria, required documents, and application deadlines across all constituencies.</p>
    </div>
  </div>

  <div class="card">
    <div class="filters-bar">
      <div class="filter-search">
        <input type="text" id="filterQuery" placeholder="Search by scheme title, category, constituency, or eligibility...">
      </div>
      <button type="button" class="btn" id="resetBtn">Reset filters</button>
    </div>

    <div id="pubSchemesGrid" class="grid-3">
      <div class="minor">Loading welfare schemes...</div>
    </div>
  </div>
</div>

</div>
</div>
<?php include __DIR__ . '/frontend/includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var grid = document.getElementById('pubSchemesGrid');
  var queryInput = document.getElementById('filterQuery');
  var allSchemes = [];

  function render() {
    var q = queryInput.value.trim().toLowerCase();
    var list = allSchemes.filter(function (s) {
      if (!q) return true;
      var hay = [s.title, s.service_category, s.constituency_name, s.eligibility, s.required_documents, s.details].join(' ').toLowerCase();
      return hay.indexOf(q) !== -1;
    });

    if (!list.length) {
      grid.innerHTML = '<div class="minor">No active welfare schemes match your search.</div>';
      return;
    }

    grid.innerHTML = list.map(function (s) {
      var appLink = s.application_link
        ? '<a class="btn small primary" href="' + JanUI.esc(s.application_link) + '" target="_blank" rel="noopener">Apply Online</a>'
        : '';
      return '<article style="border:1px solid var(--line);border-radius:12px;padding:16px;background:var(--white);display:flex;flex-direction:column;justify-content:space-between;gap:10px">' +
        '<div>' +
          '<div class="row between" style="margin-bottom:6px">' +
            '<span class="badge active">' + JanUI.esc(s.service_category || 'Welfare') + '</span>' +
            (s.constituency_name ? '<small class="minor">' + JanUI.esc(s.constituency_name) + '</small>' : '') +
          '</div>' +
          '<h3 style="margin:4px 0 6px;font-size:1.02rem">' + JanUI.esc(s.title) + '</h3>' +
          '<div style="font-size:.88rem;margin-bottom:6px">' + JanUI.esc(s.details || '') + '</div>' +
          '<div class="minor"><strong>Eligibility:</strong> ' + JanUI.esc(s.eligibility || 'Contact constituency service desk.') + '</div>' +
          '<div class="minor" style="margin-top:4px"><strong>Documents:</strong> ' + JanUI.esc(s.required_documents || '-') + '</div>' +
          (s.deadline_on ? '<div class="minor" style="margin-top:4px"><strong>Deadline:</strong> ' + JanUI.esc(JanUI.formatDate(s.deadline_on)) + '</div>' : '') +
        '</div>' +
        (appLink ? '<div>' + appLink + '</div>' : '') +
      '</article>';
    }).join('');
  }

  JanPublic.init(function (slug) {
    if (!slug) return;
    grid.innerHTML = '<div class="minor">Loading welfare schemes...</div>';
    JanApi.get('public/' + encodeURIComponent(slug) + '/content/schemes').then(function (res) {
      allSchemes = (res.ok && res.data && Array.isArray(res.data.items)) ? res.data.items : [];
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
