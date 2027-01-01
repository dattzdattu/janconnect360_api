<?php
$base   = '../../../';
$title  = 'Edit Appointment';
$active = 'appointments';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Appointments</div>
    <h1 id="pageTitle">Edit Appointment</h1>
    <p id="pageSub">Update appointment details, schedule preference, venue, and notes.</p>
  </div>
  <div class="row">
    <a class="btn" id="viewBtn" href="list.php">View</a>
    <a class="btn" href="list.php">Back to Appointments</a>
  </div>
</div>

<div class="card">
  <form id="apptEditForm" class="stack" novalidate>
    <div class="grid-2">
      <label style="grid-column:1/-1">
        <span>Appointment Title <span class="req">*</span></span>
        <input type="text" id="apTitle" maxlength="160" required>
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
        <input type="date" id="apDate" required placeholder="dd-MMM-yyyy">
      </label>

      <label>
        <span>Preferred Time <span class="req">*</span></span>
        <input type="time" id="apTime" required>
      </label>

      <label>
        <span>Venue / Meeting Link</span>
        <input type="text" id="apVenue" maxlength="500">
      </label>

      <label>
        <span>Accessibility Requirement</span>
        <input type="text" id="apAccess" maxlength="1000">
      </label>

      <label style="grid-column:1/-1">
        <span>Details <span class="req">*</span></span>
        <textarea id="apDetails" rows="4" required></textarea>
      </label>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn primary" id="saveBtn">Save Changes</button>
      <a class="btn" href="list.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('viewBtn').href = 'view.php?id=' + encodeURIComponent(id);
  var wardSel = document.getElementById('apWard');
  var resSel = document.getElementById('apResident');
  var caseSel = document.getElementById('apCase');
  var saveBtn = document.getElementById('saveBtn');
  var currentVer = '1';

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

  Promise.all([
    JanApi.get('wards'),
    JanApi.get('cases?limit=100'),
    JanApi.get('appointments/' + encodeURIComponent(id))
  ]).then(function (results) {
    var wards = (results[0].ok && results[0].data && results[0].data.items) ? results[0].data.items : [];
    var cases = (results[1].ok && results[1].data && results[1].data.items) ? results[1].data.items : [];
    var aRes = results[2];

    wardSel.innerHTML = '<option value="">Select ward...</option>' + wards.map(function (w) {
      return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc((w.ward_code ? w.ward_code + ' · ' : '') + w.ward_name) + '</option>';
    }).join('');

    caseSel.innerHTML = '<option value="">None</option>' + cases.map(function (c) {
      return '<option value="' + JanUI.esc(c.id) + '">' + JanUI.esc(c.reference + ' · ' + c.title) + '</option>';
    }).join('');

    if (!aRes.ok || !aRes.data) {
      JanUI.swalError('Not Found', aRes.message || 'Appointment not found.');
      return;
    }
    var a = aRes.data;
    currentVer = a.row_version || '1';
    document.getElementById('pageTitle').textContent = a.title;
    document.getElementById('pageSub').textContent = (a.meeting_type || '') + (a.ward_name ? ' · ' + a.ward_name : '');

    document.getElementById('apTitle').value = a.title || '';
    document.getElementById('apType').value = a.meeting_type || 'Janata Darbar';
    wardSel.value = String(a.ward_id || '');
    caseSel.value = a.case_id ? String(a.case_id) : '';
    document.getElementById('apDate').value = a.preferred_on || '';
    if (document.getElementById('apDate')._flatpickr && a.preferred_on) {
      document.getElementById('apDate')._flatpickr.setDate(a.preferred_on, true);
    }
    document.getElementById('apTime').value = a.preferred_time ? String(a.preferred_time).slice(0, 5) : '10:00';
    document.getElementById('apVenue').value = a.venue_or_url || '';
    document.getElementById('apAccess').value = a.accessibility_note || '';
    document.getElementById('apDetails').value = a.details || '';

    if (a.resident_id) {
      resSel.innerHTML = '<option value="' + JanUI.esc(a.resident_id) + '" selected>' +
        JanUI.esc((a.resident_name || '-') + (a.resident_ref ? ' (' + a.resident_ref + ')' : '')) + '</option>';
    }

    initResidentSelect2();
    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#apType').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
      jQuery('#apWard').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
      jQuery('#apCase').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
    }
  });

  document.getElementById('apptEditForm').addEventListener('submit', function (e) {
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
    JanApi.patch('appointments/' + encodeURIComponent(id), payload, '"' + currentVer + '"').then(function (res) {
      saveBtn.disabled = false;
      if (!res.ok) {
        JanUI.swalError('Update Failed', res.message || 'Unable to update appointment.');
        return;
      }
      JanUI.swalSuccess('Updated', 'Appointment details updated.').then(function () {
        location.href = 'view.php?id=' + encodeURIComponent(id);
      });
    });
  });
});
</script>
