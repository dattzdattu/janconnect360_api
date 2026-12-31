<?php
$base   = '../../../';
$title  = 'Verify Family Connection';
$active = 'households';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Households</div>
    <h1 id="famHeading">Verify Family Connection</h1>
    <p>Record a verified relationship between two active members of this household.</p>
  </div>
  <div class="row">
    <a class="btn" id="backViewBtn" href="list.php">Back to Household</a>
  </div>
</div>

<div class="card">
  <form id="familyForm" class="stack" novalidate>
    <div class="form-alert" data-form-alert hidden></div>

    <div class="grid-2">
      <label>
        <span>First Member <span class="req">*</span></span>
        <select name="first_resident_id" id="firstSelect" required>
          <option value="">Loading members...</option>
        </select>
      </label>

      <label>
        <span>Second Member <span class="req">*</span></span>
        <select name="second_resident_id" id="secondSelect" required>
          <option value="">Loading members...</option>
        </select>
      </label>

      <label>
        <span>Relationship <span class="req">*</span></span>
        <select name="relationship_code" required>
          <option value="spouse">Partner / Spouse</option>
          <option value="parent">Parent</option>
          <option value="child">Child</option>
          <option value="sibling">Sibling</option>
          <option value="grandparent">Grandparent</option>
          <option value="guardian">Guardian</option>
          <option value="other">Other Relative</option>
        </select>
      </label>

      <label>
        <span>Verification Note <span class="req">*</span></span>
        <input type="text" name="verification_note" maxlength="2000" placeholder="e.g. Confirmed by both members" required>
      </label>
    </div>

    <div class="row">
      <button type="submit" class="btn primary" id="saveFamBtn">Save Connection</button>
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

  var form = document.getElementById('familyForm');
  var btn = document.getElementById('saveFamBtn');
  var firstSel = document.getElementById('firstSelect');
  var secondSel = document.getElementById('secondSelect');

  JanApi.get('households/' + encodeURIComponent(id)).then(function (res) {
    if (!res.ok || !res.data) return;
    document.getElementById('famHeading').textContent = 'Verify Family Connection · ' + res.data.label;
    var members = res.data.active_members || [];
    var html = '<option value="">Select household member...</option>' + members.map(function (m) {
      return '<option value="' + JanUI.esc(m.resident_id) + '">' + JanUI.esc(m.resident_ref + ' · ' + m.display_name) + '</option>';
    }).join('');
    firstSel.innerHTML = html;
    secondSel.innerHTML = html;
    if (window.jQuery) {
      jQuery(firstSel).trigger('change.select2');
      jQuery(secondSel).trigger('change.select2');
    }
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
      first_resident_id: { required: true, label: 'First Member' },
      second_resident_id: { required: true, label: 'Second Member' },
      verification_note: { required: true, label: 'Verification Note' }
    })) return;

    var firstId = parseInt(firstSel.value, 10);
    var secondId = parseInt(secondSel.value, 10);
    if (firstId === secondId) {
      JanValidate.showAlert(form, 'First and second members must be different.', 'error');
      return;
    }

    btn.disabled = true;
    btn.textContent = 'Saving...';

    ensureConsent(firstId).then(function (consentId) {
      if (!consentId) {
        btn.disabled = false;
        btn.textContent = 'Save Connection';
        JanValidate.showAlert(form, 'Could not record household_link consent.', 'error');
        return;
      }
      JanApi.post('households/' + encodeURIComponent(id) + '/family-connections', {
        first_resident_id: firstId,
        second_resident_id: secondId,
        relationship_code: form.relationship_code.value,
        consent_id: consentId,
        verification_note: form.verification_note.value.trim()
      }).then(function (res) {
        btn.disabled = false;
        btn.textContent = 'Save Connection';
        if (!res.ok) {
          JanValidate.showErrors(form, res.errors, res.message || 'Unable to save family connection.');
          return;
        }
        JanUI.swalSuccess('Saved', 'Family connection recorded.').then(function () {
          location.href = viewHref;
        });
      });
    });
  });
});
</script>

