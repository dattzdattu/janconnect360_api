<?php
$base   = '../../../';
$title  = 'View Appointment';
$active = 'appointments';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Appointment</div>
    <h1 id="pageTitle">Appointment</h1>
    <p id="pageSub">-</p>
  </div>
  <div class="row">
    <a class="btn primary" id="editBtn" href="list.php">Edit</a>
    <a class="btn" href="list.php">Back to Appointments</a>
  </div>
</div>

<div class="stack">
  <div class="card">
    <h3 class="section-title">Appointment Details</h3>
    <div class="grid-2" id="detailGrid">
      <div class="minor">Loading appointment...</div>
    </div>
    <div class="detail-item" style="margin-top:14px">
      <span class="detail-label">Details</span>
      <div class="detail-val" id="vDetails">-</div>
    </div>
  </div>

  <div class="card" id="actionsCard" hidden>
    <h3 class="section-title">Slot Confirmation &amp; Status Actions</h3>
    <div class="row" style="gap:8px;margin-bottom:14px" id="quickStatusBtns">
      <button type="button" class="btn primary" id="btnAttend" hidden>Mark Attended</button>
      <button type="button" class="btn" id="btnNoShow" hidden>Mark No-Show</button>
      <button type="button" class="btn" id="btnCancel" hidden>Cancel Appointment</button>
    </div>

    <form id="slotForm" class="stack" novalidate>
      <div class="grid-2">
        <label>
          <span>Coordinator <span class="req">*</span></span>
          <select id="sCoordinator" required>
            <option value="">Loading staff...</option>
          </select>
        </label>
        <label>
          <span>Duration (minutes) <span class="req">*</span></span>
          <input type="number" id="sDuration" min="5" max="240" value="30" required>
        </label>
        <label>
          <span>Confirmed Date <span class="req">*</span></span>
          <input type="date" id="sDate" required placeholder="dd-MMM-yyyy">
        </label>
        <label>
          <span>Confirmed Time <span class="req">*</span></span>
          <input type="time" id="sTime" required value="10:30">
        </label>
        <label style="grid-column:1/-1">
          <span>Venue / Meeting Link</span>
          <input type="text" id="sVenue" maxlength="500" placeholder="Constituency service desk">
        </label>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn primary" id="slotBtn">Confirm Slot</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('editBtn').href = 'edit.php?id=' + encodeURIComponent(id);
  var currentVer = '1';
  var currentStatus = '';
  var coordSel = document.getElementById('sCoordinator');
  var slotBtn = document.getElementById('slotBtn');

  function loadPage() {
    Promise.all([
      JanApi.get('appointments/' + encodeURIComponent(id)),
      JanApi.get('users')
    ]).then(function (results) {
      var aRes = results[0];
      var users = (results[1].ok && results[1].data && results[1].data.items) ? results[1].data.items : [];

      coordSel.innerHTML = '<option value="">Select coordinator...</option>' + users.map(function (u) {
        return '<option value="' + JanUI.esc(u.id) + '">' + JanUI.esc(u.display_name + ' (' + u.email + ')') + '</option>';
      }).join('');

      var grid = document.getElementById('detailGrid');
      if (!aRes.ok || !aRes.data) {
        grid.innerHTML = '<div class="minor">' + JanUI.esc(aRes.message || 'Appointment not found.') + '</div>';
        return;
      }
      var a = aRes.data;
      currentVer = a.row_version || '1';
      currentStatus = a.status;

      document.getElementById('pageTitle').textContent = a.title;
      document.getElementById('pageSub').textContent = (a.meeting_type || '') + (a.ward_name ? ' · ' + a.ward_name : '');

      var citizenHtml = a.resident_id
        ? '<a href="../citizens/view.php?id=' + encodeURIComponent(a.resident_id) + '">' +
          JanUI.esc((a.resident_name || '-') + (a.resident_ref ? ' (' + a.resident_ref + ')' : '')) + '</a>'
        : 'Walk-in / General';

      var caseHtml = a.case_id
        ? '<a href="../requests/view.php?id=' + encodeURIComponent(a.case_id) + '">' +
          JanUI.esc((a.case_reference || '') + (a.case_title ? ' · ' + a.case_title : '')) + '</a>'
        : '-';

      grid.innerHTML =
        '<div class="detail-item"><span class="detail-label">Meeting Type</span><div class="detail-val">' + JanUI.esc(a.meeting_type || '-') + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Status</span><div class="detail-val">' + JanUI.pill(a.status) + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Citizen</span><div class="detail-val">' + citizenHtml + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Ward</span><div class="detail-val">' + JanUI.esc(a.ward_name || '-') + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Preferred Date &amp; Time</span><div class="detail-val">' +
          JanUI.esc(JanUI.formatDate(a.preferred_on) + (a.preferred_time ? ' · ' + String(a.preferred_time).slice(0, 5) : '')) + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Confirmed Slot</span><div class="detail-val">' +
          (a.confirmed_start ? JanUI.esc(JanUI.formatDate(a.confirmed_start) + ' · ' + new Date(a.confirmed_start).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) + ' (' + (a.duration_min || 30) + ' min)') : '-') + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Coordinator</span><div class="detail-val">' + JanUI.esc(a.coordinator_name || '-') + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Venue / Meeting Link</span><div class="detail-val">' + JanUI.esc(a.venue_or_url || '-') + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Linked Request</span><div class="detail-val">' + caseHtml + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Accessibility Note</span><div class="detail-val">' + JanUI.esc(a.accessibility_note || '-') + '</div></div>';

      document.getElementById('vDetails').textContent = a.details || '-';

      var actionsCard = document.getElementById('actionsCard');
      var isFinal = (a.status === 'attended' || a.status === 'cancelled');
      actionsCard.hidden = isFinal;
      if (!isFinal) {
        var canComplete = (a.status === 'confirmed' || a.status === 'rescheduled');
        document.getElementById('btnAttend').hidden = !canComplete;
        document.getElementById('btnNoShow').hidden = !canComplete;
        document.getElementById('btnCancel').hidden = canComplete;
        slotBtn.textContent = canComplete ? 'Reschedule Slot' : 'Confirm Slot';

        if (a.coordinator_user_id) coordSel.value = String(a.coordinator_user_id);
        else if (users.length === 1) coordSel.value = String(users[0].id);
        if (a.duration_min) document.getElementById('sDuration').value = String(a.duration_min);
        document.getElementById('sVenue').value = a.venue_or_url || '';
        if (a.preferred_on) {
          document.getElementById('sDate').value = a.preferred_on;
          if (document.getElementById('sDate')._flatpickr) {
            document.getElementById('sDate')._flatpickr.setDate(a.preferred_on, true);
          }
        }
        if (a.preferred_time) document.getElementById('sTime').value = String(a.preferred_time).slice(0, 5);
        if (window.jQuery && jQuery.fn.select2) {
          jQuery('#sCoordinator').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
        }
      }
    });
  }

  function runTransition(action, extra) {
    var payload = Object.assign({ action: action }, extra || {});
    JanApi.post('appointments/' + encodeURIComponent(id) + '/transition', payload, { 'If-Match': '"' + currentVer + '"' }).then(function (res) {
      if (!res.ok) {
        JanUI.swalError('Action Failed', res.message || 'Unable to update appointment.');
        return;
      }
      JanUI.swalSuccess('Updated', 'Appointment status updated to ' + res.data.status + '.');
      loadPage();
    });
  }

  document.getElementById('slotForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var coord = coordSel.value;
    var dt = document.getElementById('sDate').value.trim();
    var tm = document.getElementById('sTime').value.trim();
    var dur = parseInt(document.getElementById('sDuration').value || '30', 10);
    var ven = document.getElementById('sVenue').value.trim() || null;

    if (!coord || !dt || !tm) {
      JanUI.swalError('Validation Error', 'Coordinator, Confirmed Date, and Confirmed Time are required.');
      return;
    }

    var action = (currentStatus === 'confirmed' || currentStatus === 'rescheduled') ? 'reschedule' : 'confirm';
    runTransition(action, {
      coordinator_user_id: parseInt(coord, 10),
      confirmed_start: dt + 'T' + tm + ':00',
      duration_min: dur,
      venue_or_url: ven
    });
  });

  document.getElementById('btnAttend').addEventListener('click', function () {
    JanUI.swalConfirm('Mark Attended?', 'Confirm that this citizen attended the appointment.', 'Yes, Attended').then(function (r) {
      if (r.isConfirmed) runTransition('attend');
    });
  });

  document.getElementById('btnNoShow').addEventListener('click', function () {
    JanUI.swalConfirm('Mark No-Show?', 'Mark that the citizen did not attend this slot.', 'Yes, No-Show').then(function (r) {
      if (r.isConfirmed) runTransition('no_show');
    });
  });

  document.getElementById('btnCancel').addEventListener('click', function () {
    JanUI.swalConfirm('Cancel Appointment?', 'This appointment will be marked as cancelled.', 'Yes, Cancel').then(function (r) {
      if (r.isConfirmed) runTransition('cancel');
    });
  });

  loadPage();
});
</script>

