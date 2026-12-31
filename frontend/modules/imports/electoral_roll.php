<?php
$base   = '../../../';
$title  = 'Electoral Roll Import';
$active = 'imports';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="page-banner">
  <div>
    <div class="overline">Administration · Data Import</div>
    <h1>Electoral Roll PDF Import</h1>
    <p>Upload an Electoral Roll PDF to auto-create the Ward &amp; Polling Station master and import citizens into the selected constituency.</p>
  </div>
  <div class="row">
    <a class="btn" href="../citizens/list.php">View Citizens</a>
    <a class="btn" href="../workspaces/list.php">Constituencies</a>
  </div>
</div>

<div class="card" style="margin-bottom:18px">
  <h3 class="section-title">1. Select Constituency &amp; Upload PDF</h3>
  <div class="grid-2">
    <label>
      <span>Constituency <span class="req">*</span></span>
      <select id="impWorkspace">
        <option value="">Select constituency...</option>
      </select>
    </label>
    <label>
      <span>Electoral Roll PDF <span class="req">*</span></span>
      <input type="file" id="impPdf" accept="application/pdf,.pdf">
    </label>
  </div>
  <div id="parseStatus" class="form-alert info" style="margin-top:12px" hidden></div>
</div>

<div class="card" id="metaCard" style="margin-bottom:18px" hidden>
  <h3 class="section-title">2. Extracted Polling Station &amp; Location Details</h3>
  <p class="minor" style="margin-bottom:12px">Part No. is mapped to Ward automatically. Review or adjust the extracted location fields before importing.</p>
  <div class="grid-2">
    <label>
      <span>Part No. (Ward) <span class="req">*</span></span>
      <input type="text" id="metaPartNo" placeholder="e.g. 37">
    </label>
    <label>
      <span>Polling Station Name <span class="req">*</span></span>
      <input type="text" id="metaBoothName" placeholder="e.g. 37 - St. Clara High School, Assonora (West Wing)">
    </label>
    <label>
      <span>Polling Station Address</span>
      <input type="text" id="metaAddress" placeholder="Building / street address">
    </label>
    <label>
      <span>Village / City</span>
      <input type="text" id="metaVillage" placeholder="e.g. Assonora">
    </label>
    <label>
      <span>Taluka / Block</span>
      <input type="text" id="metaTaluka" placeholder="e.g. Bardez">
    </label>
    <label>
      <span>District</span>
      <input type="text" id="metaDistrict" placeholder="e.g. North Goa">
    </label>
    <label>
      <span>State</span>
      <input type="text" id="metaState" value="Goa">
    </label>
    <label>
      <span>PIN Code</span>
      <input type="text" id="metaPin" maxlength="6" placeholder="e.g. 403503">
    </label>
  </div>
</div>

<div class="card" id="previewCard" hidden>
  <div class="row" style="justify-content:space-between;align-items:center;margin-bottom:12px">
    <div>
      <h3 class="section-title" style="margin:0">3. Extracted Citizens Preview (<span id="previewCount">0</span>)</h3>
      <div class="minor" id="previewMetaSummary"></div>
    </div>
    <div class="row" style="gap:8px">
      <button type="button" class="btn primary" id="importBtn">Import Citizens &amp; Polling Station</button>
    </div>
  </div>

  <div class="tablewrap">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Name</th>
          <th>EPIC No.</th>
          <th>Relation</th>
          <th>Gender / Age</th>
          <th>House No.</th>
          <th>Section</th>
        </tr>
      </thead>
      <tbody id="previewTbody"></tbody>
    </table>
  </div>
  <div id="previewPagination" class="pagination-bar" hidden></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script type="module">
import { getDocument, GlobalWorkerOptions } from '../../assets/ocr/pdf.min.mjs';

GlobalWorkerOptions.workerSrc = '../../assets/ocr/pdf.worker.min.mjs';

