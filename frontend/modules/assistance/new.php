<?php

$base = '../../../';
$title = 'Start Scheme Assistance';
$active = 'assistance';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Scheme Assistance</div>
    <h1>Screen Citizen for Scheme Assistance</h1>
    <p>Record an initial eligibility screening, consent, and follow-up details for a citizen.</p>
  </div>
  <div class="row">
    <a class="btn" href="list.php">Back to Scheme Assistance</a>
  </div>
</div>

<div class="stack">
  <div class="card" id="guidanceCard" hidden>
    <h3 class="section-title">Eligibility &amp; Document Checklist</h3>
    <div id="guidanceBody" class="minor"></div>
  </div>

  <div class="card">
    <form id="assistanceNewForm" class="stack" novalidate>
      <div class="grid-2">
        <label>
          <span>Citizen <span class="req">*</span></span>
          <select id="aResident" required>
            <option value="">Loading citizens...</option>
          </select>
        </label>

        <label>
          <span>Scheme <span class="req">*</span></span>
          <select id="aScheme" required>
            <option value="">Loading schemes...</option>
          </select>
        </label>

        <label>
          <span>Intake Channel <span class="req">*</span></span>
          <select id="aIntake" required>
            <option value="">Loading intake channels...</option>
          </select>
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
            <option value="normal" selected>Normal</option>
            <option value="high">High</option>
            <option value="urgent">Urgent</option>
            <option value="low">Low</option>
          </select>
        </label>

        <label>
          <span>Department Application Reference</span>
          <input type="text" id="aDeptRef" maxlength="100" placeholder="Optional dept application number">
        </label>

        <label>
          <span>Follow-up Deadline</span>
          <input type="date" id="aFollowUp" placeholder="dd-MMM-yyyy">
        </label>

        <div class="check-group" style="grid-column:1/-1;padding-top:4px">
          <label class="check-row">
            <input type="checkbox" id="aConsent" checked>
            <span>Citizen consent recorded <span class="req"></span></span>
          </label>
          <label class="check-row">
            <input type="checkbox" id="aDocsChecked">
            <span>Eligibility and documents checked</span>
          </label>
        </div>

        <label style="grid-column:1/-1">
          <span>Screening, Documents &amp; Follow-up Notes <span class="req">*</span></span>
          <textarea id="aNotes" rows="4" required
            placeholder="Record screening observations, documents verified, and next steps..."></textarea>
        </label>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn primary" id="saveBtn">Save Assistance Record</button>
        <a class="btn" href="list.php">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var params = new URLSearchParams(location.search);
    var preResId = params.get('resident_id') || '';

    var resSel = document.getElementById('aResident');
    var schemeSel = document.getElementById('aScheme');
    var intakeSel = document.getElementById('aIntake');
    var ownerSel = document.getElementById('aOwner');
    var guidanceCard = document.getElementById('guidanceCard');
    var guidanceBody = document.getElementById('guidanceBody');
    var saveBtn = document.getElementById('saveBtn');

    var schemeMap = {};
    var selectedResident = null;

    function updateGuidance() {
      var s = schemeMap[schemeSel.value];
      if (!s && !selectedResident) {
        guidanceCard.hidden = true;
        return;
      }
      guidanceCard.hidden = false;
      var html = '';
      if (selectedResident) {
        var ageTxt = selectedResident.age != null ? (selectedResident.age + ' yrs') : (selectedResident.age_band || 'Age not recorded');
        html += '<div style="margin-bottom:6px"><strong>Citizen:</strong> ' + JanUI.esc(selectedResident.display_name) +
          ' (' + JanUI.esc(selectedResident.resident_ref) + ') · <strong>Age:</strong> ' + JanUI.esc(ageTxt) + '</div>';
      }
      if (s) {
        html += '<div><strong>Category:</strong> ' + JanUI.esc(s.service_category || '-') + '</div>' +
          '<div style="margin-top:4px"><strong>Eligibility:</strong> ' + JanUI.esc(s.eligibility || 'Check department criteria.') + '</div>' +
          '<div style="margin-top:4px"><strong>Suggested Documents:</strong> ' + JanUI.esc(s.required_documents || 'None listed.') + '</div>';
      }
      guidanceBody.innerHTML = html;
    }

    function initResidentSelect2() {
      if (!window.jQuery || !jQuery.fn.select2) return;
      jQuery('#aResident').select2({
        width: '100%',
        placeholder: 'Search citizen by name, reference, or EPIC...',
        allowClear: true,
        ajax: {
          delay: 250,
          transport: function (params, success, failure) {
            var q = (params.data && params.data.term) ? params.data.term.trim() : '';
            var url = 'residents?limit=50' + (q ? '&q=' + encodeURIComponent(q) : '');
            JanApi.get(url).then(function (res) {
              if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
                success({ results: [] });
                return;
              }
              success({
                results: res.data.items.map(function (r) {
                  return {
                    id: String(r.id),
                    text: r.display_name + ' (' + r.resident_ref + ')',
                    resident: r
                  };
                })
              });
            }).catch(failure);
          }
        }
      }).on('select2:select', function (e) {
        selectedResident = (e.params && e.params.data && e.params.data.resident) ? e.params.data.resident : null;
        updateGuidance();
      }).on('select2:clear', function () {
        selectedResident = null;
        updateGuidance();
      });
    }

    var prePromise = preResId
      ? JanApi.get('residents/' + encodeURIComponent(preResId))
      : JanApi.get('residents?limit=50');

    Promise.all([
      prePromise,
      JanApi.get('schemes'),
      JanApi.get('masters?kind=intake_channels&active=1'),
      JanApi.get('users')
    ]).then(function (results) {
      var rRes = results[0];
      var schemes = (results[1].ok && results[1].data && results[1].data.items) ? results[1].data.items : [];
      var intakes = (results[2].ok && results[2].data && results[2].data.items) ? results[2].data.items : [];
      var users = (results[3].ok && results[3].data && results[3].data.items) ? results[3].data.items : [];

      if (preResId && rRes.ok && rRes.data && rRes.data.id) {
        var pr = rRes.data;
        selectedResident = pr;
        resSel.innerHTML = '<option value="' + JanUI.esc(pr.id) + '" selected>' + JanUI.esc(pr.display_name + ' (' + pr.resident_ref + ')') + '</option>';
      } else {
        var initialResidents = (rRes.ok && rRes.data && Array.isArray(rRes.data.items)) ? rRes.data.items : [];
        resSel.innerHTML = '<option value="">Select citizen...</option>' + initialResidents.map(function (r) {
          return '<option value="' + JanUI.esc(r.id) + '">' + JanUI.esc(r.display_name + ' (' + r.resident_ref + ')') + '</option>';
        }).join('');
      }

      schemes.forEach(function (s) { schemeMap[String(s.id)] = s; });
      schemeSel.innerHTML = '<option value="">Select scheme...</option>' + schemes.map(function (s) {
        return '<option value="' + JanUI.esc(s.id) + '">' + JanUI.esc(s.title) + '</option>';
      }).join('');

      intakeSel.innerHTML = '<option value="">Select intake channel...</option>' + intakes.map(function (i) {
        return '<option value="' + JanUI.esc(i.id) + '">' + JanUI.esc(i.label) + '</option>';
      }).join('');
      if (intakes.length) intakeSel.value = String(intakes[0].id);

      ownerSel.innerHTML = '<option value="">Select owner...</option>' + users.map(function (u) {
        return '<option value="' + JanUI.esc(u.id) + '">' + JanUI.esc(u.display_name + ' (' + u.email + ')') + '</option>';
      }).join('');
      var curUser = window.JanAuth && JanAuth.getUser ? JanAuth.getUser() : null;
      if (curUser && curUser.id && users.some(function (u) { return String(u.id) === String(curUser.id); })) {
        ownerSel.value = String(curUser.id);
      } else if (users.length === 1) {
        ownerSel.value = String(users[0].id);
      }

      initResidentSelect2();
      if (window.jQuery && jQuery.fn.select2) {
        jQuery('#aScheme').select2({ width: '100%', minimumResultsForSearch: 0 }).on('change', updateGuidance);
        jQuery('#aIntake').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
        jQuery('#aOwner').select2({ width: '100%', minimumResultsForSearch: 0 }).trigger('change');
      } else {
        schemeSel.addEventListener('change', updateGuidance);
      }
      updateGuidance();
    });

    document.getElementById('assistanceNewForm').addEventListener('submit', function (e) {
      e.preventDefault();
      var payload = {
        resident_id: resSel.value ? parseInt(resSel.value, 10) : '',
        scheme_id: schemeSel.value ? parseInt(schemeSel.value, 10) : '',
        intake_id: intakeSel.value ? parseInt(intakeSel.value, 10) : '',
        owner_user_id: ownerSel.value ? parseInt(ownerSel.value, 10) : '',
        priority: document.getElementById('aPriority').value,
        department_reference: document.getElementById('aDeptRef').value.trim() || null,
        follow_up_on: document.getElementById('aFollowUp').value.trim() || null,
        consent_recorded: document.getElementById('aConsent').checked,
        documents_checked: document.getElementById('aDocsChecked').checked,
        notes: document.getElementById('aNotes').value.trim()
      };

      if (!payload.resident_id || !payload.scheme_id || !payload.intake_id || !payload.notes) {
        JanUI.swalError('Validation Error', 'Citizen, Scheme, Intake Channel, and Notes are required.');
        return;
      }
      if (!payload.consent_recorded) {
        JanUI.swalError('Consent Required', 'Citizen consent must be recorded before saving.');
        return;
      }

      saveBtn.disabled = true;
      JanApi.post('assistance', payload).then(function (res) {
        saveBtn.disabled = false;
        if (!res.ok) {
          JanUI.swalError('Save Failed', res.message || 'Unable to save assistance record.');
          return;
        }
        JanUI.swalSuccess('Assistance Saved', 'Scheme assistance screening has been recorded.').then(function () {
          location.href = 'list.php';
        });
      });
    });
  });
</script>

