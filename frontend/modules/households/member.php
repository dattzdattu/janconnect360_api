<?php
$base   = '../../../';
$title  = 'Review Membership';
$active = 'households';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Households</div>
    <h1 id="memHeading">Review Current Membership</h1>
    <p>Update a verified member's relationship or end their household membership.</p>
  </div>
  <div class="row">
    <a class="btn" id="backViewBtn" href="list.php">Back to Household</a>
  </div>
</div>

<div class="card">
  <form id="memberForm" class="stack" novalidate>
    <div class="form-alert" data-form-alert hidden></div>

    <div class="grid-2">
      <label>
        <span>Verified Member <span class="req">*</span></span>
        <select name="resident_id" id="memberSelect" required>
          <option value="">Loading members...</option>
        </select>
      </label>

      <label>
        <span>Action <span class="req">*</span></span>
        <select name="action" id="actionSelect" required>
          <option value="change_relationship">Update Relationship</option>
          <option value="end">End Membership</option>
        </select>
      </label>

      <label id="relWrap">
        <span>New Relationship <span class="req">*</span></span>
        <select name="relationship_code" required>
          <option value="member">Member</option>
          <option value="head">Head of Household</option>
          <option value="spouse">Partner / Spouse</option>
          <option value="parent">Parent</option>
          <option value="child">Child</option>
          <option value="sibling">Sibling</option>
          <option value="other">Other Relative</option>
        </select>
      </label>
    </div>

    <label>
      <span>Review Note <span class="req">*</span></span>
      <textarea name="verification_note" maxlength="2000" placeholder="Confirm change with household..." required></textarea>
    </label>

    <div class="row">
      <button type="submit" class="btn primary" id="saveMemberBtn">Submit Change</button>
      <a class="btn" id="cancelBtn" href="list.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  var viewHref = 'view.php?id=' + encodeURIComponent(id);
  document.getElementById('backViewBtn').href = viewHref;
  document.getElementById('cancelBtn').href = viewHref;

  var form = document.getElementById('memberForm');
  var btn = document.getElementById('saveMemberBtn');
  var memSel = document.getElementById('memberSelect');
  var actSel = document.getElementById('actionSelect');
  var relWrap = document.getElementById('relWrap');

  function toggleRel() {
    relWrap.hidden = actSel.value === 'end';
  }
  if (window.jQuery) jQuery(actSel).on('change', toggleRel);
  else actSel.addEventListener('change', toggleRel);

  JanApi.get('households/' + encodeURIComponent(id)).then(function (res) {
    if (!res.ok || !res.data) return;
    document.getElementById('memHeading').textContent = 'Review Membership · ' + res.data.label;
    var members = res.data.active_members || [];
    memSel.innerHTML = '<option value="">Select verified member...</option>' + members.map(function (m) {
      return '<option value="' + JanUI.esc(m.resident_id) + '">' + JanUI.esc(m.resident_ref + ' · ' + m.display_name + ' (' + m.relationship_code + ')') + '</option>';
    }).join('');
    if (window.jQuery) jQuery(memSel).trigger('change.select2');
  });

  function ensureConsent(residentId) {
    return JanApi.get('residents/' + encodeURIComponent(residentId) + '/consents').then(function (res) {
      var items = (res.ok && res.data && Array.isArray(res.data.items)) ? res.data.items : [];
      var existing = items.find(function (c) { return c.purpose === 'household_link' && c.decision === 'granted'; });
      if (existing) return existing.id;
      return JanApi.post('residents/' + encodeURIComponent(residentId) + '/consents', {
        purpose: 'household_link',
        decision: 'granted',
        channel: 'office',
        notice_version: 'v1.0',
        source: 'office_assisted'
      }).then(function (cRes) {
        return (cRes.ok && cRes.data) ? cRes.data.id : null;
      });
    });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!JanValidate.checkForm(form, {
      resident_id: { required: true, label: 'Verified Member' },
      verification_note: { required: true, label: 'Review Note' }
    })) return;

    btn.disabled = true;
    btn.textContent = 'Submitting...';
    var residentId = parseInt(memSel.value, 10);

    ensureConsent(residentId).then(function (consentId) {
      if (!consentId) {
        btn.disabled = false;
        btn.textContent = 'Submit Change';
        JanValidate.showAlert(form, 'Could not record household_link consent.', 'error');
        return;
      }
      JanApi.post('households/' + encodeURIComponent(id) + '/membership-proposals', {
        resident_id: residentId,
        action: actSel.value,
        relationship_code: actSel.value === 'end' ? 'ended' : form.relationship_code.value,
        consent_id: consentId,
        verification_note: form.verification_note.value.trim()
      }).then(function (res) {
        btn.disabled = false;
        btn.textContent = 'Submit Change';
        if (!res.ok) {
          JanValidate.showErrors(form, res.errors, res.message || 'Unable to submit change.');
          return;
        }
        JanUI.swalSuccess('Submitted', 'Membership change submitted for independent review.').then(function () {
          location.href = viewHref;
        });
      });
    });
  });
});
</script>

