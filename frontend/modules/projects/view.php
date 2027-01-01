<?php
$base   = '../../../';
$title  = 'View Development Work';
$active = 'projects';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Office &amp; Field · Development Work</div>
    <h1 id="pageTitle">Development Work</h1>
    <p id="pageSub">-</p>
  </div>
  <div class="row">
    <a class="btn primary" id="progressBtn" href="list.php">+ Record Progress</a>
    <button type="button" class="btn" id="pubBtn" hidden>Publish</button>
    <a class="btn" id="editBtn" href="list.php">Edit</a>
    <a class="btn" href="list.php">Back to Works</a>
  </div>
</div>

<div class="stack">
  <div class="card">
    <h3 class="section-title">1. Work Details</h3>
    <div id="progressBarWrap" style="margin-bottom:14px"></div>
    <div class="grid-2" id="detailGrid">
      <div class="minor">Loading development work...</div>
    </div>
    <div class="detail-item" style="margin-top:14px">
      <span class="detail-label">Details</span>
      <div class="detail-val" id="vDetails">-</div>
    </div>
  </div>

  <div class="card">
    <h3 class="section-title">2. Funding &amp; Delivery</h3>
    <div class="grid-2" id="fundingGrid">
      <div class="minor">Loading funding details...</div>
    </div>
  </div>

  <div class="card">
    <div class="row between" style="margin-bottom:12px">
      <h3 class="section-title" style="margin:0">3. Development Progress Timeline</h3>
      <a class="btn small primary" id="progressBtn2" href="list.php">+ Record Progress</a>
    </div>
    <div id="timelineBox" class="stack">
      <div class="minor">Loading progress timeline...</div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('editBtn').href = 'edit.php?id=' + encodeURIComponent(id);
  document.getElementById('progressBtn').href = 'progress.php?id=' + encodeURIComponent(id);
  document.getElementById('progressBtn2').href = 'progress.php?id=' + encodeURIComponent(id);

  var pubBtn = document.getElementById('pubBtn');
  var currentVer = '1';
  var currentPub = 'private';

  function downloadFile(fileId, fileName) {
    jQuery.ajax({
      url: '<?= $base ?>api/v1/files/' + encodeURIComponent(fileId) + '/download',
      method: 'GET',
      headers: { 'Authorization': 'Bearer ' + JanAuth.getToken() },
      xhrFields: { responseType: 'blob' },
      success: function (blob) {
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = fileName || ('document-' + fileId);
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
      },
      error: function () {
        JanUI.swalError('Download Failed', 'Unable to download supporting document.');
      }
    });
  }

  function formatMoney(v) {
    if (v === null || v === undefined || v === '') return '-';
    var n = Number(v);
    return isNaN(n) ? JanUI.esc(v) : '₹' + n.toLocaleString('en-IN', { maximumFractionDigits: 0 });
  }

  function loadPage() {
    Promise.all([
      JanApi.get('projects/' + encodeURIComponent(id)),
      JanApi.get('projects/' + encodeURIComponent(id) + '/progress')
    ]).then(function (results) {
      var pRes = results[0];
      var tlRes = results[1];
      var grid = document.getElementById('detailGrid');
      var fGrid = document.getElementById('fundingGrid');

      if (!pRes.ok || !pRes.data) {
        grid.innerHTML = '<div class="minor">' + JanUI.esc(pRes.message || 'Development work not found.') + '</div>';
        fGrid.innerHTML = '';
        return;
      }
      var p = pRes.data;
      currentVer = p.row_version || '1';
      currentPub = p.public_status || 'private';

      document.getElementById('pageTitle').textContent = p.title;
      document.getElementById('pageSub').textContent = (p.department_label || '') + (p.ward_name ? ' · ' + p.ward_name : '');

      pubBtn.hidden = false;
      pubBtn.textContent = (currentPub === 'published') ? 'Withdraw from Public' : 'Publish to Public';

      var pct = Math.max(0, Math.min(100, parseInt(p.completion_pct || 0, 10)));
      document.getElementById('progressBarWrap').innerHTML =
        '<div style="display:flex;justify-content:space-between;margin-bottom:4px"><span><strong>Physical Progress</strong></span><span><strong>' + pct + '%</strong></span></div>' +
        '<div style="height:10px;background:var(--soft);border-radius:99px;overflow:hidden"><div style="width:' + pct + '%;height:100%;background:var(--purple)"></div></div>';

      grid.innerHTML =
        '<div class="detail-item"><span class="detail-label">Status</span><div class="detail-val">' + JanUI.pill(p.status) + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Public Visibility</span><div class="detail-val">' + JanUI.pill(currentPub) + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Department</span><div class="detail-val">' + JanUI.esc(p.department_label || '-') + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Ward</span><div class="detail-val">' + JanUI.esc(p.ward_name || '-') + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Completion Target</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(p.target_on)) + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Current Milestone</span><div class="detail-val">' + JanUI.esc(p.current_milestone || '-') + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Supporting Document</span><div class="detail-val">' +
          (p.file_id ? '<button type="button" class="btn small" data-dl-id="' + JanUI.esc(p.file_id) + '" data-dl-name="' + JanUI.esc(p.file_name || 'document') + '">Download ' + JanUI.esc(p.file_name || 'Document') + '</button>' : '-') + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Updated</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(p.updated_at)) + '</div></div>';

      document.getElementById('vDetails').textContent = p.details || '-';

      fGrid.innerHTML =
        '<div class="detail-item"><span class="detail-label">Approved Budget</span><div class="detail-val">' + formatMoney(p.approved_budget) + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Recorded Spend</span><div class="detail-val">' + formatMoney(p.recorded_spend) + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Funding Source</span><div class="detail-val">' + JanUI.esc(p.funding_source || '-') + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Implementing Partner</span><div class="detail-val">' + JanUI.esc(p.implementing_partner || '-') + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Approval Reference</span><div class="detail-val">' + JanUI.esc(p.approval_reference || '-') + '</div></div>';

      var tlBox = document.getElementById('timelineBox');
      var items = (tlRes.ok && tlRes.data && Array.isArray(tlRes.data.items)) ? tlRes.data.items : [];
      if (!items.length) {
        tlBox.innerHTML = '<div class="minor">No progress updates recorded yet.</div>';
      } else {
        tlBox.innerHTML = items.map(function (u) {
          var docBtn = u.file_id
            ? '<button type="button" class="btn small" data-dl-id="' + JanUI.esc(u.file_id) + '" data-dl-name="' + JanUI.esc(u.file_name || 'evidence') + '">Download ' + JanUI.esc(u.file_name || 'Evidence') + '</button>'
            : '';

          return '<div style="border:1px solid var(--line);border-radius:12px;padding:14px;background:var(--bg)">' +
            '<div class="row between" style="margin-bottom:10px">' +
              '<div class="row" style="gap:8px">' +
                '<strong>' + JanUI.esc(JanUI.formatDate(u.inspection_on)) + '</strong>' +
                JanUI.pill(u.status) +
                '<span class="badge">' + JanUI.esc(String(u.completion_pct || 0)) + '%</span>' +
              '</div>' +
              '<div>' + docBtn + '</div>' +
            '</div>' +
            '<div class="grid-2">' +
              '<div class="detail-item"><span class="detail-label">Milestone Reached</span><div class="detail-val">' + JanUI.esc(u.milestone_reached || '-') + '</div></div>' +
              '<div class="detail-item"><span class="detail-label">Spend to Date</span><div class="detail-val">' + formatMoney(u.spend_to_date) + '</div></div>' +
              '<div class="detail-item"><span class="detail-label">Next Milestone</span><div class="detail-val">' + JanUI.esc(u.next_milestone || '-') + '</div></div>' +
              '<div class="detail-item"><span class="detail-label">Next Milestone Target</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(u.next_target_on)) + '</div></div>' +
              '<div class="detail-item"><span class="detail-label">Inspection Reference</span><div class="detail-val">' + JanUI.esc(u.inspection_reference || '-') + '</div></div>' +
              '<div class="detail-item"><span class="detail-label">Issue Severity</span><div class="detail-val">' + JanUI.esc(u.issue_severity || 'none') + '</div></div>' +
            '</div>' +
            '<div class="detail-item" style="margin-top:10px"><span class="detail-label">Evidence Note</span><div class="detail-val">' + JanUI.esc(u.evidence_note || '-') + '</div></div>' +
            (u.public_summary ? '<div class="detail-item" style="margin-top:8px"><span class="detail-label">Public Summary</span><div class="detail-val">' + JanUI.esc(u.public_summary) + '</div></div>' : '') +
          '</div>';
        }).join('');
      }

      document.querySelectorAll('button[data-dl-id]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          downloadFile(this.getAttribute('data-dl-id'), this.getAttribute('data-dl-name'));
        });
      });
    });
  }

  pubBtn.addEventListener('click', function () {
    var nextPub = (currentPub === 'published') ? 'withdrawn' : 'published';
    var verb = (nextPub === 'published') ? 'Publish' : 'Withdraw';
    JanUI.swalConfirm(verb + ' Development Work?', 'Set public visibility to "' + nextPub + '".', 'Yes, ' + verb).then(function (r) {
      if (!r.isConfirmed) return;
      JanApi.post('projects/' + encodeURIComponent(id) + '/publication', { public_status: nextPub }, { 'If-Match': '"' + currentVer + '"' }).then(function (res) {
        if (!res.ok) {
          JanUI.swalError('Failed', res.message || 'Unable to update public status.');
          return;
        }
        JanUI.swalSuccess('Updated', 'Public visibility is now ' + nextPub + '.');
        loadPage();
      });
    });
  });

  loadPage();
});
</script>
