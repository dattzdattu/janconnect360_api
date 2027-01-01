<?php
$base      = '';
$title     = 'View Job Opportunity';
$public    = true;
$pubActive = 'jobs';
include __DIR__ . '/frontend/includes/header.php';
include __DIR__ . '/frontend/includes/public_nav.php';
?>
<div class="stack" style="gap:16px">
  <div class="page-banner" style="margin-bottom:0">
    <div>
      <div class="overline" id="jdMeta">Public Web · Job Opportunity</div>
      <h1 id="jdTitle">Job Opportunity</h1>
      <p id="jdSub">-</p>
    </div>
    <div class="row">
      <button type="button" class="btn primary" id="applyToggleBtn" hidden>Apply Now</button>
      <a class="btn" href="jobs.php">Back to Job Portal</a>
    </div>
  </div>

  <div class="card" id="jobDetailCard">
    <div class="grid-2" id="jdGrid" style="margin-bottom:14px">
      <div class="minor">Loading opportunity details...</div>
    </div>
    <div class="detail-item" style="margin-bottom:12px">
      <span class="detail-label">Job Description</span>
      <div class="detail-val" id="jdDesc">-</div>
    </div>
    <div class="detail-item">
      <span class="detail-label">Requirements</span>
      <div class="detail-val" id="jdReq">-</div>
    </div>
  </div>

  <div class="card" id="applyCard" hidden>
    <h3 class="section-title">Apply for this Opportunity</h3>
    <div class="form-alert info" id="applySuccessBox" hidden></div>
    <form id="pubApplyForm" class="stack" novalidate>
      <div class="form-alert" data-form-alert hidden></div>
      <div class="grid-2">
        <label>
          <span>EPIC / Voter ID Number <span class="req">*</span></span>
          <input type="text" id="aEpic" maxlength="20" required placeholder="e.g. TIVIM00001" style="text-transform:uppercase">
        </label>

        <label>
          <span>Resume <small class="minor">(optional, PDF / image)</small></span>
          <input type="file" id="aResume" accept=".pdf,image/*">
        </label>

        <label>
          <span>Relevant Skills <span class="req">*</span></span>
          <input type="text" id="aSkills" maxlength="2000" required placeholder="e.g. MS Excel, Typing, Konkani/English">
        </label>

        <label>
          <span>Experience or Qualification <span class="req">*</span></span>
          <input type="text" id="aExp" maxlength="2000" required placeholder="e.g. Graduate, 1 year office experience">
        </label>

        <label style="grid-column:1/-1">
          <span>Application Note <small class="minor">(optional)</small></span>
          <textarea id="aNote" rows="3" maxlength="2000" placeholder="Availability or additional details..."></textarea>
        </label>

        <div style="grid-column:1/-1">
          <label class="check-row">
            <input type="checkbox" id="aConsent" checked>
            <span>The constituency office may review this information for this job application. <span class="req">*</span></span>
          </label>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn primary" id="applySubmitBtn">Submit Application</button>
        <button type="button" class="btn" id="applyCancelBtn">Cancel</button>
      </div>
    </form>
  </div>
</div>

