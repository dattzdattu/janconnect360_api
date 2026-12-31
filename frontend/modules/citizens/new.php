<?php
$base   = '../../../';
$title  = 'Add Citizen';
$active = 'citizens';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Citizens</div>
    <h1>Add Citizen</h1>
    <p>Register a constituency resident profile.</p>
  </div>
  <div class="row">
    <a class="btn" href="list.php">Back to Citizens</a>
  </div>
</div>

<div class="card">
  <form id="citizenNewForm" class="stack" novalidate>
    <div class="form-alert" data-form-alert hidden></div>

    <details class="form-accordion" open>
      <summary>1. Basic Profile</summary>
      <div class="accordion-body">
        <div class="grid-2">
          <label style="grid-column:1/-1">
            <span>Citizen Display Name <span class="req">*</span></span>
            <input type="text" name="display_name" maxlength="160" placeholder="e.g. Ramesh Dessai" required>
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
              <option value="">Select ward first...</option>
            </select>
          </label>

          <label>
            <span>Preferred Language</span>
            <select name="preferred_locale">
              <option value="en" selected>English</option>
              <option value="hi">हिन्दी</option>
              <option value="mr">मराठी</option>
              <option value="kok">कोंकणी</option>
              <option value="kn">ಕನ್ನಡ</option>
              <option value="tcy">ತುಳು</option>
            </select>
          </label>

          <label>
            <span>Record Status</span>
            <select name="status">
              <option value="active" selected>Active</option>
              <option value="pending">Needs review</option>
              <option value="inactive">Inactive</option>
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
            <input type="date" name="date_of_birth">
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
            <input type="date" name="anniversary_date">
          </label>

          <label>
            <span>Age <small class="minor">(optional)</small></span>
            <input type="number" name="age" min="0" max="150" placeholder="e.g. 34">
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
            <input type="text" name="relative_name" maxlength="160" placeholder="Father / Husband / Mother name">
          </label>
        </div>

        <label style="margin-top:12px">
          <span>Accessibility or Service Assistance <small class="minor">(optional)</small></span>
          <textarea name="accessibility_note" maxlength="1000" placeholder="Optional accessibility or assistance notes..."></textarea>
        </label>
      </div>
    </details>

    <details class="form-accordion">
      <summary>3. Address &amp; Contact</summary>
      <div class="accordion-body">
        <div class="grid-2">
          <label>
            <span>Mobile Number <small class="minor">(optional)</small></span>
            <input type="text" name="mobile" maxlength="16" placeholder="e.g. +919800000001">
          </label>

          <label>
            <span>Email <small class="minor">(optional)</small></span>
            <input type="email" name="email" maxlength="254" placeholder="citizen@example.org">
          </label>

          <label>
            <span>PIN Code</span>
            <input type="text" name="pin" id="pinInput" maxlength="6" placeholder="e.g. 403001">
          </label>

          <label>
            <span>House Number <small class="minor">(optional)</small></span>
            <input type="text" name="house_number" maxlength="60" placeholder="e.g. 183/A">
          </label>

          <label>
            <span>Section / Locality <small class="minor">(optional)</small></span>
            <input type="text" name="section_name" maxlength="160" placeholder="e.g. 1-Auchitwado, Assonora">
          </label>

          <label>
            <span>Village / City <small class="minor">(from Polling Station)</small></span>
            <input type="text" id="boothVillage" disabled placeholder="Auto-filled from polling station">
          </label>

          <label>
            <span>Taluka / Block <small class="minor">(from Polling Station)</small></span>
            <input type="text" id="boothTaluka" disabled placeholder="Auto-filled from polling station">
          </label>

          <label>
            <span>District / State <small class="minor">(from Polling Station)</small></span>
            <input type="text" id="boothDistrictState" disabled placeholder="Auto-filled from polling station">
          </label>

          <label>
            <span>Service Contact Consent</span>
            <select name="service_consent">
              <option value="">Consent required</option>
              <option value="granted">Consent recorded (Granted)</option>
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
          <textarea name="address" maxlength="500" placeholder="House / street / locality..."></textarea>
        </label>
      </div>
    </details>

    <details class="form-accordion">
      <summary>4. Identity</summary>
      <div class="accordion-body">
        <div class="grid-2">
          <label>
            <span>EPIC / Voter ID <small class="minor">(optional)</small></span>
            <input type="text" name="epic_number" maxlength="20" placeholder="Optional">
          </label>

          <label>
            <span>Aadhaar Last 4 Digits <small class="minor">(optional)</small></span>
            <input type="text" name="aadhaar_last4" maxlength="4" inputmode="numeric" placeholder="4 digits only">
          </label>

          <label>
            <span>Identity Verification Status</span>
            <select name="identity_status">
              <option value="unverified" selected>Not checked</option>
              <option value="pending">Needs review</option>
              <option value="verified">Document checked</option>
              <option value="rejected">Rejected</option>
            </select>
          </label>

          <label>
            <span>Citizen Photo <small class="minor">(optional, JPG/PNG/WebP)</small></span>
            <input type="file" name="photo_file" id="photoFileInput" accept="image/jpeg,image/png,image/webp">
          </label>

          <label style="grid-column:1/-1">
            <span>Office Note <small class="minor">(optional)</small></span>
            <input type="text" name="office_note" maxlength="2000" placeholder="Internal office note">
          </label>
        </div>
      </div>
    </details>

    <details class="form-accordion">
      <summary>5. Household</summary>
      <div class="accordion-body">
        <div class="grid-2">
          <label>
            <span>Link to Household <small class="minor">(optional)</small></span>
            <select name="household_id" id="householdSelect">
              <option value="">Not linked yet</option>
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

          <label style="grid-column:1/-1">
            <span>Verification Note <small class="minor">(optional)</small></span>
            <input type="text" name="hh_verification_note" maxlength="2000" placeholder="e.g. Verified at office desk">
          </label>
        </div>
      </div>
    </details>

    <div class="row">
      <button type="submit" class="btn primary" id="saveCitizenBtn">Save Citizen</button>
      <a class="btn" href="list.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('citizenNewForm');
  var btn = document.getElementById('saveCitizenBtn');
  var wardSel = document.getElementById('wardSelect');
  var boothSel = document.getElementById('boothSelect');
  var ownerSel = document.getElementById('ownerSelect');
  var hhSel = document.getElementById('householdSelect');
  var photoInput = document.getElementById('photoFileInput');

  function fillSelect(sel, items, placeholder, fmt) {
    sel.innerHTML = '<option value="">' + placeholder + '</option>' + items.map(function (it) {
      return '<option value="' + JanUI.esc(it.id) + '">' + JanUI.esc(fmt ? fmt(it) : it.label) + '</option>';
    }).join('');
    if (window.jQuery) jQuery(sel).trigger('change.select2');
  }

  Promise.all([
    JanApi.get('options/wards'),
    JanApi.get('options/users'),
    JanApi.get('households?limit=100')
  ]).then(function (res) {
    if (res[0].ok && res[0].data) fillSelect(wardSel, res[0].data.items || [], 'Select ward...', function (w) { return w.code + ' · ' + w.label; });
    if (res[1].ok && res[1].data) fillSelect(ownerSel, res[1].data.items || [], 'Unassigned', function (u) { return u.label + ' (' + u.email + ')'; });
    if (res[2].ok && res[2].data) fillSelect(hhSel, res[2].data.items || [], 'Not linked yet', function (h) { return h.household_ref + ' · ' + h.label; });
  });

  var boothMap = {};
  function loadBooths() {
    var wid = wardSel.value;
    if (!wid) {
      boothSel.innerHTML = '<option value="">Select ward first...</option>';
      if (window.jQuery) jQuery(boothSel).trigger('change.select2');
      return;
    }
    JanApi.get('polling-parts?ward_id=' + encodeURIComponent(wid)).then(function (res) {
      if (!res.ok || !res.data) return;
      boothMap = {};
      (res.data.items || []).forEach(function (p) { boothMap[p.id] = p; });
      fillSelect(boothSel, res.data.items || [], 'Unassigned', function (p) {
        return p.part_code + ' · ' + p.booth_name;
      });
    });
  }

  function applyBoothLocation() {
    var p = boothMap[boothSel.value];
    document.getElementById('boothVillage').value = p && p.village_city ? p.village_city : '';
    document.getElementById('boothTaluka').value = p && p.taluka ? p.taluka : '';
    document.getElementById('boothDistrictState').value = p ? [p.district, p.state].filter(Boolean).join(', ') : '';
    if (p && p.pin && !document.getElementById('pinInput').value) {
      document.getElementById('pinInput').value = p.pin;
    }
  }

  if (window.jQuery) {
    jQuery(wardSel).on('change', loadBooths);
    jQuery(boothSel).on('change', applyBoothLocation);
  } else {
    wardSel.addEventListener('change', loadBooths);
    boothSel.addEventListener('change', applyBoothLocation);
  }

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
        btn.textContent = 'Save Citizen';
        JanValidate.showAlert(form, photoRes.message || 'Photo upload failed.', 'error');
        return;
      }

      var payload = {
        display_name: form.display_name.value.trim(),
        ward_id: parseInt(form.ward_id.value, 10),
        preferred_locale: form.preferred_locale.value,
        status: form.status.value,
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
        office_note: form.office_note.value.trim() || null
      };
      if (form.polling_part_id.value) payload.polling_part_id = parseInt(form.polling_part_id.value, 10);
      if (form.owner_user_id.value) payload.owner_user_id = parseInt(form.owner_user_id.value, 10);
      if (photoRes && photoRes.data) payload.photo_file_id = parseInt(photoRes.data.id, 10);

      JanApi.post('residents', payload).then(function (res) {
        if (!res.ok || !res.data) {
          btn.disabled = false;
          btn.textContent = 'Save Citizen';
          JanValidate.showErrors(form, res.errors, res.message || 'Unable to save citizen.');
          return;
        }

        var citizen = res.data;
        var tasks = [];

        if (form.service_consent.value === 'granted') {
          tasks.push(JanApi.post('residents/' + encodeURIComponent(citizen.id) + '/consents', {
            purpose: 'service_contact',
            decision: 'granted',
            channel: 'office',
            notice_version: 'v1.0',
            source: 'office_assisted'
          }));
        }

        if (hhSel.value) {
          tasks.push(
            JanApi.post('residents/' + encodeURIComponent(citizen.id) + '/consents', {
              purpose: 'household_link',
              decision: 'granted',
              channel: 'office',
              notice_version: 'v1.0',
              source: 'office_assisted'
            }).then(function (cRes) {
              if (!cRes.ok || !cRes.data) return;
              return JanApi.post('households/' + encodeURIComponent(hhSel.value) + '/membership-proposals', {
                resident_id: citizen.id,
                action: 'add',
                relationship_code: form.relationship_code.value,
                consent_id: cRes.data.id,
                verification_note: form.hh_verification_note.value.trim() || 'Linked from citizen registration'
              });
            })
          );
        }

        Promise.all(tasks).then(function () {
          btn.disabled = false;
          btn.textContent = 'Save Citizen';
          JanUI.swalSuccess('Citizen Added', 'Reference: ' + citizen.resident_ref).then(function () {
            location.href = 'view.php?id=' + encodeURIComponent(citizen.id);
          });
        });
      });
    });
  });
});
</script>
