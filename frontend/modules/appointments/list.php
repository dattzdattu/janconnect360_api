<?php
$base   = '../../../';
$title  = 'Appointments';
$active = 'appointments';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Citizen Services</div>
    <h1>Appointments &amp; Janata Darbar</h1>
    <p>Schedule, confirm, reschedule, and track citizen consultations and Janata Darbar meetings.</p>
  </div>
  <div class="row">
    <a class="btn primary" href="new.php">+ Book Appointment</a>
  </div>
</div>

<div class="card">
  <div class="filters-bar">
    <div class="filter-select" style="min-width:190px">
      <select id="filterStatus">
        <option value="">All Statuses</option>
        <option value="requested">Requested</option>
        <option value="confirmed">Confirmed</option>
        <option value="rescheduled">Rescheduled</option>
        <option value="attended">Attended</option>
        <option value="no_show">No Show</option>
        <option value="cancelled">Cancelled</option>
      </select>
    </div>
    <div class="filter-select" style="min-width:210px">
      <select id="filterWard">
        <option value="">All Wards</option>
      </select>
    </div>
    <div class="filter-search">
      <input type="text" id="filterQuery" placeholder="Search by title, citizen, venue, or coordinator...">
    </div>
    <button type="button" class="btn" id="resetFilterBtn">Reset</button>
  </div>

  <div class="tablewrap">
    <table class="table">
      <thead>
        <tr>
          <th>Appointment</th>
          <th>Citizen</th>
          <th>Ward</th>
          <th>Date &amp; Time</th>
          <th>Coordinator</th>
          <th>Status</th>
          <th style="width:170px">Actions</th>
        </tr>
      </thead>
      <tbody id="apptTbody">
        <tr><td colspan="7" class="minor">Loading appointments...</td></tr>
      </tbody>
    </table>
  </div>
  <div id="apptPagination" class="pagination-bar" hidden></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var statusSelect = document.getElementById('filterStatus');
  var wardSelect = document.getElementById('filterWard');
  var queryInput = document.getElementById('filterQuery');
  var resetBtn = document.getElementById('resetFilterBtn');
  var tbody = document.getElementById('apptTbody');
  var pager = document.getElementById('apptPagination');

  var allItems = [];
  var currentPage = 1;
  var pageSize = 10;

  JanApi.get('wards').then(function (res) {
    var wards = (res.ok && res.data && Array.isArray(res.data.items)) ? res.data.items : [];
    wardSelect.innerHTML = '<option value="">All Wards</option>' + wards.map(function (w) {
      return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc((w.ward_code ? w.ward_code + ' · ' : '') + w.ward_name) + '</option>';
    }).join('');
    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#filterWard').select2({ width: '100%', minimumResultsForSearch: 0 });
    }
  });

  function renderPage() {
    var st = statusSelect.value;
    var wid = wardSelect.value;
    var q = queryInput.value.trim().toLowerCase();

    var filtered = allItems.filter(function (a) {
      if (st && a.status !== st) return false;
      if (wid && String(a.ward_id) !== String(wid)) return false;
      if (q) {
        var hay = [a.title, a.meeting_type, a.resident_name, a.resident_ref, a.ward_name, a.venue_or_url, a.coordinator_name].join(' ').toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });

    var totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
    if (currentPage > totalPages) currentPage = totalPages;
    var start = (currentPage - 1) * pageSize;
    var slice = filtered.slice(start, start + pageSize);

    if (!slice.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="minor">No appointments found.</td></tr>';
      pager.hidden = true;
      return;
    }

    tbody.innerHTML = slice.map(function (a) {
      var citizenHtml = a.resident_id
        ? '<a href="../citizens/view.php?id=' + encodeURIComponent(a.resident_id) + '"><strong>' + JanUI.esc(a.resident_name || '-') + '</strong></a>' +
          '<div class="minor"><code>' + JanUI.esc(a.resident_ref || '') + '</code></div>'
        : '<span class="minor">Walk-in / General</span>';

      var dtText = a.confirmed_start
        ? JanUI.formatDate(a.confirmed_start) + ' · ' + new Date(a.confirmed_start).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
        : (JanUI.formatDate(a.preferred_on) + (a.preferred_time ? ' · ' + String(a.preferred_time).slice(0, 5) : ''));

      return '<tr>' +
        '<td><strong>' + JanUI.esc(a.title) + '</strong><div class="minor">' + JanUI.esc(a.meeting_type || '-') + '</div></td>' +
        '<td>' + citizenHtml + '</td>' +
        '<td>' + JanUI.esc(a.ward_name || '-') + '</td>' +
        '<td>' + JanUI.esc(dtText) + '</td>' +
        '<td>' + JanUI.esc(a.coordinator_name || '-') + '</td>' +
        '<td>' + JanUI.pill(a.status) + '</td>' +
        '<td><div class="actions">' +
          '<a class="btn small" href="view.php?id=' + encodeURIComponent(a.id) + '">View</a>' +
          '<a class="btn small" href="edit.php?id=' + encodeURIComponent(a.id) + '">Edit</a>' +
        '</div></td>' +
      '</tr>';
    }).join('');

    JanUI.renderPagination(pager, currentPage, pageSize, filtered.length, function (p) {
      currentPage = p;
      renderPage();
    });
  }

  function loadAppointments() {
    tbody.innerHTML = '<tr><td colspan="7" class="minor">Loading appointments...</td></tr>';
    JanApi.get('appointments?limit=100').then(function (res) {
      if (!res.ok || !res.data || !Array.isArray(res.data.items)) {
        tbody.innerHTML = '<tr><td colspan="7" class="minor">' + JanUI.esc(res.message || 'Failed to load appointments.') + '</td></tr>';
        return;
      }
      allItems = res.data.items;
      currentPage = 1;
      renderPage();
    });
  }

  queryInput.addEventListener('input', function () { currentPage = 1; renderPage(); });
  if (window.jQuery) {
    jQuery(statusSelect).on('change', function () { currentPage = 1; renderPage(); });
    jQuery(wardSelect).on('change', function () { currentPage = 1; renderPage(); });
  } else {
    statusSelect.addEventListener('change', function () { currentPage = 1; renderPage(); });
    wardSelect.addEventListener('change', function () { currentPage = 1; renderPage(); });
  }

  resetBtn.addEventListener('click', function () {
    queryInput.value = '';
    if (window.jQuery) {
      jQuery(statusSelect).val('').trigger('change');
      jQuery(wardSelect).val('').trigger('change');
    } else {
      statusSelect.value = '';
      wardSelect.value = '';
      currentPage = 1;
      renderPage();
    }
  });

  loadAppointments();
});
</script>

