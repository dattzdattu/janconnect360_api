<?php
$base   = '../../../';
$title  = 'View Request';
$active = 'requests';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline" id="reqRefOverline">Citizen Services · Request</div>
    <h1 id="reqTitle">Loading Request...</h1>
    <p id="reqSubtitle">-</p>
  </div>
  <div class="row">
    <a class="btn primary" id="updateReqBtn" href="list.php">Update Request</a>
    <a class="btn" href="list.php">Back to Requests</a>
  </div>
</div>

<div class="stack">
  <div class="card">
    <div class="grid-2">
      <div class="detail-item"><span class="detail-label">Reference</span><div class="detail-val" id="vRef">-</div></div>
      <div class="detail-item"><span class="detail-label">Status</span><div class="detail-val" id="vStatus">-</div></div>
      <div class="detail-item"><span class="detail-label">Category</span><div class="detail-val" id="vCategory">-</div></div>
      <div class="detail-item"><span class="detail-label">Ward</span><div class="detail-val" id="vWard">-</div></div>
      <div class="detail-item"><span class="detail-label">Priority</span><div class="detail-val" id="vPriority">-</div></div>
      <div class="detail-item"><span class="detail-label">Assigned To</span><div class="detail-val" id="vOwner">-</div></div>
      <div class="detail-item"><span class="detail-label">Due Date</span><div class="detail-val" id="vDue">-</div></div>
      <div class="detail-item"><span class="detail-label">Created</span><div class="detail-val" id="vCreated">-</div></div>
      <div class="detail-item"><span class="detail-label">Landmark / Location</span><div class="detail-val" id="vLandmark">-</div></div>
      <div class="detail-item"><span class="detail-label">Preferred Contact Channel</span><div class="detail-val" id="vChannel">-</div></div>
      <div class="detail-item"><span class="detail-label">Dept Reference</span><div class="detail-val" id="vDeptRef">-</div></div>
      <div class="detail-item" id="vAttachWrap" hidden><span class="detail-label">Supporting Document</span><div class="detail-val" id="vAttachments"></div></div>
    </div>
    <div class="detail-item" style="margin-top:14px">
      <span class="detail-label">Description</span>
      <div class="detail-val" id="vDesc" style="font-weight:500;white-space:pre-line">-</div>
    </div>
    <div class="detail-item" id="vResBox" style="margin-top:12px" hidden>
      <span class="detail-label">Resolution Outcome</span>
      <div class="detail-val" id="vResolution">-</div>
    </div>
  </div>

  <div class="card">
    <h2>Request History</h2>
    <div class="tablewrap" style="margin-top:10px">
      <table class="table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Event</th>
            <th>Status</th>
            <th>Actor</th>
            <th>Note</th>
          </tr>
        </thead>
        <tbody id="timelineTbody">
          <tr><td colspan="5" class="minor">Loading history...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('updateReqBtn').href = 'edit.php?id=' + encodeURIComponent(id);

  function extractAttachments(text) {
    var list = [];
    var re = /\[Attachment #(\d+):\s*([^\]]+)\]/g;
    var m;
    while ((m = re.exec(text || '')) !== null) {
      list.push({ id: m[1], name: m[2].trim() });
    }
    return list;
  }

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

  var allAttachments = [];

  function renderAttachments() {
    var wrap = document.getElementById('vAttachWrap');
    var box = document.getElementById('vAttachments');
    if (allAttachments.length === 0) {
      wrap.hidden = true;
      return;
    }
    wrap.hidden = false;
    box.innerHTML = allAttachments.map(function (a) {
      return '<button type="button" class="btn small" data-dl-id="' + JanUI.esc(a.id) + '" data-dl-name="' + JanUI.esc(a.name) + '" style="margin-right:6px;margin-bottom:4px">' + JanUI.esc(a.name) + '</button>';
    }).join('');
    var btns = box.querySelectorAll('button[data-dl-id]');
    for (var i = 0; i < btns.length; i++) {
      btns[i].addEventListener('click', function () {
        downloadFile(this.getAttribute('data-dl-id'), this.getAttribute('data-dl-name'));
      });
    }
  }

  JanApi.get('cases/' + encodeURIComponent(id)).then(function (res) {
    if (!res.ok || !res.data) {
      JanUI.swalError('Not Found', res.message || 'Request not found.');
      return;
    }
    var c = res.data;
    document.getElementById('reqRefOverline').textContent = 'Citizen Services · ' + c.reference;
    document.getElementById('reqTitle').textContent = c.title;
    document.getElementById('reqSubtitle').textContent = (c.category_label || '') + (c.ward_name ? ' · ' + c.ward_name : '');

    document.getElementById('vRef').textContent = c.reference;
    document.getElementById('vStatus').innerHTML = JanUI.pill(c.status);
    document.getElementById('vCategory').textContent = c.category_label || '-';
    document.getElementById('vWard').textContent = c.ward_name || '-';
    document.getElementById('vPriority').innerHTML = JanUI.pill(c.priority);
    document.getElementById('vOwner').textContent = c.owner_name || 'Unassigned';
    document.getElementById('vDue').innerHTML = c.follow_up_due_at
      ? (JanUI.formatDate(c.follow_up_due_at) + (c.overdue ? ' <span class="pill bad">Overdue</span>' : ''))
      : '-';
    document.getElementById('vCreated').textContent = JanUI.formatDate(c.created_at);
    document.getElementById('vLandmark').textContent = c.landmark || '-';
    document.getElementById('vChannel').textContent = (c.preferred_channel || '-').replace(/_/g, ' ');
    document.getElementById('vDeptRef').textContent = c.department_reference || '-';
    document.getElementById('vDesc').textContent = (c.description || '-').replace(/\n*\[Attachment #\d+:[^\]]+\]/g, '').trim() || '-';

    allAttachments = allAttachments.concat(extractAttachments(c.description));
    renderAttachments();

    if (c.resolution_outcome) {
      document.getElementById('vResBox').hidden = false;
      document.getElementById('vResolution').textContent = c.resolution_outcome;
    }
  });

  JanApi.get('cases/' + encodeURIComponent(id) + '/timeline').then(function (res) {
    var tbody = document.getElementById('timelineTbody');
    if (!res.ok || !res.data || !Array.isArray(res.data.items)) return;
    var items = res.data.items;
    if (items.length === 0) {
      tbody.innerHTML = '<tr><td colspan="5" class="minor">No history updates yet.</td></tr>';
      return;
    }
    items.forEach(function (it) {
      allAttachments = allAttachments.concat(extractAttachments(it.note));
    });
    renderAttachments();

    tbody.innerHTML = items.map(function (it) {
      return '<tr>' +
        '<td>' + JanUI.formatDate(it.created_at) + '</td>' +
        '<td><strong>' + JanUI.esc(it.event_type.replace(/_/g, ' ')) + '</strong></td>' +
        '<td>' + (it.to_status ? JanUI.pill(it.to_status) : '-') + '</td>' +
        '<td>' + JanUI.esc(it.actor_name || '-') + '</td>' +
        '<td>' + JanUI.esc(it.note || '-') + '</td>' +
      '</tr>';
    }).join('');
  });
});
</script>
