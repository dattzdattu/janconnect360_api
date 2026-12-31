<?php
$base   = '../../../';
$title  = 'View Household';
$active = 'households';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline" id="hhOverline">Citizen Services · Household</div>
    <h1 id="hhTitle">Loading Household...</h1>
    <p id="hhSub">-</p>
  </div>
  <div class="row">
    <a class="btn" id="editHhBtn" href="list.php">Edit Household</a>
    <a class="btn primary" id="linkMemberBtn" href="list.php">+ Link Member</a>
    <a class="btn" href="list.php">Back to Households</a>
  </div>
</div>

<div class="stack">
  <div class="card">
    <div class="grid-2">
      <div class="detail-item"><span class="detail-label">Reference</span><div class="detail-val" id="vRef">-</div></div>
      <div class="detail-item"><span class="detail-label">Verification Status</span><div class="detail-val" id="vStatus">-</div></div>
      <div class="detail-item"><span class="detail-label">Household Label</span><div class="detail-val" id="vLabel">-</div></div>
      <div class="detail-item"><span class="detail-label">Ward</span><div class="detail-val" id="vWard">-</div></div>
      <div class="detail-item"><span class="detail-label">Verified Members</span><div class="detail-val" id="vMemberCount">0</div></div>
      <div class="detail-item"><span class="detail-label">Landmark</span><div class="detail-val" id="vLandmark">-</div></div>
    </div>
    <div class="detail-item" style="margin-top:14px">
      <span class="detail-label">Office Service Note</span>
      <div class="detail-val" id="vNote">-</div>
    </div>
  </div>

  <div class="card">
    <div class="row between" style="margin-bottom:10px">
      <h2>Household Members</h2>
      <div class="row">
        <a class="btn small" id="reviewMemberBtn" href="list.php" hidden>Review Membership</a>
        <a class="btn small" id="connectFamilyBtn" href="list.php" hidden>+ Verify Family Connection</a>
      </div>
    </div>
    <div class="tablewrap">
      <table class="table">
        <thead>
          <tr>
            <th>Citizen Ref</th>
            <th>Name</th>
            <th>Relationship</th>
            <th>Linked Since</th>
          </tr>
        </thead>
        <tbody id="membersTbody">
          <tr><td colspan="4" class="minor">Loading members...</td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card" id="pendingProposalsCard" hidden>
    <h2>Pending Link Proposals</h2>
    <div class="tablewrap" style="margin-top:10px">
      <table class="table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Citizen</th>
            <th>Action</th>
            <th>Relationship</th>
            <th>Note</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="reviewsTbody">
          <tr><td colspan="7" class="minor">Loading proposals...</td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h2>Family &amp; Household Connections</h2>
    <div class="tiles" id="memberCardsGrid" style="margin-top:10px" hidden></div>
    <div class="tablewrap" style="margin-top:10px">
      <table class="table">
        <thead>
          <tr>
            <th>First Citizen</th>
            <th>Relationship</th>
            <th>Second Citizen</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody id="familyTbody">
          <tr><td colspan="4" class="minor">Loading family connections...</td></tr>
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

  document.getElementById('editHhBtn').href = 'edit.php?id=' + encodeURIComponent(id);
  document.getElementById('linkMemberBtn').href = 'link.php?id=' + encodeURIComponent(id);
  document.getElementById('reviewMemberBtn').href = 'member.php?id=' + encodeURIComponent(id);
  document.getElementById('connectFamilyBtn').href = 'connect.php?id=' + encodeURIComponent(id);

  JanApi.get('households/' + encodeURIComponent(id)).then(function (res) {
    if (!res.ok || !res.data) {
      JanUI.swalError('Not Found', res.message || 'Household not found.');
      return;
    }
    var h = res.data;
    var members = Array.isArray(h.active_members) ? h.active_members : [];

    document.getElementById('hhOverline').textContent = 'Citizen Services · ' + h.household_ref;
    document.getElementById('hhTitle').textContent = h.label;
    document.getElementById('hhSub').textContent = (h.ward_name || '') + (h.landmark ? ' · ' + h.landmark : '');

    document.getElementById('vRef').textContent = h.household_ref;
    document.getElementById('vStatus').innerHTML = JanUI.pill(h.verification_status);
    document.getElementById('vLabel').textContent = h.label;
    document.getElementById('vWard').textContent = h.ward_name || h.ward_id || '-';
    document.getElementById('vMemberCount').textContent = String(members.length);
    document.getElementById('vLandmark').textContent = h.landmark || '-';
    document.getElementById('vNote').textContent = h.office_note || '-';

    document.getElementById('reviewMemberBtn').hidden = members.length === 0;
    document.getElementById('connectFamilyBtn').hidden = members.length < 2;

    var tbody = document.getElementById('membersTbody');
    var cardsGrid = document.getElementById('memberCardsGrid');
    if (members.length === 0) {
      tbody.innerHTML = '<tr><td colspan="4" class="minor">No verified members linked yet.</td></tr>';
      cardsGrid.hidden = true;
    } else {
      tbody.innerHTML = members.map(function (m) {
        return '<tr>' +
          '<td><code>' + JanUI.esc(m.resident_ref) + '</code></td>' +
          '<td><a href="../citizens/view.php?id=' + encodeURIComponent(m.resident_id) + '"><strong>' + JanUI.esc(m.display_name) + '</strong></a></td>' +
          '<td>' + JanUI.esc(m.relationship_code) + '</td>' +
          '<td>' + JanUI.formatDate(m.valid_from) + '</td>' +
        '</tr>';
      }).join('');

      cardsGrid.hidden = false;
      cardsGrid.innerHTML = members.map(function (m) {
        return '<div class="card" style="padding:14px;box-shadow:none">' +
          '<strong style="display:block;margin-bottom:4px">' + JanUI.esc(m.display_name) + '</strong>' +
          '<small class="minor" style="display:block;margin-bottom:10px">' + JanUI.esc(m.resident_ref) + ' · ' + JanUI.esc(m.relationship_code) + '</small>' +
          '<a class="btn small" href="../citizens/view.php?id=' + encodeURIComponent(m.resident_id) + '">View citizen profile</a>' +
        '</div>';
      }).join('');
    }
  });

  JanApi.get('household-reviews?status=pending').then(function (res) {
    var card = document.getElementById('pendingProposalsCard');
    var tbody = document.getElementById('reviewsTbody');
    if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
      card.hidden = true;
      return;
    }
    var items = res.data.items.filter(function (r) {
      return String(r.household_id) === String(id) && r.status === 'pending';
    });
    if (items.length === 0) {
      card.hidden = true;
      return;
    }
    card.hidden = false;
    tbody.innerHTML = items.map(function (r) {
      return '<tr>' +
        '<td>' + JanUI.formatDate(r.created_at) + '</td>' +
        '<td>' + JanUI.esc(r.resident_name || r.resident_ref) + '</td>' +
        '<td>' + JanUI.esc(r.action) + '</td>' +
        '<td>' + JanUI.esc(r.relationship_code) + '</td>' +
        '<td>' + JanUI.esc(r.verification_note || '-') + '</td>' +
        '<td>' + JanUI.pill(r.status) + '</td>' +
        '<td><a class="btn small primary" href="review.php?id=' + encodeURIComponent(r.id) + '">Review</a></td>' +
      '</tr>';
    }).join('');
  });

  JanApi.get('family-connections').then(function (res) {
    var tbody = document.getElementById('familyTbody');
    if (!res.ok || !res.data || !Array.isArray(res.data.items)) return;
    var items = res.data.items.filter(function (f) { return String(f.household_id) === String(id); });
    if (items.length === 0) {
      tbody.innerHTML = '<tr><td colspan="4" class="minor">No family connections recorded.</td></tr>';
      return;
    }
    tbody.innerHTML = items.map(function (f) {
      return '<tr>' +
        '<td><strong>' + JanUI.esc(f.first_name) + '</strong></td>' +
        '<td>' + JanUI.esc(f.relationship_code) + '</td>' +
        '<td><strong>' + JanUI.esc(f.second_name) + '</strong></td>' +
        '<td>' + JanUI.pill(f.status) + '</td>' +
      '</tr>';
    }).join('');
  });
});
</script>
