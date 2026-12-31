<?php
$base   = '../../../';
$title  = 'Add Polling Station';
$active = 'polling_stations';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Administration · Polling Stations</div>
    <h1>Add Polling Station</h1>
    <p>Create a polling station master with village, taluka, district, state, and PIN details.</p>
  </div>
  <div class="row">
    <a class="btn" href="list.php">Back to Polling Stations</a>
  </div>
</div>

<div class="card">
  <form id="stationNewForm" class="stack" novalidate>
    <div class="grid-2">
      <label>
        <span>Ward <span class="req">*</span></span>
        <select id="wardSelect" required>
          <option value="">Loading wards...</option>
        </select>
      </label>
      <label>
        <span>Part Code <span class="req">*</span></span>
        <input type="text" id="partCode" required placeholder="e.g. P-037">
      </label>

      <label style="grid-column:1/-1">
        <span>Polling Station Name <span class="req">*</span></span>
        <input type="text" id="boothName" required placeholder="e.g. 37 - St. Clara High School, Assonora (West Wing)">
      </label>

      <label style="grid-column:1/-1">
        <span>Station Address</span>
        <input type="text" id="stationAddress" placeholder="Building / street address">
      </label>

      <label>
        <span>Village / City</span>
        <input type="text" id="villageCity" placeholder="e.g. Assonora">
      </label>
      <label>
        <span>Taluka / Block</span>
        <input type="text" id="taluka" placeholder="e.g. Bardez">
      </label>

      <label>
        <span>District</span>
        <input type="text" id="district" placeholder="e.g. North Goa">
      </label>
      <label>
        <span>State</span>
        <input type="text" id="state" value="Goa" placeholder="e.g. Goa">
      </label>

      <label>
        <span>PIN Code</span>
        <input type="text" id="pin" maxlength="6" placeholder="e.g. 403503">
      </label>
      <label>
        <span>Eligible Electors</span>
        <input type="number" id="eligibleTotal" min="0" value="0">
      </label>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn primary" id="saveBtn">Save Polling Station</button>
      <a class="btn" href="list.php">Cancel</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var wardSelect = document.getElementById('wardSelect');
  var saveBtn = document.getElementById('saveBtn');

  JanApi.get('wards').then(function (res) {
    var wards = (res.ok && res.data && Array.isArray(res.data.items)) ? res.data.items : [];
    wardSelect.innerHTML = '<option value="">Select ward...</option>' + wards.map(function (w) {
      return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc((w.ward_code ? w.ward_code + ' · ' : '') + w.ward_name) + '</option>';
    }).join('');
    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#wardSelect').select2({ width: '100%', minimumResultsForSearch: 0 });
    }
  });

  document.getElementById('stationNewForm').addEventListener('submit', function (e) {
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
      eligible_total: parseInt(document.getElementById('eligibleTotal').value || '0', 10)
    };

    if (!payload.ward_id || !payload.part_code || !payload.booth_name) {
      JanUI.swalError('Validation Error', 'Ward, Part Code, and Polling Station Name are required.');
      return;
    }

    saveBtn.disabled = true;
    JanApi.post('polling-parts', payload).then(function (res) {
      saveBtn.disabled = false;
      if (!res.ok) {
        JanUI.swalError('Create Failed', res.message || 'Unable to create polling station.');
        return;
      }
      JanUI.swalSuccess('Polling Station Created', '"' + payload.booth_name + '" has been added.').then(function () {
        location.href = 'list.php';
      });
    });
  });
});
</script>

