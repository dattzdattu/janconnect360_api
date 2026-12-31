<?php
$base   = '../../../';
$title  = 'Assign Selected Requests';
$active = 'requests';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services · Bulk Assignment</div>
    <h1>Assign Selected Requests</h1>
    <p id="bulkSub">Loading selected requests...</p>
  </div>
  <div class="row">
    <a class="btn" href="list.php">Back to Requests</a>
  </div>
</div>

<div class="stack">
  <div class="card">
    <h2>Selected Requests</h2>
    <div class="tablewrap" style="margin-top:10px">
      <table class="table">
        <thead>
          <tr>
            <th>Reference</th>
            <th>Request</th>
            <th>Current Assignee</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody id="selectedTbody">
          <tr><td colspan="4" class="minor">Loading...</td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <form id="bulkAssignForm" class="stack" novalidate>
      <div class="form-alert" data-form-alert hidden></div>

      <div class="grid-2">
        <label>
          <span>Assign To <span class="req">*</span></span>
          <select name="owner_user_id" id="bulkOwnerSelect" required>
            <option value="">Select staff...</option>
          </select>
        </label>

        <label>
          <span>Due Date <span class="req">*</span></span>
          <input type="date" name="follow_up_due_at" id="bulkDueInput" required>
        </label>
      </div>

      <label>
        <span>Assignment Note</span>
        <textarea name="note" maxlength="1000" placeholder="Optional note for this bulk assignment..."></textarea>
      </label>

      <div class="row">
        <button type="submit" class="btn primary" id="applyBulkBtn">Apply Assignments</button>
        <a class="btn" href="list.php">Cancel</a>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var params = new URLSearchParams(location.search);
  var rawIds = (params.get('ids') || '').split(',').map(function (x) { return parseInt(x, 10); }).filter(function (n) { return n > 0; });

  if (rawIds.length === 0) {
    location.href = 'list.php';
    return;
  }

  document.getElementById('bulkSub').textContent = rawIds.length + ' open request(s) selected.';

  var tbody = document.getElementById('selectedTbody');
  var form = document.getElementById('bulkAssignForm');
  var btn = document.getElementById('applyBulkBtn');
  var ownerSel = document.getElementById('bulkOwnerSelect');

  JanApi.get('options/users').then(function (res) {
    if (!res.ok || !res.data || !Array.isArray(res.data.items)) return;
    ownerSel.innerHTML = '<option value="">Select staff...</option>' + res.data.items.map(function (u) {
      return '<option value="' + JanUI.esc(u.id) + '">' + JanUI.esc(u.label + ' (' + u.email + ')') + '</option>';
    }).join('');
    if (window.jQuery) jQuery(ownerSel).trigger('change.select2');
  });

  Promise.all(rawIds.map(function (id) { return JanApi.get('cases/' + id); })).then(function (results) {
    var rows = results.filter(function (r) { return r.ok && r.data; }).map(function (r) { return r.data; });
    if (rows.length === 0) {
      tbody.innerHTML = '<tr><td colspan="4" class="minor">No matching requests found.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(function (c) {
      return '<tr>' +
        '<td><code>' + JanUI.esc(c.reference) + '</code></td>' +
        '<td><strong>' + JanUI.esc(c.title) + '</strong></td>' +
        '<td>' + JanUI.esc(c.owner_name || 'Unassigned') + '</td>' +
        '<td>' + JanUI.pill(c.status) + '</td>' +
      '</tr>';
    }).join('');
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var ok = JanValidate.checkForm(form, {
      owner_user_id: { required: true, label: 'Assign To' },
      follow_up_due_at: { required: true, label: 'Due Date' }
    });
    if (!ok) return;

    btn.disabled = true;
    btn.textContent = 'Applying...';

    JanApi.post('cases/bulk-assign', {
      case_ids: rawIds,
      owner_user_id: parseInt(form.owner_user_id.value, 10),
      follow_up_due_at: form.follow_up_due_at.value + 'T17:30:00Z'
    }).then(function (res) {
      btn.disabled = false;
      btn.textContent = 'Apply Assignments';
      if (!res.ok || !res.data) {
        JanValidate.showErrors(form, res.errors, res.message || 'Bulk assignment failed.');
        return;
      }
      var okCount = (res.data.results || []).filter(function (r) { return r.ok; }).length;
      JanUI.swalSuccess('Assigned', okCount + ' request(s) assigned successfully.').then(function () {
        location.href = 'list.php';
      });
    });
  });
});
</script>

