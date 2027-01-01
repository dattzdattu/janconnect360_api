<?php
$base   = '../../../';
$title  = 'Edit Citizen';
$active = 'citizens';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Citizens</div>
    <h1 id="editHeading">Edit Citizen</h1>
    <p id="editSub">Update citizen profile, personal, contact, identity, and household details.</p>
  </div>
  <div class="row">
    <a class="btn" id="backViewBtn" href="list.php">Back to Citizen</a>
  </div>
</div>

<div class="card">
  <form id="citizenEditForm" class="stack" novalidate>
    <div class="form-alert" data-form-alert hidden></div>

    <details class="form-accordion" open>
      <summary>1. Basic Profile</summary>
      <div class="accordion-body">
        <div class="grid-2">
          <label style="grid-column:1/-1">
            <span>Citizen Display Name <span class="req">*</span></span>
            <input type="text" name="display_name" maxlength="160" required>
          </label>

          <label>
            <span>Ward <span class="req">*</span></span>
            <select name="ward_id" id="wardSelect" required>
              <option value="">Loading wards...</option>
            </select>
          </label>

          <label>
            <span>Polling Part <small class="minor">(optional)</small></span>
            <select name="polling_part_id" id="boothSelect">
              <option value="">Unassigned</option>
            </select>
          </label>

          <label>
            <span>Preferred Language</span>
            <select name="preferred_locale">
              <option value="en">English</option>
              <option value="hi">हिन्दी</option>
              <option value="mr">मराठी</option>
              <option value="kok">कोंकणी</option>
              <option value="kn">ಕನ್ನಡ</option>
              <option value="tcy">ತುಳು</option>
            </select>
          </label>

          <label>
            <span>Record Status <span class="req">*</span></span>
            <select name="status" required>
              <option value="active">Active</option>
              <option value="pending">Needs review</option>
              <option value="inactive">Inactive</option>
              <option value="archived">Archived</option>
            </select>
          </label>

          <label>
            <span>Office Owner <small class="minor">(optional)</small></span>
            <select name="owner_user_id" id="ownerSelect">
              <option value="">Unassigned</option>
            </select>
          </label>
        </div>
      </div>
    </details>

    <details class="form-accordion">
      <summary>2. Personal Details</summary>
      <div class="accordion-body">
        <div class="grid-2">
          <label>
            <span>Gender <small class="minor">(optional)</small></span>
            <select name="gender_code">
              <option value="">Not recorded</option>
              <option value="female">Female</option>
              <option value="male">Male</option>
              <option value="nonbinary">Others</option>
            </select>
          </label>

          <label>
            <span>Blood Group <small class="minor">(self-reported)</small></span>
            <select name="blood_group">
              <option value="">Not recorded</option>
              <option value="A+">A+</option>
              <option value="A-">A-</option>
              <option value="B+">B+</option>
              <option value="B-">B-</option>
              <option value="AB+">AB+</option>
              <option value="AB-">AB-</option>
              <option value="O+">O+</option>
              <option value="O-">O-</option>
            </select>
          </label>

          <label>
            <span>Date of Birth <small class="minor">(optional)</small></span>
            <input type="date" name="date_of_birth" id="dobInput">
          </label>

          <label>
            <span>Age Band <small class="minor">(if DOB unavailable)</small></span>
            <select name="age_band">
              <option value="">Not provided</option>
              <option value="0-17">0–17</option>
              <option value="18-29">18–29</option>
              <option value="30-44">30–44</option>
              <option value="45-59">45–59</option>
              <option value="60+">60+</option>
            </select>
          </label>

          <label>
            <span>Anniversary Date <small class="minor">(optional)</small></span>
            <input type="date" name="anniversary_date" id="anniversaryInput">
          </label>

          <label>
            <span>Age <small class="minor">(optional)</small></span>
            <input type="number" name="age" min="0" max="150">
          </label>

          <label>
            <span>Relation Type <small class="minor">(optional)</small></span>
            <select name="relation_type">
              <option value="">Not recorded</option>
              <option value="father">Father's Name</option>
              <option value="husband">Husband's Name</option>
              <option value="mother">Mother's Name</option>
              <option value="other">Other</option>
            </select>
          </label>

          <label>
            <span>Relative Name <small class="minor">(optional)</small></span>
            <input type="text" name="relative_name" maxlength="160">
          </label>
        </div>

        <label style="margin-top:12px">
          <span>Accessibility or Service Assistance <small class="minor">(optional)</small></span>
          <textarea name="accessibility_note" maxlength="1000"></textarea>
        </label>
      </div>
    </details>

    <details class="form-accordion">
      <summary>3. Address &amp; Contact</summary>
      <div class="accordion-body">
        <div class="grid-2">
          <label>
            <span>Mobile Number <small class="minor">(optional)</small></span>
            <input type="text" name="mobile" maxlength="16">
          </label>

          <label>
            <span>Email <small class="minor">(optional)</small></span>
            <input type="email" name="email" maxlength="254">
          </label>

          <label>
            <span>PIN Code</span>
            <input type="text" name="pin" id="pinInput" maxlength="6">
          </label>

          <label>
            <span>House Number <small class="minor">(optional)</small></span>
            <input type="text" name="house_number" maxlength="60">
          </label>

          <label>
            <span>Section / Locality <small class="minor">(optional)</small></span>
            <input type="text" name="section_name" maxlength="160">
          </label>

          <label>
            <span>Village / City <small class="minor">(from Polling Station)</small></span>
            <input type="text" id="boothVillage" disabled>
          </label>

          <label>
            <span>Taluka / Block <small class="minor">(from Polling Station)</small></span>
            <input type="text" id="boothTaluka" disabled>
          </label>

          <label>
            <span>District / State <small class="minor">(from Polling Station)</small></span>
            <input type="text" id="boothDistrictState" disabled>
          </label>

          <label>
            <span>Service Contact Consent</span>
            <select name="service_consent">
              <option value="">No change</option>
              <option value="granted">Consent recorded (Granted)</option>
              <option value="revoked">Opted out (Revoked)</option>
            </select>
          </label>

          <label>
            <span>Emergency Contact Name <small class="minor">(optional)</small></span>
            <input type="text" name="emergency_name" maxlength="160">
          </label>

          <label>
            <span>Emergency Contact Phone <small class="minor">(optional)</small></span>
            <input type="text" name="emergency_phone" maxlength="16">
          </label>
        </div>

        <label style="margin-top:12px">
          <span>Residential Address <small class="minor">(optional)</small></span>
          <textarea name="address" maxlength="500"></textarea>
        </label>
      </div>
    </details>

    <details class="form-accordion">
      <summary>4. Identity</summary>
      <div class="accordion-body">
        <div class="grid-2">
          <label>
            <span>EPIC / Voter ID <small class="minor">(optional)</small></span>
            <input type="text" name="epic_number" maxlength="20">
          </label>

          <label>
            <span>Aadhaar Last 4 Digits <small class="minor">(optional)</small></span>
            <input type="text" name="aadhaar_last4" maxlength="4" inputmode="numeric">
          </label>

          <label>
            <span>Identity Verification Status</span>
            <select name="identity_status">
              <option value="unverified">Not checked</option>
              <option value="pending">Needs review</option>
              <option value="verified">Document checked</option>
              <option value="rejected">Rejected</option>
            </select>
          </label>

          <label>
            <span>Citizen Photo <small class="minor">(optional, JPG/PNG/WebP)</small></span>
            <input type="file" name="photo_file" id="photoFileInput" accept="image/jpeg,image/png,image/webp">
            <img id="editPhotoPreview" alt="Current citizen photo" hidden style="width:68px;height:68px;object-fit:cover;border-radius:8px;border:1px solid var(--line);margin-top:6px">
          </label>

          <label style="grid-column:1/-1">
            <span>Office Note <small class="minor">(optional)</small></span>
            <input type="text" name="office_note" maxlength="2000">
          </label>
        </div>
      </div>
    </details>

    <details class="form-accordion">
      <summary>5. Household</summary>
      <div class="accordion-body">
        <div class="grid-2">
          <label>
            <span>Propose Household Link <small class="minor">(optional)</small></span>
            <select name="household_id" id="householdSelect">
              <option value="">No change / Not linked</option>
            </select>
          </label>

          <label>
            <span>Action</span>
            <select name="hh_action">
              <option value="add">Add to Household</option>
              <option value="move">Move to this Household</option>
              <option value="change_relationship">Change Relationship</option>
              <option value="end">Remove from Household</option>
            </select>
          </label>

          <label>
            <span>Relationship</span>
            <select name="relationship_code">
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
            <span>Verification Note <small class="minor">(optional)</small></span>
            <input type="text" name="hh_verification_note" maxlength="2000" placeholder="e.g. Verified at office desk">
          </label>
        </div>
      </div>
    </details>

    <div class="row">
      <button type="submit" class="btn primary" id="updateCitizenBtn">Save Changes</button>
      <a class="btn" id="cancelEditBtn" href="list.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  var form = document.getElementById('citizenEditForm');
  var btn = document.getElementById('updateCitizenBtn');
  var wardSel = document.getElementById('wardSelect');
  var boothSel = document.getElementById('boothSelect');
  var ownerSel = document.getElementById('ownerSelect');
  var hhSel = document.getElementById('householdSelect');
  var dobInput = document.getElementById('dobInput');
  var annivInput = document.getElementById('anniversaryInput');
  var photoInput = document.getElementById('photoFileInput');
  var currentEtag = null;
  var currentPhotoId = null;

  var viewHref = 'view.php?id=' + encodeURIComponent(id);
  document.getElementById('backViewBtn').href = viewHref;
  document.getElementById('cancelEditBtn').href = viewHref;

  function setSelect(sel, val) {
    var v = val == null ? '' : String(val);
    if (window.jQuery) jQuery(sel).val(v).trigger('change.select2');
    else sel.value = v;
  }

  function setDate(input, val) {
    if (!val) return;
    var ymd = val.slice(0, 10);
    if (input._flatpickr) input._flatpickr.setDate(ymd, true);
    else input.value = ymd;
  }

  function fillSelect(sel, items, placeholder, fmt) {
    sel.innerHTML = '<option value="">' + placeholder + '</option>' + items.map(function (it) {
      return '<option value="' + JanUI.esc(it.id) + '">' + JanUI.esc(fmt ? fmt(it) : it.label) + '</option>';
    }).join('');
    if (window.jQuery) jQuery(sel).trigger('change.select2');
  }

  var boothMap = {};
  function applyBoothLocation() {
    var p = boothMap[boothSel.value];
    document.getElementById('boothVillage').value = p && p.village_city ? p.village_city : '';
    document.getElementById('boothTaluka').value = p && p.taluka ? p.taluka : '';
    document.getElementById('boothDistrictState').value = p ? [p.district, p.state].filter(Boolean).join(', ') : '';
    if (p && p.pin && !document.getElementById('pinInput').value) {
      document.getElementById('pinInput').value = p.pin;
    }
  }

  function loadBooths(wardId, selectedBoothId) {
    if (!wardId) {
      boothSel.innerHTML = '<option value="">Unassigned</option>';
      if (window.jQuery) jQuery(boothSel).trigger('change.select2');
      return;
    }
    JanApi.get('polling-parts?ward_id=' + encodeURIComponent(wardId)).then(function (res) {
      if (!res.ok || !res.data) return;
      boothMap = {};
      (res.data.items || []).forEach(function (p) { boothMap[p.id] = p; });
      fillSelect(boothSel, res.data.items || [], 'Unassigned', function (p) {
        return p.part_code + ' · ' + p.booth_name;
      });
      if (selectedBoothId) {
        setSelect(boothSel, selectedBoothId);
        applyBoothLocation();
      }
    });
  }

  if (window.jQuery) {
    jQuery(wardSel).on('change', function () { loadBooths(wardSel.value, null); });
    jQuery(boothSel).on('change', applyBoothLocation);
  } else {
    wardSel.addEventListener('change', function () { loadBooths(wardSel.value, null); });
    boothSel.addEventListener('change', applyBoothLocation);
  }

  Promise.all([
    JanApi.get('options/wards'),
    JanApi.get('options/users'),
    JanApi.get('households?limit=100'),
    JanApi.get('residents/' + encodeURIComponent(id))
  ]).then(function (res) {
    if (res[0].ok && res[0].data) fillSelect(wardSel, res[0].data.items || [], 'Select ward...', function (w) { return w.code + ' · ' + w.label; });
    if (res[1].ok && res[1].data) fillSelect(ownerSel, res[1].data.items || [], 'Unassigned', function (u) { return u.label + ' (' + u.email + ')'; });
    if (res[2].ok && res[2].data) fillSelect(hhSel, res[2].data.items || [], 'No change / Not linked', function (h) { return h.household_ref + ' · ' + h.label; });

    if (!res[3].ok || !res[3].data) {
      JanValidate.showAlert(form, res[3].message || 'Citizen not found.', 'error');
      return;
    }
    var r = res[3].data;
    currentEtag = res[3].etag || ('"' + r.row_version + '"');
    currentPhotoId = r.photo_file_id || null;
    document.getElementById('editHeading').textContent = 'Edit ' + r.resident_ref;
    document.getElementById('editSub').textContent = r.display_name + ' · Updated ' + JanUI.formatDate(r.updated_at);

    form.display_name.value = r.display_name || '';
    form.age.value = r.age != null ? String(r.age) : '';
    form.relative_name.value = r.relative_name || '';
    form.house_number.value = r.house_number || '';
    form.section_name.value = r.section_name || '';
    form.accessibility_note.value = r.accessibility_note || '';
    form.mobile.value = r.mobile || '';
    form.email.value = r.email || '';
    form.pin.value = r.pin || '';
    form.emergency_name.value = r.emergency_name || '';
    form.emergency_phone.value = r.emergency_phone || '';
    form.address.value = r.address || '';
    form.epic_number.value = r.epic_number || '';
    form.aadhaar_last4.value = r.aadhaar_last4 || '';
    form.office_note.value = r.office_note || '';

    setSelect(wardSel, r.ward_id);
    loadBooths(r.ward_id, r.polling_part_id);
    setSelect(form.preferred_locale, r.preferred_locale || 'en');
    setSelect(form.status, r.status || 'active');
    setSelect(ownerSel, r.owner_user_id);
    setSelect(form.gender_code, r.gender_code);
    setSelect(form.relation_type, r.relation_type);
    setSelect(form.blood_group, r.blood_group);
    setSelect(form.age_band, r.age_band);
    setSelect(form.identity_status, r.identity_status || 'unverified');

    setDate(dobInput, r.date_of_birth);
    setDate(annivInput, r.anniversary_date);

    if (r.active_household) {
      setSelect(hhSel, r.active_household.household_id);
      setSelect(form.relationship_code, r.active_household.relationship_code);
    }

    if (r.photo_file_id && window.jQuery) {
      jQuery.ajax({
        url: '<?= $base ?>api/v1/files/' + encodeURIComponent(r.photo_file_id) + '/download',
        method: 'GET',
        headers: { 'Authorization': 'Bearer ' + JanAuth.getToken() },
        xhrFields: { responseType: 'blob' },
        success: function (blob) {
          if (!blob) return;
          var img = document.getElementById('editPhotoPreview');
          img.src = URL.createObjectURL(blob);
          img.hidden = false;
        }
      });
    }
  });

  function uploadPhotoIfSelected() {
    var file = photoInput && photoInput.files && photoInput.files[0];
    if (!file) return Promise.resolve(null);
    var fd = new FormData();
    fd.append('file', file);
    fd.append('purpose', 'resident_photo');
    return JanApi.post('files', fd);
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var ok = JanValidate.checkForm(form, {
      display_name: { required: true, label: 'Citizen Display Name' },
      ward_id: { required: true, label: 'Ward' },
      email: { email: true, label: 'Email' }
    });
    if (!ok) {
      form.querySelector('details.form-accordion').open = true;
      return;
    }

    btn.disabled = true;
    btn.textContent = 'Saving...';

    uploadPhotoIfSelected().then(function (photoRes) {
      if (photoRes && !photoRes.ok) {
        btn.disabled = false;
        btn.textContent = 'Save Changes';
        JanValidate.showAlert(form, photoRes.message || 'Photo upload failed.', 'error');
        return;
      }

      var payload = {
        display_name: form.display_name.value.trim(),
        ward_id: parseInt(form.ward_id.value, 10),
        polling_part_id: form.polling_part_id.value ? parseInt(form.polling_part_id.value, 10) : null,
        preferred_locale: form.preferred_locale.value,
        status: form.status.value,
        owner_user_id: form.owner_user_id.value ? parseInt(form.owner_user_id.value, 10) : null,
        gender_code: form.gender_code.value || null,
        relation_type: form.relation_type.value || null,
        relative_name: form.relative_name.value.trim() || null,
        date_of_birth: form.date_of_birth.value || null,
        age: form.age.value !== '' ? parseInt(form.age.value, 10) : null,
        anniversary_date: form.anniversary_date.value || null,
        age_band: form.age_band.value || null,
        blood_group: form.blood_group.value || null,
        accessibility_note: form.accessibility_note.value.trim() || null,
        mobile: form.mobile.value.trim() || null,
        email: form.email.value.trim() || null,
        pin: form.pin.value.trim() || null,
        house_number: form.house_number.value.trim() || null,
        section_name: form.section_name.value.trim() || null,
        emergency_name: form.emergency_name.value.trim() || null,
        emergency_phone: form.emergency_phone.value.trim() || null,
        address: form.address.value.trim() || null,
        epic_number: form.epic_number.value.trim() || null,
        aadhaar_last4: form.aadhaar_last4.value.trim() || null,
        identity_status: form.identity_status.value,
        photo_file_id: (photoRes && photoRes.data) ? parseInt(photoRes.data.id, 10) : currentPhotoId,
        office_note: form.office_note.value.trim() || null
      };

      JanApi.patch('residents/' + encodeURIComponent(id), payload, currentEtag).then(function (res) {
        if (!res.ok || !res.data) {
          btn.disabled = false;
          btn.textContent = 'Save Changes';
          JanValidate.showErrors(form, res.errors, res.message || 'Failed to update citizen.');
          return;
        }

        var done = function () {
          btn.disabled = false;
          btn.textContent = 'Save Changes';
          JanUI.swalSuccess('Updated', 'Citizen "' + res.data.display_name + '" has been updated.').then(function () {
            location.href = viewHref;
          });
        };

        if (form.service_consent.value) {
          JanApi.post('residents/' + encodeURIComponent(id) + '/consents', {
            purpose: 'service_contact',
            decision: form.service_consent.value,
            channel: 'office',
            notice_version: 'v1.0',
            source: 'office_assisted'
          });
        }

        if (hhSel.value) {
          JanApi.post('residents/' + encodeURIComponent(id) + '/consents', {
            purpose: 'household_link',
            decision: 'granted',
            channel: 'office',
            notice_version: 'v1.0',
            source: 'office_assisted'
          }).then(function (cRes) {
            if (!cRes.ok || !cRes.data) { done(); return; }
            JanApi.post('households/' + encodeURIComponent(hhSel.value) + '/membership-proposals', {
              resident_id: parseInt(id, 10),
              action: form.hh_action.value,
              relationship_code: form.relationship_code.value,
              consent_id: cRes.data.id,
              verification_note: form.hh_verification_note.value.trim() || 'Linked from citizen edit'
            }).then(done);
          });
        } else {
          done();
        }
      });
    });
  });
});
</script>
