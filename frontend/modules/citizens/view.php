<?php
$base   = '../../../';
$title  = 'View Citizen';
$active = 'citizens';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline" id="citRefOverline">Citizen Services · Citizen</div>
    <h1 id="citTitle">Loading Citizen...</h1>
    <p id="citSub">-</p>
  </div>
  <div class="row">
    <a class="btn primary" id="editCitBtn" href="list.php">Edit</a>
    <a class="btn" href="list.php">Back to Citizens</a>
  </div>
</div>

<div class="stack">
  <div class="card">
    <h3 class="section-title">1. Basic Profile</h3>
    <div style="display:flex;gap:18px;align-items:flex-start;flex-wrap:wrap">
      <img id="vPhoto" alt="Citizen photo" hidden style="width:92px;height:92px;object-fit:cover;border-radius:12px;border:1px solid var(--line)">
      <div class="grid-2" style="flex:1;min-width:260px">
        <div class="detail-item"><span class="detail-label">Reference</span><div class="detail-val" id="vRef">-</div></div>
        <div class="detail-item"><span class="detail-label">Status</span><div class="detail-val" id="vStatus">-</div></div>
        <div class="detail-item"><span class="detail-label">Citizen Display Name</span><div class="detail-val" id="vName">-</div></div>
        <div class="detail-item"><span class="detail-label">Preferred Language</span><div class="detail-val" id="vLocale">-</div></div>
        <div class="detail-item"><span class="detail-label">Ward</span><div class="detail-val" id="vWard">-</div></div>
        <div class="detail-item"><span class="detail-label">Polling Station</span><div class="detail-val" id="vBooth">-</div></div>
        <div class="detail-item"><span class="detail-label">Created</span><div class="detail-val" id="vCreated">-</div></div>
      </div>
    </div>
  </div>

  <div class="card">
    <h3 class="section-title">2. Personal Details</h3>
    <div class="grid-2">
      <div class="detail-item"><span class="detail-label">Gender</span><div class="detail-val" id="vGender">-</div></div>
      <div class="detail-item"><span class="detail-label">Age / DOB</span><div class="detail-val" id="vDob">-</div></div>
      <div class="detail-item"><span class="detail-label">Relation</span><div class="detail-val" id="vRelation">-</div></div>
      <div class="detail-item"><span class="detail-label">Blood Group</span><div class="detail-val" id="vBlood">-</div></div>
      <div class="detail-item"><span class="detail-label">Mobile</span><div class="detail-val" id="vMobile">-</div></div>
      <div class="detail-item"><span class="detail-label">Email</span><div class="detail-val" id="vEmail">-</div></div>
      <div class="detail-item"><span class="detail-label">Emergency Contact</span><div class="detail-val" id="vEmergency">-</div></div>
    </div>
  </div>

  <div class="card">
    <h3 class="section-title">3. Address &amp; Location</h3>
    <div class="grid-2">
      <div class="detail-item"><span class="detail-label">House Number</span><div class="detail-val" id="vHouseNo">-</div></div>
      <div class="detail-item"><span class="detail-label">Section / Locality</span><div class="detail-val" id="vSection">-</div></div>
      <div class="detail-item"><span class="detail-label">Village / Taluka / District / State</span><div class="detail-val" id="vLocation">-</div></div>
      <div class="detail-item"><span class="detail-label">PIN Code</span><div class="detail-val" id="vPin">-</div></div>
    </div>
    <div class="detail-item" style="margin-top:14px">
      <span class="detail-label">Full Address</span>
      <div class="detail-val" id="vAddress">-</div>
    </div>
  </div>

  <div class="card">
    <h3 class="section-title">4. Identity</h3>
    <div class="grid-2">
      <div class="detail-item"><span class="detail-label">Identity Status</span><div class="detail-val" id="vIdStatus">-</div></div>
      <div class="detail-item"><span class="detail-label">EPIC / Voter ID</span><div class="detail-val" id="vEpic">-</div></div>
      <div class="detail-item"><span class="detail-label">Aadhaar Last 4</span><div class="detail-val" id="vAadhaar">-</div></div>
    </div>
  </div>

  <div class="card">
    <h3 class="section-title">5. Household</h3>
    <div class="detail-item">
      <span class="detail-label">Linked Household</span>
      <div class="detail-val" id="vHousehold">-</div>
    </div>
  </div>

  <div class="card">
    <h2>Communication &amp; Service Consents</h2>
    <p style="margin-bottom:12px">Append-only consent log. Citizens only receive messages or household links for granted purposes.</p>

    <form id="consentForm" class="stack" novalidate>
      <div class="form-alert" data-form-alert hidden></div>
      <div class="grid-2">
        <label>
          <span>Purpose <span class="req">*</span></span>
          <select name="purpose" required>
            <option value="service_contact">Service Contact</option>
            <option value="household_link">Household Link</option>
            <option value="outreach">Public Notices / Outreach</option>
            <option value="donor_contact">Blood Donor Contact</option>
            <option value="blood_followup">Blood Follow-up</option>
            <option value="work_profile">Work Profile</option>
            <option value="job_application">Job Application</option>
            <option value="publication">Publication</option>
          </select>
        </label>

        <label>
          <span>Decision <span class="req">*</span></span>
          <select name="decision" required>
            <option value="granted">Granted</option>
            <option value="revoked">Revoked</option>
          </select>
        </label>

        <label>
          <span>Channel</span>
          <select name="channel">
            <option value="office">Office (In-person)</option>
            <option value="in_app">In-App</option>
            <option value="phone">Phone</option>
            <option value="whatsapp">WhatsApp</option>
            <option value="sms">SMS</option>
            <option value="email">Email</option>
          </select>
        </label>

        <label>
          <span>Notice Version <span class="req">*</span></span>
          <input type="text" name="notice_version" value="v1.0" maxlength="40" required>
        </label>
      </div>
      <div class="row">
        <button type="submit" class="btn primary" id="saveConsentBtn">Record Consent</button>
      </div>
    </form>

    <div class="tablewrap" style="margin-top:14px">
      <table class="table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Purpose</th>
            <th>Channel</th>
            <th>Decision</th>
            <th>Notice</th>
            <th>Source</th>
          </tr>
        </thead>
        <tbody id="consentsTbody">
          <tr><td colspan="6" class="minor">Loading consents...</td></tr>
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

  document.getElementById('editCitBtn').href = 'edit.php?id=' + encodeURIComponent(id);

  var wardMap = {};
  var consentForm = document.getElementById('consentForm');
  var consentBtn = document.getElementById('saveConsentBtn');

  JanApi.get('options/wards').then(function (wRes) {
    if (wRes.ok && wRes.data && Array.isArray(wRes.data.items)) {
      wRes.data.items.forEach(function (w) { wardMap[w.id] = w.code + ' · ' + w.label; });
    }
    return JanApi.get('residents/' + encodeURIComponent(id));
  }).then(function (res) {
    if (!res.ok || !res.data) {
      JanUI.swalError('Not Found', res.message || 'Citizen not found.');
      return;
    }
    var r = res.data;
    document.getElementById('citRefOverline').textContent = 'Citizen Services · ' + r.resident_ref;
    document.getElementById('citTitle').textContent = r.display_name;
    document.getElementById('citSub').textContent = (wardMap[r.ward_id] || '') + (r.mobile ? ' · ' + r.mobile : '');

    document.getElementById('vRef').textContent = r.resident_ref;
    document.getElementById('vStatus').innerHTML = JanUI.pill(r.status);
    document.getElementById('vName').textContent = r.display_name;
    document.getElementById('vWard').textContent = wardMap[r.ward_id] || r.ward_id || '-';
    document.getElementById('vBooth').textContent = r.polling_part_label || '-';
    document.getElementById('vSection').textContent = r.section_name || '-';
    document.getElementById('vRelation').textContent = r.relative_name ? ((r.relation_type ? r.relation_type + ': ' : '') + r.relative_name) : '-';
    document.getElementById('vMobile').textContent = r.mobile || '-';
    document.getElementById('vEmail').textContent = r.email || '-';
    var langNames = {
      en: 'English',
      hi: 'Hindi',
      mr: 'Marathi',
      kok: 'Konkani',
      kn: 'Kannada',
      tcy: 'Tulu'
    };
    var genderNames = {
      female: 'Female',
      male: 'Male',
      nonbinary: 'Others',
      other: 'Others'
    };

    document.getElementById('vLocale').textContent = langNames[r.preferred_locale] || r.preferred_locale || 'English';
    document.getElementById('vDob').textContent = r.date_of_birth
      ? JanUI.formatDate(r.date_of_birth) + (r.age != null ? ' (' + r.age + ' yrs)' : '')
      : (r.age != null ? r.age + ' yrs' : (r.age_band || '-'));
    document.getElementById('vGender').textContent = genderNames[r.gender_code] || (r.gender_code ? r.gender_code : '-');
    document.getElementById('vBlood').textContent = r.blood_group || '-';
    document.getElementById('vHouseNo').textContent = r.house_number || '-';
    document.getElementById('vLocation').textContent = [r.village_city, r.taluka, r.district, r.state].filter(Boolean).join(', ') || '-';
    document.getElementById('vPin').textContent = r.pin || r.booth_pin || '-';
    document.getElementById('vIdStatus').innerHTML = JanUI.pill(r.identity_status || 'unverified');
    document.getElementById('vEpic').textContent = r.epic_number || '-';
    document.getElementById('vAadhaar').textContent = r.aadhaar_last4 ? ('•••• •••• ' + r.aadhaar_last4) : '-';
    document.getElementById('vEmergency').textContent = r.emergency_name ? (r.emergency_name + (r.emergency_phone ? ' (' + r.emergency_phone + ')' : '')) : '-';
    if (r.active_household) {
      document.getElementById('vHousehold').innerHTML =
        '<a href="../households/view.php?id=' + encodeURIComponent(r.active_household.household_id) + '">' +
        JanUI.esc(r.active_household.household_ref + ' · ' + r.active_household.label) + '</a>' +
        ' <small class="minor">(' + JanUI.esc(r.active_household.relationship_code) + ')</small>';
    } else {
      document.getElementById('vHousehold').textContent = 'Not linked';
    }
    document.getElementById('vCreated').textContent = JanUI.formatDate(r.created_at);
    document.getElementById('vAddress').textContent = r.address || '-';

    if (r.photo_file_id && window.jQuery) {
      jQuery.ajax({
        url: '<?= $base ?>api/v1/files/' + encodeURIComponent(r.photo_file_id) + '/download',
        method: 'GET',
        headers: { 'Authorization': 'Bearer ' + JanAuth.getToken() },
        xhrFields: { responseType: 'blob' },
        success: function (blob) {
          if (!blob) return;
          var img = document.getElementById('vPhoto');
          img.src = URL.createObjectURL(blob);
          img.hidden = false;
        }
      });
    }
  });

  function loadConsents() {
    JanApi.get('residents/' + encodeURIComponent(id) + '/consents').then(function (res) {
      var tbody = document.getElementById('consentsTbody');
      if (!res.ok || !res.data || !Array.isArray(res.data.items)) return;
      var items = res.data.items;
      if (items.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="minor">No consents recorded yet.</td></tr>';
        return;
      }
      tbody.innerHTML = items.map(function (c) {
        return '<tr>' +
          '<td>' + JanUI.formatDate(c.created_at) + '</td>' +
          '<td><strong>' + JanUI.esc(c.purpose.replace(/_/g, ' ')) + '</strong></td>' +
          '<td>' + JanUI.esc((c.channel || '-').replace(/_/g, ' ')) + '</td>' +
          '<td>' + JanUI.pill(c.decision === 'granted' ? 'approved' : 'rejected') + '</td>' +
          '<td><code>' + JanUI.esc(c.notice_version) + '</code></td>' +
          '<td>' + JanUI.esc(c.source || '-') + '</td>' +
        '</tr>';
      }).join('');
    });
  }

  consentForm.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!JanValidate.checkForm(consentForm, { notice_version: { required: true, label: 'Notice Version' } })) return;

    consentBtn.disabled = true;
    consentBtn.textContent = 'Recording...';

    JanApi.post('residents/' + encodeURIComponent(id) + '/consents', {
      purpose: consentForm.purpose.value,
      decision: consentForm.decision.value,
      channel: consentForm.channel.value,
      notice_version: consentForm.notice_version.value.trim(),
      source: 'office_assisted'
    }).then(function (res) {
      consentBtn.disabled = false;
      consentBtn.textContent = 'Record Consent';
      if (!res.ok) {
        JanValidate.showErrors(consentForm, res.errors, res.message || 'Unable to record consent.');
        return;
      }
      JanUI.swalSuccess('Recorded', 'Consent has been logged.');
      loadConsents();
    });
  });

  loadConsents();
});
</script>

