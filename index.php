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
    <div class="overline">Public Services · All Constituencies</div>
    <h1>Your constituency,<br>within reach.</h1>
    <p>Report a service issue, track your request, browse local job opportunities, and explore welfare assistance from one place.</p>
    <div class="row" style="gap:10px">
      <a class="btn amber" href="request.php">+ Raise a request</a>
      <a class="btn" style="background:#fff;color:#241346;border-color:#fff" href="track.php">Track a request</a>
    </div>
  </section>

  <div class="grid-4">
    <div class="card stat">
      <div class="detail-label">Constituencies</div>
      <h2 id="statConstituencies">-</h2>
    </div>
    <div class="card stat">
      <div class="detail-label">Wards</div>
      <h2 id="statWards">-</h2>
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
      <a class="pub-tile" href="jobs.php">
        <span class="pub-tile-icon"><svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/></svg></span>
        <strong>Job portal</strong>
        <span class="minor">Browse open local job opportunities and application deadlines.</span>
      </a>
      <a class="pub-tile" href="schemes.php">
        <span class="pub-tile-icon"><svg viewBox="0 0 24 24"><path d="M12 21s-7-4.35-9.33-8.36C.52 8.95 2.75 4 6.84 4c2.1 0 3.74 1.15 5.16 2.8C13.42 5.15 15.06 4 17.16 4c4.09 0 6.32 4.95 4.17 8.64C19 16.65 12 21 12 21z"/></svg></span>
        <strong>Find a welfare scheme</strong>
        <span class="minor">See support criteria, required documents, and deadlines.</span>
      </a>
    </div>
  </section>

  <div class="grid-2">
    <section class="card">
      <div class="row between" style="margin-bottom:12px">
        <h3 class="section-title" style="margin:0">Latest job opportunities</h3>
        <a class="btn small" href="jobs.php">All jobs</a>
      </div>
      <div id="pubJobsPreview" class="stack minor">Loading...</div>
    </section>

    <section class="card">
      <div class="row between" style="margin-bottom:12px">
        <h3 class="section-title" style="margin:0">Active welfare schemes</h3>
        <a class="btn small" href="schemes.php">All schemes</a>
      </div>
      <div id="pubSchemesPreview" class="stack minor">Loading...</div>
    </section>
  </div>

  <section class="pub-cta-band">
    <h2>Find your next step</h2>
    <p>Submit a service request to your constituency office, track an existing reference, or explore open local opportunities.</p>
    <div class="row" style="gap:10px">
      <a class="btn amber" href="request.php">+ Raise a request</a>
      <a class="btn" style="background:#fff;color:#241346;border-color:#fff" href="track.php">Track your request</a>
    </div>
  </section>
</div>

</div>
<?php include __DIR__ . '/frontend/includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  JanApi.get('public/all/home').then(function (res) {
    if (!res.ok || !res.data || !res.data.summary) return;
    var s = res.data.summary;
    document.getElementById('statConstituencies').textContent = String(s.constituencies ?? 0);
    document.getElementById('statWards').textContent = String(s.wards ?? 0);
    document.getElementById('statReceived').textContent = String(s.requests_received ?? 0);
    document.getElementById('statJobs').textContent = String(s.open_jobs ?? 0);
  });

  JanApi.get('public/all/content/jobs').then(function (res) {
    var box = document.getElementById('pubJobsPreview');
    var items = (res.ok && res.data && Array.isArray(res.data.items)) ? res.data.items.slice(0, 3) : [];
    if (!items.length) { box.textContent = 'No open job opportunities right now.'; return; }
    box.innerHTML = items.map(function (j) {
      return '<div style="border-bottom:1px solid var(--line);padding-bottom:8px">' +
        '<strong>' + JanUI.esc(j.title) + '</strong>' +
        '<div class="minor">' + JanUI.esc(j.employer) +
        (j.constituency_name ? ' · ' + JanUI.esc(j.constituency_name) : '') +
        (j.ward_name ? ' · ' + JanUI.esc(j.ward_name) : '') +
        ' · ' + JanUI.esc(JanUI.formatDate(j.deadline_on)) + '</div>' +
      '</div>';
    }).join('');
  });

  JanApi.get('public/all/content/schemes').then(function (res) {
    var box = document.getElementById('pubSchemesPreview');
    var items = (res.ok && res.data && Array.isArray(res.data.items)) ? res.data.items.slice(0, 3) : [];
    if (!items.length) { box.textContent = 'No active welfare schemes listed right now.'; return; }
    box.innerHTML = items.map(function (s) {
      return '<div style="border-bottom:1px solid var(--line);padding-bottom:8px">' +
        '<strong>' + JanUI.esc(s.title) + '</strong>' +
        '<div class="minor">' + JanUI.esc(s.service_category || '') +
        (s.constituency_name ? ' · ' + JanUI.esc(s.constituency_name) : '') +
        (s.deadline_on ? ' · ' + JanUI.esc(JanUI.formatDate(s.deadline_on)) : '') + '</div>' +
      '</div>';
    }).join('');
  });
});
</script>
