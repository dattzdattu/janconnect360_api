<?php
$base   = '../../../';
$title  = 'Edit Polling Station';
$active = 'polling_stations';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Administration · Polling Stations</div>
    <h1 id="pageTitle">Edit Polling Station</h1>
    <p id="pageSub">Update polling station details and location fields.</p>
  </div>
  <div class="row">
    <a class="btn" id="viewBtn" href="list.php">View</a>
    <a class="btn" href="list.php">Back to Polling Stations</a>
  </div>
</div>

<div class="card">
  <form id="stationEditForm" class="stack" novalidate>
    <div class="grid-2">
      <label>
        <span>Ward <span class="req">*</span></span>
        <select id="wardSelect" required>
          <option value="">Loading wards...</option>
        </select>
      </label>
      <label>
        <span>Part Code <span class="req">*</span></span>
        <input type="text" id="partCode" required>
      </label>

      <label style="grid-column:1/-1">
        <span>Polling Station Name <span class="req">*</span></span>
        <input type="text" id="boothName" required>
      </label>

      <label style="grid-column:1/-1">
        <span>Station Address</span>
        <input type="text" id="stationAddress">
      </label>

      <label>
        <span>Village / City</span>
        <input type="text" id="villageCity">
      </label>
      <label>
        <span>Taluka / Block</span>
        <input type="text" id="taluka">
      </label>

      <label>
        <span>District</span>
        <input type="text" id="district">
      </label>
      <label>
        <span>State</span>
        <input type="text" id="state">
      </label>

      <label>
        <span>PIN Code</span>
        <input type="text" id="pin" maxlength="6">
      </label>
      <label>
        <span>Eligible Electors</span>
        <input type="number" id="eligibleTotal" min="0">
      </label>

      <label>
        <span>Status</span>
        <select id="statusSelect">
          <option value="1">Active</option>
          <option value="0">Inactive</option>
        </select>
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
  var params = new URLSearchParams(location.search);
  var id = params.get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('viewBtn').href = 'view.php?id=' + encodeURIComponent(id);
  var wardSelect = document.getElementById('wardSelect');
  var statusSelect = document.getElementById('statusSelect');
  var saveBtn = document.getElementById('saveBtn');
  var currentVer = '1';

  Promise.all([
    JanApi.get('wards'),
    JanApi.get('polling-parts/' + encodeURIComponent(id))
  ]).then(function (results) {
    var wRes = results[0];
    var sRes = results[1];

    var wards = (wRes.ok && wRes.data && Array.isArray(wRes.data.items)) ? wRes.data.items : [];
    wardSelect.innerHTML = '<option value="">Select ward...</option>' + wards.map(function (w) {
      return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc((w.ward_code ? w.ward_code + ' · ' : '') + w.ward_name) + '</option>';
    }).join('');
    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#wardSelect').select2({ width: '100%', minimumResultsForSearch: 0 });
    }

    if (!sRes.ok || !sRes.data) {
      JanUI.swalError('Not Found', sRes.message || 'Polling station not found.');
      return;
    }
    var s = sRes.data;
    currentVer = s.row_version || '1';
    document.getElementById('pageTitle').textContent = s.booth_name || 'Edit Polling Station';
    document.getElementById('pageSub').textContent = s.part_code || '';

    if (window.jQuery) jQuery('#wardSelect').val(String(s.ward_id || '')).trigger('change');
    else wardSelect.value = String(s.ward_id || '');

    document.getElementById('partCode').value = s.part_code || '';
    document.getElementById('boothName').value = s.booth_name || '';
    document.getElementById('stationAddress').value = s.station_address || '';
    document.getElementById('villageCity').value = s.village_city || '';
    document.getElementById('taluka').value = s.taluka || '';
    document.getElementById('district').value = s.district || '';
    document.getElementById('state').value = s.state || '';
    document.getElementById('pin').value = s.pin || '';
    document.getElementById('eligibleTotal').value = s.eligible_total || 0;

    var actVal = (String(s.active) === '1' || s.active === true) ? '1' : '0';
    if (window.jQuery) jQuery('#statusSelect').val(actVal).trigger('change');
    else statusSelect.value = actVal;
  });

  document.getElementById('stationEditForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var payload = {
      ward_id: parseInt(wardSelect.value || '0', 10) || '',
      part_code: document.getElementById('partCode').value.trim().toUpperCase(),
      booth_name: document.getElementById('boothName').value.trim(),
      station_address: document.getElementById('stationAddress').value.trim(),
      village_city: document.getElementById('villageCity').value.trim(),
      taluka: document.getElementById('taluka').value.trim(),
      district: document.getElementById('district').value.trim(),
      state: document.getElementById('state').value.trim(),
      pin: document.getElementById('pin').value.trim(),
      eligible_total: parseInt(document.getElementById('eligibleTotal').value || '0', 10),
      active: statusSelect.value === '1'
    };

    if (!payload.ward_id || !payload.part_code || !payload.booth_name) {
      JanUI.swalError('Validation Error', 'Ward, Part Code, and Polling Station Name are required.');
      return;
    }

    saveBtn.disabled = true;
    JanApi.patch('polling-parts/' + encodeURIComponent(id), payload, '"' + currentVer + '"').then(function (res) {
      saveBtn.disabled = false;
      if (!res.ok) {
        JanUI.swalError('Update Failed', res.message || 'Unable to update polling station.');
        return;
      }
      JanUI.swalSuccess('Polling Station Updated', '"' + payload.booth_name + '" has been updated.').then(function () {
        location.href = 'view.php?id=' + encodeURIComponent(id);
      });
    });
  });
});
</script>

