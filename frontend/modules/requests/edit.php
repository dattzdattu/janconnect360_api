<?php
$base   = '../../../';
$title  = 'Update Request';
$active = 'requests';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Requests</div>
    <h1 id="editHeading">Update Request</h1>
    <p id="editSub">Update request status, assignment, details, or attach a supporting document.</p>
  </div>
  <div class="row">
    <a class="btn" id="backViewBtn" href="list.php">Back to Request</a>
  </div>
</div>

<div class="card">
  <form id="requestEditForm" class="stack" novalidate>
    <div class="form-alert" data-form-alert hidden></div>

    <div class="grid-2">
      <label>
        <span>Status / Action</span>
        <select name="action" id="actionSelect">
          <option value="">Keep Current Status (Details Only)</option>
        </select>
      </label>

      <label>
        <span>Priority <span class="req">*</span></span>
        <select name="priority" required>
          <option value="low">Low</option>
          <option value="normal">Normal</option>
          <option value="high">High</option>
          <option value="urgent">Urgent</option>
        </select>
      </label>

      <label id="trUserWrap" hidden>
        <span>Assign To <span class="req">*</span></span>
        <select name="owner_user_id" id="trUserSelect"></select>
      </label>

      <label id="trDeptWrap" hidden>
        <span>Department <span class="req">*</span></span>
        <select name="department_id" id="trDeptSelect"></select>
      </label>

      <label id="trDeptRefWrap" hidden>
        <span>Dept Reference</span>
        <input type="text" name="department_reference" maxlength="100" placeholder="Optional dept ticket/file #">
      </label>

      <label id="trDueWrap" hidden>
        <span>Due Date <span class="req">*</span></span>
        <input type="date" name="follow_up_due_at" id="trDueInput">
      </label>

      <label id="trVisibilityWrap" hidden>
        <span>Visibility</span>
        <select name="visibility">
          <option value="requester" selected>Visible to Citizen &amp; Staff</option>
          <option value="internal">Internal Office Note Only</option>
        </select>
      </label>

      <label style="grid-column:1/-1">
        <span>Request Title <span class="req">*</span></span>
        <input type="text" name="title" maxlength="160" required>
      </label>

      <label>
        <span>Landmark / Location</span>
        <input type="text" name="landmark" maxlength="200">
      </label>

      <label>
        <span>Supporting Document <small class="minor">(optional, PDF or image, max 10 MB)</small></span>
        <input type="file" name="support_doc" id="supportDocInput" accept=".pdf,image/jpeg,image/png,image/webp">
      </label>
    </div>

    <label id="trResolutionWrap" hidden>
      <span>Resolution Outcome <span class="req">*</span></span>
      <textarea name="resolution_outcome" maxlength="2000" placeholder="Summary of how the issue was resolved..."></textarea>
    </label>

    <label id="trNoteWrap" hidden>
      <span>Update Note <span class="req">*</span></span>
      <textarea name="note" maxlength="4000" placeholder="Record what changed and the next step..."></textarea>
    </label>

    <label>
      <span>Description <span class="req">*</span></span>
      <textarea name="description" maxlength="8000" required></textarea>
    </label>

    <div class="row">
      <button type="submit" class="btn primary" id="updateReqBtn">Save Update</button>
      <a class="btn" id="cancelEditBtn" href="list.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'list.php'; return; }

  var form = document.getElementById('requestEditForm');
  var btn = document.getElementById('updateReqBtn');
  var actionSel = document.getElementById('actionSelect');
  var fileInput = document.getElementById('supportDocInput');
  var currentCase = null;
  var currentEtag = null;

  var viewHref = 'view.php?id=' + encodeURIComponent(id);
  document.getElementById('backViewBtn').href = viewHref;
  document.getElementById('cancelEditBtn').href = viewHref;

  function fillOptions(sel, items, placeholder, fmt) {
    sel.innerHTML = '<option value="">' + placeholder + '</option>' + items.map(function (it) {
      return '<option value="' + JanUI.esc(it.id) + '">' + JanUI.esc(fmt ? fmt(it) : it.label) + '</option>';
    }).join('');
    if (window.jQuery) jQuery(sel).trigger('change.select2');
  }

  function populateActions(status) {
    var opts = [{ val: '', label: 'Keep Current Status (' + status.replace(/_/g, ' ') + ')' }];
    if (['received', 'assigned', 'in_progress', 'reopened'].indexOf(status) !== -1) {
      opts.push({ val: status === 'received' ? 'assign' : 'reassign', label: status === 'received' ? 'Assign Staff (assigned)' : 'Reassign Staff (assigned)' });
    }
    if (['assigned', 'reopened'].indexOf(status) !== -1) opts.push({ val: 'start', label: 'Start Work (in progress)' });
    if (['assigned', 'in_progress', 'reopened'].indexOf(status) !== -1) opts.push({ val: 'refer', label: 'Refer to Department (referred)' });
    if (['assigned', 'in_progress', 'referred'].indexOf(status) !== -1) opts.push({ val: 'resolve', label: 'Mark Resolved (resolved)' });
    if (status === 'resolved') opts.push({ val: 'close', label: 'Close Request (closed)' });
    if (['resolved', 'closed'].indexOf(status) !== -1) opts.push({ val: 'reopen', label: 'Reopen Request (reopened)' });
    if (['closed', 'rejected'].indexOf(status) === -1) opts.push({ val: 'reject', label: 'Reject Request (rejected)' });

    actionSel.innerHTML = opts.map(function (o) {
      return '<option value="' + o.val + '">' + JanUI.esc(o.label) + '</option>';
    }).join('');
    if (window.jQuery) jQuery(actionSel).trigger('change.select2');
  }

  function toggleWorkflowFields() {
    var action = actionSel.value;
    var isAssign = (action === 'assign' || action === 'reassign');
    var isRefer = (action === 'refer');
    var isResolve = (action === 'resolve');
    var hasAction = action !== '';

    document.getElementById('trUserWrap').hidden = !isAssign;
    document.getElementById('trDeptWrap').hidden = !isRefer;
    document.getElementById('trDeptRefWrap').hidden = !isRefer;
    document.getElementById('trDueWrap').hidden = !(isAssign || isRefer);
    document.getElementById('trVisibilityWrap').hidden = !hasAction;
    document.getElementById('trResolutionWrap').hidden = !isResolve;
    document.getElementById('trNoteWrap').hidden = !hasAction;
  }

  if (window.jQuery) jQuery(actionSel).on('change', toggleWorkflowFields);
  else actionSel.addEventListener('change', toggleWorkflowFields);

  Promise.all([
    JanApi.get('options/users'),
    JanApi.get('options/departments'),
    JanApi.get('cases/' + encodeURIComponent(id))
  ]).then(function (res) {
    if (res[0].ok && res[0].data) fillOptions(document.getElementById('trUserSelect'), res[0].data.items || [], 'Select staff...', function (u) { return u.label + ' (' + u.email + ')'; });
    if (res[1].ok && res[1].data) fillOptions(document.getElementById('trDeptSelect'), res[1].data.items || [], 'Select department...');

    if (!res[2].ok || !res[2].data) {
      JanValidate.showAlert(form, res[2].message || 'Request not found.', 'error');
      return;
    }
    var c = res[2].data;
    currentCase = c;
    currentEtag = res[2].etag || ('"' + c.row_version + '"');

    document.getElementById('editHeading').textContent = 'Update ' + c.reference;
    document.getElementById('editSub').textContent = 'Current status: ' + c.status.replace(/_/g, ' ') + ' · Updated ' + JanUI.formatDate(c.updated_at);

    form.title.value = c.title || '';
    form.landmark.value = c.landmark || '';
    form.description.value = c.description || '';
    if (window.jQuery) jQuery(form.priority).val(c.priority || 'normal').trigger('change.select2');
    else form.priority.value = c.priority || 'normal';

    if (c.owner_user_id) {
      if (window.jQuery) jQuery('#trUserSelect').val(String(c.owner_user_id)).trigger('change.select2');
      else document.getElementById('trUserSelect').value = String(c.owner_user_id);
    }

    if (c.follow_up_due_at) {
      var dueInput = document.getElementById('trDueInput');
      var ymd = c.follow_up_due_at.slice(0, 10);
      if (dueInput._flatpickr) dueInput._flatpickr.setDate(ymd, true);
      else dueInput.value = ymd;
    }

    populateActions(c.status);
    toggleWorkflowFields();
  });

  function uploadFileIfSelected() {
    var file = fileInput && fileInput.files && fileInput.files[0];
    if (!file) return Promise.resolve(null);
    var fd = new FormData();
    fd.append('file', file);
    fd.append('purpose', 'case_evidence');
    return JanApi.post('files', fd);
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var action = actionSel.value;
    var rules = {
      title: { required: true, label: 'Request Title' },
      description: { required: true, label: 'Description' }
    };
    if (action !== '') rules.note = { required: true, label: 'Update Note' };
    if (action === 'assign' || action === 'reassign') {
      rules.owner_user_id = { required: true, label: 'Assign To' };
      rules.follow_up_due_at = { required: true, label: 'Due Date' };
    } else if (action === 'refer') {
      rules.department_id = { required: true, label: 'Department' };
      rules.follow_up_due_at = { required: true, label: 'Due Date' };
    } else if (action === 'resolve') {
      rules.resolution_outcome = { required: true, label: 'Resolution Outcome' };
    }
    if (!JanValidate.checkForm(form, rules)) return;

    btn.disabled = true;
    btn.textContent = 'Saving...';

    uploadFileIfSelected().then(function (fileRes) {
      if (fileRes && !fileRes.ok) {
        btn.disabled = false;
        btn.textContent = 'Save Update';
        JanValidate.showAlert(form, fileRes.message || 'Supporting document upload failed.', 'error');
        return;
      }

      var desc = form.description.value.trim();
      var attachTag = (fileRes && fileRes.data)
        ? (' [Attachment #' + fileRes.data.id + ': ' + fileRes.data.original_name + ']')
        : '';

      if (action === '' && attachTag) {
        desc += '\n\n' + attachTag.trim();
      }

      // 1. Save detail changes first (PATCH)
      JanApi.patch('cases/' + encodeURIComponent(id), {
        title: form.title.value.trim(),
        landmark: form.landmark.value.trim() || null,
        priority: form.priority.value,
        description: desc
      }, currentEtag).then(function (patchRes) {
        if (!patchRes.ok || !patchRes.data) {
          btn.disabled = false;
          btn.textContent = 'Save Update';
          JanValidate.showErrors(form, patchRes.errors, patchRes.message || 'Failed to save changes.');
          return;
        }
        currentEtag = patchRes.etag || ('"' + patchRes.data.row_version + '"');

        if (action === '') {
          btn.disabled = false;
          btn.textContent = 'Save Update';
          JanUI.swalSuccess('Updated', 'Request "' + patchRes.data.reference + '" has been updated.').then(function () {
            location.href = viewHref;
          });
          return;
        }

        // 2. Apply status/workflow transition (POST /transition)
        var trPayload = {
          action: action,
          note: form.note.value.trim() + attachTag,
          visibility: form.visibility.value
        };
        if (action === 'assign' || action === 'reassign') {
          trPayload.owner_user_id = parseInt(form.owner_user_id.value, 10);
          trPayload.follow_up_due_at = form.follow_up_due_at.value + 'T17:30:00Z';
          trPayload.priority = form.priority.value;
        } else if (action === 'refer') {
          trPayload.department_id = parseInt(form.department_id.value, 10);
          trPayload.department_reference = form.department_reference.value.trim() || null;
          trPayload.follow_up_due_at = form.follow_up_due_at.value + 'T17:30:00Z';
        } else if (action === 'resolve') {
          trPayload.resolution_outcome = form.resolution_outcome.value.trim();
        }

        JanApi.post('cases/' + encodeURIComponent(id) + '/transition', trPayload, { 'If-Match': currentEtag }).then(function (trRes) {
          btn.disabled = false;
          btn.textContent = 'Save Update';
          if (!trRes.ok || !trRes.data) {
            JanValidate.showErrors(form, trRes.errors, trRes.message || 'Workflow update failed.');
            return;
          }
          JanUI.swalSuccess('Updated', 'Request "' + trRes.data.reference + '" is now "' + trRes.data.status.replace(/_/g, ' ') + '".').then(function () {
            location.href = viewHref;
          });
        });
      });
    });
  });
});
</script>