var wsSelect = document.getElementById('impWorkspace');
var pdfInput = document.getElementById('impPdf');
var statusBox = document.getElementById('parseStatus');
var metaCard = document.getElementById('metaCard');
var previewCard = document.getElementById('previewCard');
var previewTbody = document.getElementById('previewTbody');
var previewPager = document.getElementById('previewPagination');
var previewCount = document.getElementById('previewCount');
var previewSummary = document.getElementById('previewMetaSummary');
var importBtn = document.getElementById('importBtn');

var extractedRows = [];
var currentPage = 1;
var pageSize = 15;

function setStatus(msg, isError) {
  statusBox.hidden = false;
  statusBox.className = 'form-alert ' + (isError ? 'error' : 'info');
  statusBox.textContent = msg;
}

function loadWorkspaces() {
  var params = new URLSearchParams(location.search);
  var preWs = params.get('workspace_id') || '';

  JanApi.get('platform/workspaces').then(function (res) {
    var list = (res.ok && res.data && Array.isArray(res.data.items)) ? res.data.items : [];
    if (!list.length && window.JanAuth && JanAuth.getWorkspace) {
      var cur = JanAuth.getWorkspace();
      if (cur && cur.id) list = [cur];
    }
    wsSelect.innerHTML = '<option value="">Select constituency...</option>' + list.map(function (w) {
      return '<option value="' + JanUI.esc(w.id) + '">' + JanUI.esc(w.name) + (w.assembly_name ? ' (' + JanUI.esc(w.assembly_name) + ')' : '') + '</option>';
    }).join('');
    if (window.jQuery && jQuery.fn.select2) {
      jQuery('#impWorkspace').select2({ width: '100%', minimumResultsForSearch: 0 });
    }
    if (preWs) {
      if (window.jQuery) jQuery('#impWorkspace').val(preWs).trigger('change');
      else wsSelect.value = preWs;
    } else if (list.length === 1) {
      if (window.jQuery) jQuery('#impWorkspace').val(String(list[0].id)).trigger('change');
      else wsSelect.value = String(list[0].id);
    }
  });
}

function cleanStr(v) {
  return String(v || '').replace(/^[\s:;|.\-]+|[\s|]+$/g, '').replace(/\s+/g, ' ').trim();
}

function extractCoverMeta(text) {
  var s = String(text || '').replace(/\r/g, '').replace(/\u00a0/g, ' ');
  var partMatch = s.match(/\bPart\s*(?:No\.?|Number)?\s*[:.\-]?\s*(\d{1,4})\b/i);

  // Handle "No. and Name of Polling Station : General\n37 - St. Clara High School, Assonora (West Wing)"
  var boothName = '';
  var stBlock = s.match(/No\.?\s*(?:and|&)\s*Name\s+of\s+Polling\s+Station[\s:.\-]*(?:(?:General|Male|Female)\b[\s:.\-]*)?([^\n]+)/i);
  if (stBlock) {
    boothName = cleanStr(stBlock[1]);
  }
  if (!boothName || /^(general|male|female|details?)$/i.test(boothName)) {
    var numberedSt = s.match(/No\.?\s*(?:and|&)\s*Name\s+of\s+Polling\s+Station[\s\S]{0,120}?\b(\d{1,4}\s*[-–]\s*[^\n]+)/i);
    if (numberedSt) boothName = cleanStr(numberedSt[1]);
  }

  var addrMatch = s.match(/Address\s+of\s+Polling\s+Station\s*[:.\-]?\s*\n?\s*([^\n]+)/i);
  var villageMatch = s.match(/(?:Main\s+Town\s+or\s+Village|Town\s*\/\s*Village|Village\s*\/\s*Town)\s*[:.\-]?\s*([^\n]+)/i);
  var talukaMatch = s.match(/(?:Taluka|Tehsil|Block|Mandal)\s*[:.\-]?\s*([^\n]+)/i);
  var distMatch = s.match(/\bDistrict\s*[:.\-]?\s*([^\n]+)/i);
  var stateMatch = s.match(/\bState\s*[:.\-]?\s*([^\n]+)/i);
  var pinMatch = s.match(/\bPin\s*Code\s*[:.\-]?\s*(\d{6})\b/i) || s.match(/\b(403\d{3})\b/);

  return {
    part_no: partMatch ? partMatch[1].trim() : '',
    booth_name: boothName,
    station_address: addrMatch ? cleanStr(addrMatch[1]) : '',
    village_city: villageMatch ? cleanStr(villageMatch[1]) : '',
    taluka: talukaMatch ? cleanStr(talukaMatch[1]) : '',
    district: distMatch ? cleanStr(distMatch[1]) : '',
    state: stateMatch ? cleanStr(stateMatch[1]) : 'Goa',
    pin: pinMatch ? pinMatch[1].trim() : ''
  };
}