</div>
</div>
<?php include __DIR__ . '/frontend/includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var id = new URLSearchParams(location.search).get('id');
  if (!id) { location.href = 'jobs.php'; return; }

  var applyToggleBtn = document.getElementById('applyToggleBtn');
  var applyCard = document.getElementById('applyCard');
  var applyForm = document.getElementById('pubApplyForm');
  var applySuccess = document.getElementById('applySuccessBox');
  var submitBtn = document.getElementById('applySubmitBtn');

  applyToggleBtn.addEventListener('click', function () {
    applyCard.hidden = false;
    var savedEpic = JanPublic.getEpic();
    if (savedEpic && !document.getElementById('aEpic').value) {
      document.getElementById('aEpic').value = savedEpic;
    }
    applyCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  });

  document.getElementById('applyCancelBtn').addEventListener('click', function () {
    applyCard.hidden = true;
  });

  JanPublic.init(function (slug) {
    if (!slug) return;
    JanApi.get('public/' + encodeURIComponent(slug) + '/content/jobs').then(function (res) {
      var items = (res.ok && res.data && Array.isArray(res.data.items)) ? res.data.items : [];
      var job = items.find(function (x) { return String(x.id) === String(id); });
      if (!job) {
        document.getElementById('jdGrid').innerHTML = '<div class="minor">Job opportunity not found.</div>';
        return;
      }

      document.getElementById('jdMeta').textContent = (job.employment_type_label || 'Opportunity') + (job.ward_name ? ' · ' + job.ward_name : '');
      document.getElementById('jdTitle').textContent = job.title;
      document.getElementById('jdSub').textContent = job.employer || '';

      var stLabel = (job.status === 'published') ? 'Open' : 'Closed';
      var stClass = (job.status === 'published') ? 'badge active' : 'badge';

      document.getElementById('jdGrid').innerHTML =
        '<div class="detail-item"><span class="detail-label">Status</span><div class="detail-val"><span class="' + stClass + '">' + stLabel + '</span></div></div>' +
        '<div class="detail-item"><span class="detail-label">Employer</span><div class="detail-val">' + JanUI.esc(job.employer || '-') + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Employment Type</span><div class="detail-val">' + JanUI.esc(job.employment_type_label || '-') + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Ward</span><div class="detail-val">' + JanUI.esc(job.ward_name || '-') + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Application Deadline</span><div class="detail-val">' + JanUI.esc(JanUI.formatDate(job.deadline_on)) + '</div></div>' +
        '<div class="detail-item"><span class="detail-label">Openings · Pay</span><div class="detail-val">' + JanUI.esc(String(job.openings || 1)) + (job.pay_information ? ' · ' + JanUI.esc(job.pay_information) : '') + '</div></div>';

      document.getElementById('jdDesc').textContent = job.description || '-';
      document.getElementById('jdReq').textContent = job.requirements || '-';

      if (job.status === 'published') {
        applyToggleBtn.hidden = false;
      }
    });
  });

  applyForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var slug = JanPublic.getSlug();
    if (!slug) return;

    var payload = {
      epic_number: document.getElementById('aEpic').value.trim().toUpperCase(),
      relevant_skills: document.getElementById('aSkills').value.trim(),
      experience: document.getElementById('aExp').value.trim(),
      note: document.getElementById('aNote').value.trim() || null,
      consent_recorded: document.getElementById('aConsent').checked
    };

    if (!payload.epic_number || !payload.relevant_skills || !payload.experience) {
      JanValidate.showAlert(applyForm, 'Please enter your EPIC number, relevant skills, and experience.', 'error');
      return;
    }
    if (!payload.consent_recorded) {
      JanValidate.showAlert(applyForm, 'Please confirm consent to submit your application.', 'error');
      return;
    }

    submitBtn.disabled = true;
    var fileInput = document.getElementById('aResume');
    var file = fileInput && fileInput.files && fileInput.files[0];
    var uploadPromise = Promise.resolve(null);
    if (file) {
      var fd = new FormData();
      fd.append('file', file);
      uploadPromise = JanApi.post('public/' + encodeURIComponent(slug) + '/files', fd);
    }

    uploadPromise.then(function (uRes) {
      if (uRes && (!uRes.ok || !uRes.data || !uRes.data.id)) {
        submitBtn.disabled = false;
        JanValidate.showAlert(applyForm, (uRes && uRes.message) || 'Resume upload failed.', 'error');
        return;
      }
      if (uRes && uRes.data && uRes.data.id) {
        payload.resume_file_id = uRes.data.id;
      }
      JanApi.post('public/' + encodeURIComponent(slug) + '/jobs/' + encodeURIComponent(id) + '/apply', payload).then(function (res) {
        submitBtn.disabled = false;
        if (!res.ok) {
          JanValidate.showErrors(applyForm, res.errors, res.message || 'Unable to submit application.');
          return;
        }
        applyForm.hidden = true;
        applyToggleBtn.hidden = true;
        applySuccess.textContent = (res.data && res.data.message) ? res.data.message : 'Your application has been submitted successfully.';
        applySuccess.hidden = false;
      });
    });
  });
});
</script>

