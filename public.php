<?php
$base      = '';
$title     = 'Public Constituency Portal';
$public    = true;
$pubActive = 'home';
include __DIR__ . '/frontend/includes/header.php';
include __DIR__ . '/frontend/includes/public_nav.php';
?>
<div class="stack" style="gap:18px">
  <section class="public-hero">
    <div class="overline" id="pubOfficeLabel">Public Services</div>
    <h1>Your constituency,<br>within reach.</h1>
    <p id="pubOfficeSub">Report a service issue, follow development in your ward, browse local job opportunities, and explore welfare assistance.</p>
    <div class="row" style="gap:10px">
      <a class="btn amber" href="request.php">+ Raise a request</a>
      <a class="btn" style="background:#fff;color:#241346;border-color:#fff" href="track.php">Track a request</a>
    </div>
  </section>

  <div class="grid-4">
    <div class="card stat">
      <div class="detail-label">Wards</div>
      <h2 id="statWards">-</h2>
    </div>
    <div class="card stat">
      <div class="detail-label">Public Works</div>
      <h2 id="statWorks">-</h2>
    </div>
    <div class="card stat">
      <div class="detail-label">Requests Received</div>
      <h2 id="statReceived">-</h2>
    </div>
    <div class="card stat">
      <div class="detail-label">Open Jobs</div>
      <h2 id="statJobs">-</h2>
    </div>
  </div>

  <section>
    <h2 style="margin:0 0 12px;font-size:1.15rem">Constituency services</h2>
    <div class="grid-4">
      <a class="pub-tile" href="request.php">
        <span class="pub-tile-icon"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></span>
        <strong>Raise a service request</strong>
        <span class="minor">Report a civic issue and receive a tracking reference.</span>
      </a>
      <a class="pub-tile" href="track.php">
        <span class="pub-tile-icon"><svg viewBox="0 0 24 24"><path d="M5 3h14v14H9l-4 4z"/><path d="M8 8h8M8 12h6"/></svg></span>
        <strong>Track your request</strong>
        <span class="minor">Check the latest public update using your reference.</span>
      </a>
      <a class="pub-tile" href="works.php">
        <span class="pub-tile-icon"><svg viewBox="0 0 24 24"><path d="M3 17l6-6 4 4 8-8"/><path d="M14 7h7v7"/></svg></span>
        <strong>Development works</strong>
        <span class="minor">Follow published public works and progress in your wards.</span>
      </a>
      <a class="pub-tile" href="jobs.php">
        <span class="pub-tile-icon"><svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/></svg></span>
        <strong>Job portal</strong>
        <span class="minor">Browse open local job opportunities and deadlines.</span>
      </a>
    </div>
  </section>

  <div class="grid-2">
    <section class="card">
      <div class="row between" style="margin-bottom:12px">
        <h3 class="section-title" style="margin:0">Development in your wards</h3>
        <a class="btn small" href="works.php">All works</a>
      </div>
      <div id="pubWorksPreview" class="stack minor">Loading...</div>
    </section>

    <section class="card">
      <div class="row between" style="margin-bottom:12px">
        <h3 class="section-title" style="margin:0">Latest job opportunities</h3>
        <a class="btn small" href="jobs.php">All jobs</a>
      </div>
      <div id="pubJobsPreview" class="stack minor">Loading...</div>
    </section>
  </div>

  <section class="pub-cta-band">
    <h2>Find your next step</h2>
    <p>Submit a service request to your constituency office, track an existing reference, or explore welfare schemes.</p>
    <div class="row" style="gap:10px">
      <a class="btn amber" href="request.php">+ Raise a request</a>
      <a class="btn" style="background:#fff;color:#241346;border-color:#fff" href="schemes.php">Welfare schemes</a>
    </div>
  </section>
</div>

</div>
</div>
<?php include __DIR__ . '/frontend/includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  function loadHome(slug) {
    if (!slug) return;
    JanApi.get('public/' + encodeURIComponent(slug) + '/home').then(function (res) {
      if (!res.ok || !res.data) return;
      var o = res.data.office || {};
      var s = res.data.summary || {};
      document.getElementById('pubOfficeLabel').textContent = (o.name || 'Constituency Office') + (o.representative_name ? ' · ' + o.representative_name : '');
      document.getElementById('statWards').textContent = String(s.wards ?? 0);
      document.getElementById('statWorks').textContent = String(s.public_works ?? 0);
      document.getElementById('statReceived').textContent = String(s.requests_received ?? 0);
      document.getElementById('statJobs').textContent = String(s.open_jobs ?? 0);
    });

    JanApi.get('public/' + encodeURIComponent(slug) + '/content/projects').then(function (res) {
      var box = document.getElementById('pubWorksPreview');
      var items = (res.ok && res.data && Array.isArray(res.data.items)) ? res.data.items.slice(0, 3) : [];
      if (!items.length) { box.textContent = 'No public development works published yet.'; return; }
      box.innerHTML = items.map(function (p) {
        var pct = Math.max(0, Math.min(100, parseInt(p.completion_pct || 0, 10)));
        return '<div style="border-bottom:1px solid var(--line);padding-bottom:10px">' +
          '<div class="row between" style="align-items:center">' +
            '<strong>' + JanUI.esc(p.title) + '</strong>' +
            '<a class="btn small" href="work_view.php?id=' + encodeURIComponent(p.id) + '" title="View ' + JanUI.esc(p.title) + '" aria-label="View ' + JanUI.esc(p.title) + '">' +
              '<svg style="width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:1.8;vertical-align:middle" viewBox="0 0 24 24"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>' +
            '</a>' +
          '</div>' +
          '<div class="minor" style="margin:2px 0 6px">' + JanUI.esc(p.ward_name || '-') + ' · ' + pct + '% complete</div>' +
          '<div style="height:6px;background:var(--soft);border-radius:99px;overflow:hidden"><div style="width:' + pct + '%;height:100%;background:var(--purple)"></div></div>' +
        '</div>';
      }).join('');
    });

    JanApi.get('public/' + encodeURIComponent(slug) + '/content/jobs').then(function (res) {
      var box = document.getElementById('pubJobsPreview');
      var items = (res.ok && res.data && Array.isArray(res.data.items)) ? res.data.items.slice(0, 3) : [];
      if (!items.length) { box.textContent = 'No open job opportunities right now.'; return; }
      box.innerHTML = items.map(function (j) {
        return '<div style="border-bottom:1px solid var(--line);padding-bottom:8px">' +
          '<strong>' + JanUI.esc(j.title) + '</strong>' +
          '<div class="minor">' + JanUI.esc(j.employer) + (j.ward_name ? ' · ' + JanUI.esc(j.ward_name) : '') +
          ' · ' + JanUI.esc(JanUI.formatDate(j.deadline_on)) + '</div>' +
        '</div>';
      }).join('');
    });
  }

  JanPublic.init(loadHome);
});
</script>