function parseElectorBlock(block, sectionName) {
  var s = String(block || '').replace(/\r/g, '').replace(/\u00a0/g, ' ');
  var nameM = s.match(/(?:Elector(?:'s)?\s+)?Name\s*[:;]\s*([^\n]+)/i);
  var relM = s.match(/(Father|Mother|Husband|Wife|Other)(?:['’]?s)?\s+Name\s*[:;]\s*([^\n]+)/i);
  var houseM = s.match(/House\s*(?:No\.?|Number)\s*[:;]\s*([^\n]+)/i);
  var ageM = s.match(/\bAge\s*[:;]\s*(\d{1,3})/i);
  var genderM = s.match(/\bGender\s*[:;]\s*(Female|Male|Third\s*Gender|Other|F|M)\b/i);
  var epicM = s.match(/\b([A-Z]{2,3}[0-9]{6,8})\b/) || s.match(/\b([A-Z](?:[ .-]?[A-Z]){2}[ .-]?(?:\d[ .-]?){6,8})\b/);

  var name = nameM ? cleanStr(nameM[1].split(/\b(?:Father|Mother|Husband|Wife|Other|House|Age|Gender|Photo)\b/i)[0]) : '';
  var epic = epicM ? epicM[1].replace(/[^A-Z0-9]/g, '') : '';
  if (!name || (!epic && !houseM && !ageM)) return null;

  var relType = relM ? relM[1].toLowerCase() : '';
  if (relType === 'wife') relType = 'husband';
  var relName = relM ? cleanStr(relM[2].split(/\b(?:House|Age|Gender|Photo)\b/i)[0]) : '';

  var gRaw = genderM ? genderM[1].toLowerCase() : '';
  var gender = 'other';
  if (gRaw === 'male' || gRaw === 'm') gender = 'male';
  else if (gRaw === 'female' || gRaw === 'f') gender = 'female';

  return {
    name: name,
    epic: epic,
    relation_type: relType || null,
    relative_name: relName,
    house_number: houseM ? cleanStr(houseM[1].split(/\b(?:Age|Gender|Photo)\b/i)[0]) : '',
    age: ageM ? parseInt(ageM[1], 10) : null,
    gender: gender,
    section_name: sectionName || ''
  };
}

function extractPageCards(content, viewportWidth) {
  // Group items by 3 columns so multi-column voter boxes never interleave
  var items = content.items || [];
  var fullText = items.map(function (x) { return x.str + (x.hasEOL ? '\n' : ' '); }).join('');
  var secM = fullText.match(/Section\s*(?:No\.?\s*(?:and|&)\s*Name|Name)?\s*[:.\-]?\s*([^\n]+)/i);
  var sectionName = secM ? cleanStr(secM[1]) : '';

  var cols = [[], [], []];
  var colW = viewportWidth / 3;
  for (var i = 0; i < items.length; i++) {
    var it = items[i];
    if (!it.str || !it.str.trim()) continue;
    var x = it.transform ? it.transform[4] : 0;
    var y = it.transform ? it.transform[5] : 0;
    var c = Math.max(0, Math.min(2, Math.floor(x / colW)));
    cols[c].push({ str: it.str, x: x, y: y, eol: it.hasEOL });
  }

  var cards = [];
  for (var cIdx = 0; cIdx < 3; cIdx++) {
    var colItems = cols[cIdx];
    if (!colItems.length) continue;
    colItems.sort(function (a, b) {
      if (Math.abs(a.y - b.y) > 4) return b.y - a.y;
      return a.x - b.x;
    });
    var colText = '';
    var lastY = null;
    for (var j = 0; j < colItems.length; j++) {
      var cur = colItems[j];
      if (lastY !== null && Math.abs(cur.y - lastY) > 4) colText += '\n';
      else if (colText && !colText.endsWith('\n')) colText += ' ';
      colText += cur.str;
      lastY = cur.y;
    }
    var blocks = colText.split(/(?=(?:^|\n)\s*(?:Elector(?:'s)?\s+)?Name\s*[:;])/i);
    for (var b = 0; b < blocks.length; b++) {
      var parsed = parseElectorBlock(blocks[b], sectionName);
      if (parsed) cards.push(parsed);
    }
  }
  return cards;
}

function renderPreview() {
  previewCount.textContent = String(extractedRows.length);
  var totalPages = Math.max(1, Math.ceil(extractedRows.length / pageSize));
  if (currentPage > totalPages) currentPage = totalPages;
  var start = (currentPage - 1) * pageSize;
  var slice = extractedRows.slice(start, start + pageSize);

  if (!slice.length) {
    previewTbody.innerHTML = '<tr><td colspan="7" class="minor">No voter records extracted yet.</td></tr>';
    previewPager.hidden = true;
    return;
  }

  previewTbody.innerHTML = slice.map(function (r, idx) {
    var rel = r.relative_name ? ((r.relation_type ? r.relation_type + ': ' : '') + r.relative_name) : '-';
    var ga = [r.gender, r.age ? String(r.age) + ' yrs' : ''].filter(Boolean).join(' · ') || '-';
    return '<tr>' +
      '<td>' + (start + idx + 1) + '</td>' +
      '<td><strong>' + JanUI.esc(r.name) + '</strong></td>' +
      '<td>' + JanUI.esc(r.epic || '-') + '</td>' +
      '<td>' + JanUI.esc(rel) + '</td>' +
      '<td>' + JanUI.esc(ga) + '</td>' +
      '<td>' + JanUI.esc(r.house_number || '-') + '</td>' +
      '<td>' + JanUI.esc(r.section_name || '-') + '</td>' +
    '</tr>';
  }).join('');

  JanUI.renderPagination(previewPager, currentPage, totalPages, extractedRows.length, function (p) {
    currentPage = p;
    renderPreview();
  });
}

pdfInput.addEventListener('change', async function () {
  var file = pdfInput.files && pdfInput.files[0];
  if (!file) return;

  extractedRows = [];
  metaCard.hidden = true;
  previewCard.hidden = true;
  setStatus('Reading PDF "' + file.name + '"...', false);

  try {
    var buf = await file.arrayBuffer();
    var task = getDocument({ data: new Uint8Array(buf), useWasm: false, isEvalSupported: false, verbosity: 0, disableFontFace: true });
    var pdf = await task.promise;
    var coverMeta = { part_no: '', booth_name: '', station_address: '', village_city: '', taluka: '', district: '', state: 'Goa', pin: '' };
    var allCards = [];
    var seenEpic = new Set();

    for (var p = 1; p <= pdf.numPages; p++) {
      setStatus('Parsing page ' + p + ' of ' + pdf.numPages + '...', false);
      var page = await pdf.getPage(p);
      var vp = page.getViewport({ scale: 1 });
      var content = await page.getTextContent();
      var rawText = (content.items || []).map(function (x) { return x.str + (x.hasEOL ? '\n' : ' '); }).join('');

      if (p <= 2) {
        var m = extractCoverMeta(rawText);
        Object.keys(m).forEach(function (k) { if (m[k] && !coverMeta[k]) coverMeta[k] = m[k]; });
      }
      var pageCards = extractPageCards(content, vp.width);
      for (var i = 0; i < pageCards.length; i++) {
        var card = pageCards[i];
        if (card.epic) {
          if (seenEpic.has(card.epic)) continue;
          seenEpic.add(card.epic);
        }
        allCards.push(card);
      }
      page.cleanup();
    }
    await task.destroy();

    extractedRows = allCards;
    document.getElementById('metaPartNo').value = coverMeta.part_no;
    document.getElementById('metaBoothName').value = coverMeta.booth_name || (coverMeta.part_no ? 'Part ' + coverMeta.part_no : '');
    document.getElementById('metaAddress').value = coverMeta.station_address;
    document.getElementById('metaVillage').value = coverMeta.village_city;
    document.getElementById('metaTaluka').value = coverMeta.taluka;
    document.getElementById('metaDistrict').value = coverMeta.district;
    document.getElementById('metaState').value = coverMeta.state || 'Goa';
    document.getElementById('metaPin').value = coverMeta.pin;

    metaCard.hidden = false;
    previewCard.hidden = false;
    previewSummary.textContent = 'Parsed ' + pdf.numPages + ' pages from ' + file.name;
    setStatus('Extracted ' + extractedRows.length + ' citizens across ' + pdf.numPages + ' pages.', false);
    currentPage = 1;
    renderPreview();
  } catch (err) {
    setStatus('Failed to parse PDF: ' + (err && err.message ? err.message : String(err)), true);
  }
});

importBtn.addEventListener('click', function () {
  var wsId = wsSelect.value;
  var partNo = document.getElementById('metaPartNo').value.trim();
  var boothName = document.getElementById('metaBoothName').value.trim();

  if (!wsId) {
    JanUI.swalError('Select Constituency', 'Please select a constituency workspace first.');
    return;
  }
  if (!partNo || !boothName) {
    JanUI.swalError('Missing Station Details', 'Part No. and Polling Station Name are required.');
    return;
  }
  if (!extractedRows.length) {
    JanUI.swalError('No Citizens', 'Upload and parse an electoral roll PDF first.');
    return;
  }

  JanUI.swalConfirm(
    'Import ' + extractedRows.length + ' Citizens?',
    'Creates/matches Ward W-' + partNo + ' & Polling Station P-' + partNo + ' and upserts all extracted citizens.',
    'Yes, Import'
  ).then(function (result) {
    if (!result.isConfirmed) return;
    importBtn.disabled = true;

    var payload = {
      workspace_id: parseInt(wsId, 10),
      part_no: partNo,
      booth_name: boothName,
      station_address: document.getElementById('metaAddress').value.trim(),
      village_city: document.getElementById('metaVillage').value.trim(),
      taluka: document.getElementById('metaTaluka').value.trim(),
      district: document.getElementById('metaDistrict').value.trim(),
      state: document.getElementById('metaState').value.trim(),
      pin: document.getElementById('metaPin').value.trim(),
      eligible_total: extractedRows.length,
      rows: extractedRows
    };

    JanApi.post('imports/electoral-roll', payload).then(function (res) {
      importBtn.disabled = false;
      if (!res.ok) {
        JanUI.swalError('Import Failed', res.message || 'Unable to import electoral roll.');
        return;
      }
      var d = res.data || {};
      JanUI.swalSuccess(
        'Import Complete',
        'Inserted: ' + (d.inserted || 0) + ', Updated: ' + (d.updated || 0) + ', Households Created: ' + (d.households_created || 0)
      );
    });
  });
});

document.addEventListener('DOMContentLoaded', loadWorkspaces);
</script>
