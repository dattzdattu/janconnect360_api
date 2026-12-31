<?php
$base   = '../../../';
$title  = 'Link Household Member';
$active = 'households';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Households</div>
    <h1 id="linkHeading">Link Household Member</h1>
    <p>Propose adding a citizen to this household. An independent reviewer must approve.</p>
  </div>
  <div class="row">
    <a class="btn" id="backViewBtn" href="list.php">Back to Household</a>
  </div>
</div>

<div class="card">
  <form id="linkMemberForm" class="stack" novalidate>
    <div class="form-alert" data-form-alert hidden></div>

    <div class="grid-2">
      <label>
        <span>Citizen <span class="req">*</span></span>
        <select name="resident_id" id="residentSelect" required>
          <option value="">Loading citizens...</option>
        </select>
      </label>

      <label>
        <span>Relationship <span class="req">*</span></span>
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

      <label>
        <span>Consent Source <span class="req">*</span></span>
        <select name="consent_source" required>
          <option value="office_assisted">In-person service desk</option>
          <option value="self">Citizen submitted request</option>
          <option value="consent_form">Reviewed consent form</option>
        </select>
      </label>
    </div>

    <label>
      <span>Verification Note <span class="req">*</span></span>
      <textarea name="verification_note" maxlength="2000" placeholder="Record how consent and relationship were verified..." required></textarea>
    </label>

    <label style="display:flex;align-items:center;gap:8px;font-weight:550;cursor:pointer">
      <input type="checkbox" name="confirmed" id="consentConfirmed" style="width:16px;min-height:16px">
      <span>The resident or guardian consented to the proposed link. <span class="req">*</span></span>
    </label>

    <div class="row">
      <button type="submit" class="btn primary" id="submitLinkBtn">Submit for Review</button>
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

  var form = document.getElementById('linkMemberForm');
  var btn = document.getElementById('submitLinkBtn');
  var resSel = document.getElementById('residentSelect');

  JanApi.get('households/' + encodeURIComponent(id)).then(function (res) {
    if (res.ok && res.data) {
      document.getElementById('linkHeading').textContent = 'Link Member · ' + res.data.label;
    }
  });

  JanApi.get('residents?limit=100').then(function (res) {
    if (!res.ok || !res.data || !Array.isArray(res.data.items)) return;
    resSel.innerHTML = '<option value="">Select citizen...</option>' + res.data.items.map(function (r) {
      return '<option value="' + JanUI.esc(r.id) + '">' + JanUI.esc(r.resident_ref + ' · ' + r.display_name) + '</option>';
    }).join('');
    if (window.jQuery) jQuery(resSel).trigger('change.select2');
  });

  function ensureConsent(residentId, source) {
    return JanApi.get('residents/' + encodeURIComponent(residentId) + '/consents').then(function (res) {
      var items = (res.ok && res.data && Array.isArray(res.data.items)) ? res.data.items : [];
      var existing = items.find(function (c) { return c.purpose === 'household_link' && c.decision === 'granted'; });
      if (existing) return existing.id;
      return JanApi.post('residents/' + encodeURIComponent(residentId) + '/consents', {
        purpose: 'household_link',
        decision: 'granted',
        channel: 'office',
        notice_version: 'v1.0',
        source: source || 'office_assisted'
      }).then(function (cRes) {
        return (cRes.ok && cRes.data) ? cRes.data.id : null;
      });
    });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!JanValidate.checkForm(form, {
      resident_id: { required: true, label: 'Citizen' },
      verification_note: { required: true, label: 'Verification Note' }
    })) return;

    if (!document.getElementById('consentConfirmed').checked) {
      JanValidate.showAlert(form, 'Please confirm that the resident or guardian consented to the proposed link.', 'error');
      return;
    }

    btn.disabled = true;
    btn.textContent = 'Submitting...';
    var residentId = parseInt(resSel.value, 10);

    ensureConsent(residentId, form.consent_source.value).then(function (consentId) {
      if (!consentId) {
        btn.disabled = false;
        btn.textContent = 'Submit for Review';
        JanValidate.showAlert(form, 'Could not record household_link consent.', 'error');
        return;
      }
      JanApi.post('households/' + encodeURIComponent(id) + '/membership-proposals', {
        resident_id: residentId,
        action: 'add',
        relationship_code: form.relationship_code.value,
        consent_id: consentId,
        verification_note: form.verification_note.value.trim()
      }).then(function (res) {
        btn.disabled = false;
        btn.textContent = 'Submit for Review';
        if (!res.ok) {
          JanValidate.showErrors(form, res.errors, res.message || 'Proposal failed.');
          return;
        }
        JanUI.swalSuccess('Proposal Submitted', 'Household link submitted for independent review.').then(function () {
          location.href = viewHref;
        });
      });
    });
  });
});
</script>

