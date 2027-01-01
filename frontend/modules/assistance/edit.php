<?php
$base   = '../../../';
$title  = 'Update Scheme Assistance';
$active = 'assistance';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Scheme Assistance</div>
    <h1 id="pageTitle">Update Scheme Assistance</h1>
    <p id="pageSub">Update case details and advance the assistance stage.</p>
  </div>
  <div class="row">
    <a class="btn" id="viewBtn" href="list.php">View</a>
    <a class="btn" href="list.php">Back to Scheme Assistance</a>
  </div>
</div>

<div class="stack">
  <div class="card" id="guidanceCard" hidden>
    <h3 class="section-title">Eligibility &amp; Document Checklist</h3>
    <div id="guidanceBody" class="minor"></div>
  </div>

  <div class="card">
    <form id="assistanceEditForm" class="stack" novalidate>
    <div class="grid-2">
      <label>
        <span>Citizen</span>
        <input type="text" id="aResidentLabel" disabled>
      </label>

      <label>
        <span>Scheme</span>
        <input type="text" id="aSchemeLabel" disabled>
      </label>

      <label>
        <span>Status <span class="req">*</span></span>
        <select id="aStatus">
          <option value="screening">Screening</option>
          <option value="documents_pending">Documents Pending</option>
          <option value="eligible">Eligible</option>
          <option value="ineligible">Ineligible</option>
          <option value="submitted">Submitted</option>
          <option value="approved">Approved</option>
          <option value="rejected">Rejected</option>
          <option value="benefit_received">Benefit Received</option>
          <option value="closed">Closed</option>
        </select>
      </label>

      <label>
        <span>Intake Channel <span class="req">*</span></span>
        <select id="aIntake" required></select>
      </label>

      <label>
        <span>Case Owner</span>
        <select id="aOwner">
          <option value="">Select owner...</option>
        </select>
      </label>

      <label>
        <span>Priority</span>
        <select id="aPriority">
          <option value="normal">Normal</option>
          <option value="high">High</option>
          <option value="urgent">Urgent</option>
          <option value="low">Low</option>
        </select>
      </label>

      <label>
        <span>Department Application Reference</span>
        <input type="text" id="aDeptRef" maxlength="100">
      </label>

      <label>
        <span>Follow-up Deadline</span>
        <input type="date" id="aFollowUp" placeholder="dd-MMM-yyyy">
      </label>

      <label id="benefitDateWrap" hidden>
        <span>Benefit Received On <span class="req">*</span></span>
        <input type="date" id="aBenefitOn" placeholder="dd-MMM-yyyy">
      </label>

      <label id="benefitAmtWrap" hidden>
        <span>Benefit Amount (INR) <span class="req">*</span></span>
        <input type="number" id="aBenefitAmt" min="0" step="1" placeholder="e.g. 2000">
      </label>

      <div style="grid-column:1/-1">
        <label class="check-row">
          <input type="checkbox" id="aDocsChecked">
          <span>Eligibility and documents checked</span>
        </label>
      </div>

      <label style="grid-column:1/-1">
        <span>Screening, Documents &amp; Follow-up Notes <span class="req">*</span></span>
        <textarea id="aNotes" rows="4" required></textarea>
      </label>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn primary" id="saveBtn">Save Changes</button>
      <a class="btn" href="list.php">Cancel</a>
    </div>
  </form>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('viewBtn').href = 'view.php?id=' + encodeURIComponent(id);
  var statusSel = document.getElementById('aStatus');
  var intakeSel = document.getElementById('aIntake');
  var ownerSel = document.getElementById('aOwner');
  var benefitDateWrap = document.getElementById('benefitDateWrap');
  var benefitAmtWrap = document.getElementById('benefitAmtWrap');
  var saveBtn = document.getElementById('saveBtn');

  var currentVer = '1';
  var origStatus = '';

  function toggleBenefitFields() {
    var show = statusSel.value === 'benefit_received';
    benefitDateWrap.hidden = !show;
    benefitAmtWrap.hidden = !show;
  }

  Promise.all([
    JanApi.get('masters?kind=intake_channels&active=1'),
    JanApi.get('users'),
    JanApi.get('assistance/' + encodeURIComponent(id))
  ]).then(function (results) {
    var intakes = (results[0].ok && results[0].data && results[0].data.items) ? results[0].data.items : [];
    var users = (results[1].ok && results[1].data && results[1].data.items) ? results[1].data.items : [];
    var aRes = results[2];

    intakeSel.innerHTML = intakes.map(function (i) {
      return '<option value="' + JanUI.esc(i.id) + '">' + JanUI.esc(i.label) + '</option>';
    }).join('');
    ownerSel.innerHTML = '<option value="">Select owner...</option>' + users.map(function (u) {
      return '<option value="' + JanUI.esc(u.id) + '">' + JanUI.esc(u.display_name + ' (' + u.email + ')') + '</option>';
    }).join('');

    if (!aRes.ok || !aRes.data) {
      JanUI.swalError('Not Found', aRes.message || 'Assistance record not found.');
      return;
    }
    var a = aRes.data;
    currentVer = a.row_version || '1';
    origStatus = a.status;

    document.getElementById('pageTitle').textContent = a.scheme_title || 'Update Scheme Assistance';
    document.getElementById('pageSub').textContent = (a.resident_name || '') + (a.resident_ref ? ' · ' + a.resident_ref : '');
    document.getElementById('aResidentLabel').value = (a.resident_name || '-') + (a.resident_ref ? ' (' + a.resident_ref + ')' : '');
    document.getElementById('aSchemeLabel').value = a.scheme_title || '-';

    statusSel.value = a.status || 'screening';
    var screeningOpt = statusSel.querySelector('option[value="screening"]');
    if (screeningOpt) {
      screeningOpt.disabled = (a.status !== 'screening');
    }

    var guidanceCard = document.getElementById('guidanceCard');
    var guidanceBody = document.getElementById('guidanceBody');
    if (guidanceCard && guidanceBody) {
      guidanceCard.hidden = false;
      var ageTxt = a.resident_age != null ? (a.resident_age + ' yrs') : 'Age not recorded';
      guidanceBody.innerHTML =
        '<div style="margin-bottom:6px"><strong>Citizen:</strong> ' + JanUI.esc(a.resident_name || '-') +
        (a.resident_ref ? ' (' + JanUI.esc(a.resident_ref) + ')' : '') + ' · <strong>Age:</strong> ' + JanUI.esc(ageTxt) +
        (a.resident_ward ? ' · <strong>Ward:</strong> ' + JanUI.esc(a.resident_ward) : '') + '</div>' +
        '<div><strong>Category:</strong> ' + JanUI.esc(a.scheme_category || '-') + '</div>' +
        '<div style="margin-top:4px"><strong>Eligibility:</strong> ' + JanUI.esc(a.scheme_eligibility || 'Check department criteria.') + '</div>' +
        '<div style="margin-top:4px"><strong>Suggested Documents:</strong> ' + JanUI.esc(a.scheme_required_documents || 'None listed.') + '</div>';
    }
    intakeSel.value = String(a.intake_id || '');
    ownerSel.value = String(a.owner_user_id || '');
    document.getElementById('aPriority').value = a.priority || 'normal';
    document.getElementById('aDeptRef').value = a.department_reference || '';

    document.getElementById('aFollowUp').value = a.follow_up_on || '';
    if (document.getElementById('aFollowUp')._flatpickr && a.follow_up_on) {
      document.getElementById('aFollowUp')._flatpickr.setDate(a.follow_up_on, true);
    }
    document.getElementById('aBenefitOn').value = a.benefit_on || '';
    if (document.getElementById('aBenefitOn')._flatpickr && a.benefit_on) {
      document.getElementById('aBenefitOn')._flatpickr.setDate(a.benefit_on, true);
    }
    document.getElementById('aBenefitAmt').value = a.benefit_amount || '';
    document.getElementById('aDocsChecked').checked = !!a.documents_checked;
    document.getElementById('aNotes').value = a.notes || '';

    toggleBenefitFields();

    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#aStatus').select2({ width: '100%', minimumResultsForSearch: 0 }).on('change', toggleBenefitFields).trigger('change');
      jQuery('#aIntake').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
      jQuery('#aOwner').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
      jQuery('#aPriority').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
    } else {
      statusSel.addEventListener('change', toggleBenefitFields);
    }
  });

  document.getElementById('assistanceEditForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var nextStatus = statusSel.value;
    var docsChecked = document.getElementById('aDocsChecked').checked;
    var notes = document.getElementById('aNotes').value.trim();
    var deptRef = document.getElementById('aDeptRef').value.trim() || null;

    if (!notes) {
      JanUI.swalError('Validation Error', 'Notes are required.');
      return;
    }

    var patchPayload = {
      intake_id: parseInt(intakeSel.value, 10),
      owner_user_id: ownerSel.value ? parseInt(ownerSel.value, 10) : '',
      priority: document.getElementById('aPriority').value,
      department_reference: deptRef,
      follow_up_on: document.getElementById('aFollowUp').value.trim() || null,
      documents_checked: docsChecked,
      notes: notes
    };

    saveBtn.disabled = true;
    JanApi.patch('assistance/' + encodeURIComponent(id), patchPayload, '"' + currentVer + '"').then(function (pRes) {
      if (!pRes.ok) {
        saveBtn.disabled = false;
        JanUI.swalError('Update Failed', pRes.message || 'Unable to update assistance record.');
        return;
      }
      var newVer = (pRes.data && pRes.data.row_version) ? pRes.data.row_version : (parseInt(currentVer, 10) + 1);
      if (nextStatus === origStatus || nextStatus === 'screening') {
        saveBtn.disabled = false;
        JanUI.swalSuccess('Updated', 'Assistance record updated.').then(function () {
          location.href = 'view.php?id=' + encodeURIComponent(id);
        });
        return;
      }

      var transPayload = {
        status: nextStatus,
        department_reference: deptRef,
        documents_checked: docsChecked,
        notes: notes
      };
      if (nextStatus === 'benefit_received') {
        transPayload.benefit_on = document.getElementById('aBenefitOn').value.trim();
        transPayload.benefit_amount = document.getElementById('aBenefitAmt').value.trim();
      }

      JanApi.post('assistance/' + encodeURIComponent(id) + '/transition', transPayload, '"' + newVer + '"').then(function (tRes) {
        saveBtn.disabled = false;
        if (!tRes.ok) {
          JanUI.swalError('Stage Update Failed', tRes.message || 'Fields saved, but status transition failed.');
          return;
        }
        JanUI.swalSuccess('Updated', 'Assistance record and stage updated.').then(function () {
          location.href = 'view.php?id=' + encodeURIComponent(id);
        });
      });
    });
  });
});
</script>

