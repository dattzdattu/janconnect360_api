<?php
$base   = '../../../';
$title  = 'Review Household Link';
$active = 'households';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Household Review</div>
    <h1>Review Household Link</h1>
    <p>Verify consent and relationship details before approving or rejecting.</p>
  </div>
  <div class="row">
    <a class="btn" href="list.php">Back to Households</a>
  </div>
</div>

<div class="stack">
  <div class="card">
    <div class="grid-2">
      <div class="detail-item"><span class="detail-label">Household</span><div class="detail-val" id="rHousehold">-</div></div>
      <div class="detail-item"><span class="detail-label">Citizen</span><div class="detail-val" id="rCitizen">-</div></div>
      <div class="detail-item"><span class="detail-label">Action</span><div class="detail-val" id="rAction">-</div></div>
      <div class="detail-item"><span class="detail-label">Relationship</span><div class="detail-val" id="rRel">-</div></div>
      <div class="detail-item"><span class="detail-label">Status</span><div class="detail-val" id="rStatus">-</div></div>
      <div class="detail-item"><span class="detail-label">Submitted</span><div class="detail-val" id="rDate">-</div></div>
    </div>
    <div class="detail-item" style="margin-top:14px">
      <span class="detail-label">Submitted Note</span>
      <div class="detail-val" id="rNote">-</div>
    </div>
  </div>

  <div class="card">
    <form id="reviewForm" class="stack" novalidate>
      <div class="form-alert" data-form-alert hidden></div>

      <div class="grid-2">
        <label>
          <span>Review Decision <span class="req">*</span></span>
          <select name="decision" id="decisionSelect" required>
            <option value="approved">Approve Link</option>
            <option value="rejected">Reject Link</option>
          </select>
        </label>
      </div>

      <label>
        <span>Review Note <span class="req">*</span></span>
        <textarea name="review_note" maxlength="2000" placeholder="Enter verification notes..." required></textarea>
      </label>

      <div class="row">
        <button type="submit" class="btn primary" id="saveReviewBtn">Save Review</button>
        <a class="btn" id="cancelBtn" href="list.php">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  var form = document.getElementById('reviewForm');
  var btn = document.getElementById('saveReviewBtn');
  var decSel = document.getElementById('decisionSelect');
  var currentRev = null;

  JanApi.get('household-reviews').then(function (res) {
    if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
      JanValidate.showAlert(form, 'Unable to load review details.', 'error');
      return;
    }
    var rev = res.data.items.find(function (x) { return String(x.id) === String(id); });
    if (!rev) {
      JanValidate.showAlert(form, 'Household review not found.', 'error');
      return;
    }
    currentRev = rev;
    document.getElementById('cancelBtn').href = 'view.php?id=' + encodeURIComponent(rev.household_id);

    document.getElementById('rHousehold').textContent = rev.household_ref || rev.household_id;
    document.getElementById('rCitizen').textContent = (rev.resident_name || '') + ' (' + (rev.resident_ref || rev.resident_id) + ')';
    document.getElementById('rAction').textContent = rev.action;
    document.getElementById('rRel').textContent = rev.relationship_code;
    document.getElementById('rStatus').innerHTML = JanUI.pill(rev.status);
    document.getElementById('rDate').textContent = JanUI.formatDate(rev.created_at);
    document.getElementById('rNote').textContent = rev.verification_note || '-';
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!currentRev) return;
    if (!JanValidate.checkForm(form, { review_note: { required: true, label: 'Review Note' } })) return;

    btn.disabled = true;
    btn.textContent = 'Saving...';

    JanApi.post('household-reviews/' + encodeURIComponent(id) + '/decision', {
      decision: decSel.value,
      review_note: form.review_note.value.trim()
    }, { 'If-Match': '"' + currentRev.row_version + '"' }).then(function (res) {
      btn.disabled = false;
      btn.textContent = 'Save Review';
      if (!res.ok) {
        JanValidate.showErrors(form, res.errors, res.message || 'Unable to save review.');
        return;
      }
      JanUI.swalSuccess('Saved', 'Membership proposal ' + decSel.value + '.').then(function () {
        location.href = 'view.php?id=' + encodeURIComponent(currentRev.household_id);
      });
    });
  });
});
</script>

