<?php
$base   = '../../../';
$title  = 'Book Appointment';
$active = 'appointments';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Appointments</div>
    <h1>Book Appointment</h1>
    <p>Record an office consultation, Janata Darbar, or department follow-up appointment.</p>
  </div>
  <div class="row">
    <a class="btn" href="list.php">Back to Appointments</a>
  </div>
</div>

<div class="card">
  <form id="apptNewForm" class="stack" novalidate>
    <div class="grid-2">
      <label style="grid-column:1/-1">
        <span>Appointment Title <span class="req">*</span></span>
        <input type="text" id="apTitle" maxlength="160" required placeholder="e.g. Janata Darbar consultation · Water supply follow-up">
      </label>

      <label>
        <span>Meeting Type <span class="req">*</span></span>
        <select id="apType" required>
          <option value="Janata Darbar">Janata Darbar</option>
          <option value="Office consultation">Office Consultation</option>
          <option value="Department follow-up">Department Follow-up</option>
        </select>
      </label>

      <label>
        <span>Ward <span class="req">*</span></span>
        <select id="apWard" required>
          <option value="">Loading wards...</option>
        </select>
      </label>

      <label>
        <span>Citizen <small class="minor">(optional)</small></span>
        <select id="apResident">
          <option value="">Search citizen by name or reference...</option>
        </select>
      </label>

      <label>
        <span>Linked Request <small class="minor">(optional)</small></span>
        <select id="apCase">
          <option value="">None</option>
        </select>
      </label>

      <label>
        <span>Preferred Date <span class="req">*</span></span>
        <input type="date" id="apDate" required value="<?= date('Y-m-d') ?>" placeholder="dd-MMM-yyyy">
      </label>

      <label>
        <span>Preferred Time <span class="req">*</span></span>
        <input type="time" id="apTime" required value="10:00">
      </label>

      <label>
        <span>Venue / Meeting Link</span>
        <input type="text" id="apVenue" maxlength="500" placeholder="Constituency service desk or online link">
      </label>

      <label>
        <span>Accessibility Requirement</span>
        <input type="text" id="apAccess" maxlength="1000" placeholder="e.g. Ground-floor desk, wheelchair access">
      </label>

      <label style="grid-column:1/-1">
        <span>Details <span class="req">*</span></span>
        <textarea id="apDetails" rows="4" required placeholder="Purpose of meeting, key documents to review, and citizen request summary..."></textarea>
      </label>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn primary" id="saveBtn">Book Appointment</button>
      <a class="btn" href="list.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var params = new URLSearchParams(location.search);
  var preResId = params.get('resident_id') || '';

  var wardSel = document.getElementById('apWard');
  var resSel = document.getElementById('apResident');
  var caseSel = document.getElementById('apCase');
  var saveBtn = document.getElementById('saveBtn');

  function initResidentSelect2() {
    if (!window.jQuery || !jQuery.fn.select2) return;
    jQuery('#apResident').select2({
      width: '100%',
      placeholder: 'Search citizen by name, reference, or EPIC...',
      allowClear: true,
      ajax: {
        delay: 250,
        transport: function (p, success, failure) {
          var q = (p.data && p.data.term) ? p.data.term.trim() : '';
          var url = 'residents?limit=50' + (q ? '&q=' + encodeURIComponent(q) : '');
          JanApi.get(url).then(function (res) {
            if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
              success({ results: [] });
              return;
            }
            success({
              results: res.data.items.map(function (r) {
                return { id: String(r.id), text: r.display_name + ' (' + r.resident_ref + ')' };
              })
            });
          }).catch(failure);
        }
      }
    });
  }

  var prePromise = preResId
    ? JanApi.get('residents/' + encodeURIComponent(preResId))
    : JanApi.get('residents?limit=50');

  Promise.all([
    JanApi.get('wards'),
    prePromise,
    JanApi.get('cases?limit=100')
  ]).then(function (results) {
    var wards = (results[0].ok && results[0].data && results[0].data.items) ? results[0].data.items : [];
    var rRes = results[1];
    var cases = (results[2].ok && results[2].data && results[2].data.items) ? results[2].data.items : [];

    wardSel.innerHTML = '<option value="">Select ward...</option>' + wards.map(function (w) {
      return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc((w.ward_code ? w.ward_code + ' · ' : '') + w.ward_name) + '</option>';
    }).join('');

    if (preResId && rRes.ok && rRes.data && rRes.data.id) {
      var pr = rRes.data;
      resSel.innerHTML = '<option value="' + JanUI.esc(pr.id) + '" selected>' + JanUI.esc(pr.display_name + ' (' + pr.resident_ref + ')') + '</option>';
      if (pr.ward_id) wardSel.value = String(pr.ward_id);
    } else {
      var list = (rRes.ok && rRes.data && Array.isArray(rRes.data.items)) ? rRes.data.items : [];
      resSel.innerHTML = '<option value="">Select citizen (optional)...</option>' + list.map(function (r) {
        return '<option value="' + JanUI.esc(r.id) + '">' + JanUI.esc(r.display_name + ' (' + r.resident_ref + ')') + '</option>';
      }).join('');
    }

    caseSel.innerHTML = '<option value="">None</option>' + cases.map(function (c) {
      return '<option value="' + JanUI.esc(c.id) + '">' + JanUI.esc(c.reference + ' · ' + c.title) + '</option>';
    }).join('');

    initResidentSelect2();
    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#apWard').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
      jQuery('#apCase').select2({ width: '100%', minimumResultsForSearch: 0 });
    }
  });

  document.getElementById('apptNewForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var payload = {
      title: document.getElementById('apTitle').value.trim(),
      meeting_type: document.getElementById('apType').value,
      ward_id: wardSel.value ? parseInt(wardSel.value, 10) : '',
      resident_id: resSel.value ? parseInt(resSel.value, 10) : null,
      case_id: caseSel.value ? parseInt(caseSel.value, 10) : null,
      preferred_on: document.getElementById('apDate').value.trim(),
      preferred_time: document.getElementById('apTime').value.trim(),
      venue_or_url: document.getElementById('apVenue').value.trim() || null,
      accessibility_note: document.getElementById('apAccess').value.trim() || null,
      details: document.getElementById('apDetails').value.trim()
    };

    if (!payload.title || !payload.meeting_type || !payload.ward_id || !payload.preferred_on || !payload.preferred_time || !payload.details) {
      JanUI.swalError('Validation Error', 'Title, Meeting Type, Ward, Preferred Date, Preferred Time, and Details are required.');
      return;
    }

    saveBtn.disabled = true;
    JanApi.post('appointments', payload).then(function (res) {
      saveBtn.disabled = false;
      if (!res.ok) {
        JanUI.swalError('Booking Failed', res.message || 'Unable to book appointment.');
        return;
      }
      JanUI.swalSuccess('Appointment Booked', '"' + payload.title + '" has been scheduled.').then(function () {
        location.href = 'list.php';
      });
    });
  });
});
</script>

