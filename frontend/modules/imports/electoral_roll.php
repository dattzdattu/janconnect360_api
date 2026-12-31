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

function cleanStr(value) {
  return String(value || '').replace(/^[\s:;|.\-]+|[\s|]+$/g, '').replace(/\s+/g, ' ').trim();
}

function extractCoverMeta(text) {
  var value = String(text || '').replace(/\r/g, '').replace(/\u00a0/g, ' ');
  var partMatch = value.match(/\bPart\s*(?:No\.?|Number)?\s*[:.\-]?\s*(\d{1,4})\b/i);
  var boothName = '';
  var stationMatch = value.match(/No\.?\s*(?:and|&)\s*Name\s+of\s+Polling\s+Station[\s:.\-]*(?:(?:General|Male|Female)\b[\s:.\-]*)?([^\n]+)/i);
  if (stationMatch) boothName = cleanStr(stationMatch[1]);
  if (!boothName || /^(general|male|female|details?)$/i.test(boothName)) {
    var numberedStation = value.match(/No\.?\s*(?:and|&)\s*Name\s+of\s+Polling\s+Station[\s\S]{0,160}?\b(\d{1,4}\s*[-\u2013\u2014]\s*[^\n]+)/i);
    if (numberedStation) boothName = cleanStr(numberedStation[1]);
  }

  var addressMatch = value.match(/Address\s+of\s+Polling\s+Station\s*[:.\-]?\s*\n?\s*([^\n]+)/i);
  var villageMatch = value.match(/(?:Main\s+Town\s+or\s+Village|Town\s*\/\s*Village|Village\s*\/\s*Town)\s*[:.\-]?\s*([^\n]+)/i);
  var talukaMatch = value.match(/(?:Taluka|Tehsil|Block|Mandal)\s*[:.\-]?\s*([^\n]+)/i);
  var districtMatch = value.match(/\bDistrict\s*[:.\-]?\s*([^\n]+)/i);
  var stateMatch = value.match(/\bState\s*[:.\-]?\s*([^\n]+)/i);
  var pinMatch = value.match(/\bPin\s*Code\s*[:.\-]?\s*(\d{6})\b/i) || value.match(/\b(403\d{3})\b/);

  return {
    part_no: partMatch ? partMatch[1].trim() : '',
    booth_name: boothName,
    station_address: addressMatch ? cleanStr(addressMatch[1]) : '',
    village_city: villageMatch ? cleanStr(villageMatch[1]) : '',
    taluka: talukaMatch ? cleanStr(talukaMatch[1]) : '',
    district: districtMatch ? cleanStr(districtMatch[1]) : '',
    state: stateMatch ? cleanStr(stateMatch[1]) : 'Goa',
    pin: pinMatch ? pinMatch[1].trim() : ''
  };
}

function parseElectorBlock(block, sectionName) {
  var value = String(block || '').replace(/\r/g, '').replace(/\u00a0/g, ' ');
  var nameMatch = value.match(/(?:Elector(?:'s)?\s+)?Name\s*[:;]\s*([^\n]+)/i);
  var relationMatch = value.match(/(Father|Mother|Husband|Wife|Other)(?:['\u2019]?s)?\s+Name\s*[:;]\s*([^\n]+)/i);
  var houseMatch = value.match(/House\s*(?:No\.?|Number)\s*[:;]\s*([^\n]+)/i);
  var ageMatch = value.match(/\bAge\s*[:;]\s*(\d{1,3})/i);
  var genderMatch = value.match(/\bGender\s*[:;]\s*(Female|Male|Third\s*Gender|Other|F|M)\b/i);
  var epicMatch = value.match(/\b([A-Z]{2,3}[0-9]{6,8})\b/) || value.match(/\b([A-Z](?:[ .-]?[A-Z]){2}[ .-]?(?:\d[ .-]?){6,8})\b/);

  var name = nameMatch ? cleanStr(nameMatch[1].split(/\b(?:Father|Mother|Husband|Wife|Other|House|Age|Gender|Photo)\b/i)[0]) : '';
  var epic = epicMatch ? epicMatch[1].replace(/[^A-Z0-9]/g, '') : '';
  if (!name || (!epic && !houseMatch && !ageMatch)) return null;

  var relationType = relationMatch ? relationMatch[1].toLowerCase() : '';
  if (relationType === 'wife') relationType = 'husband';
  var relativeName = relationMatch ? cleanStr(relationMatch[2].split(/\b(?:House|Age|Gender|Photo)\b/i)[0]) : '';
  var genderValue = genderMatch ? genderMatch[1].toLowerCase() : '';
  var gender = (genderValue === 'male' || genderValue === 'm') ? 'male' : ((genderValue === 'female' || genderValue === 'f') ? 'female' : 'other');

  return {
    name: name,
    epic: epic,
    relation_type: relationType || null,
    relative_name: relativeName,
    house_number: houseMatch ? cleanStr(houseMatch[1].split(/\b(?:Age|Gender|Photo)\b/i)[0]) : '',
    age: ageMatch ? parseInt(ageMatch[1], 10) : null,
    gender: gender,
    section_name: sectionName || ''
  };
}

function extractPageCards(content, viewportWidth, viewportHeight) {
  var items = content.items || [];
  var pageHeight = viewportHeight || viewportWidth * 1100 / 778;
  var xScale = viewportWidth / 778;
  var yScale = pageHeight / 1100;
  var headerItems = [];
  var cardItems = new Map();

  items.forEach(function (item) {
    if (!item.str || !item.str.trim()) return;
    var x = item.transform ? item.transform[4] : 0;
    var y = item.transform ? item.transform[5] : 0;
    var yFromTop = pageHeight - y;
    var scaledX = x / xScale;
    var scaledY = yFromTop / yScale;

    if (scaledY <= 34) headerItems.push({ str: item.str, x: x, y: y });

    var column = Math.floor((scaledX - 18) / 249);
    var row = Math.floor((scaledY - 34) / 104);
    if (column < 0 || column > 2 || row < 0 || row > 9) return;

    var slot = row * 3 + column;
    if (!cardItems.has(slot)) cardItems.set(slot, []);
    cardItems.get(slot).push({ str: item.str, x: x, y: y });
  });

  headerItems.sort(function (left, right) {
    if (Math.abs(left.y - right.y) > 4 * yScale) return right.y - left.y;
    return left.x - right.x;
  });
  var headerText = '';
  var headerY = null;
  headerItems.forEach(function (item) {
    if (headerY !== null && Math.abs(item.y - headerY) > 4 * yScale) headerText += '\n';
    else if (headerText && !headerText.endsWith('\n')) headerText += ' ';
    headerText += item.str;
    headerY = item.y;
  });

  var sectionMatch = headerText.match(/Section\s*(?:No\.?\s*(?:and|&)\s*Name|Name)?\s*[:.\-]?\s*([^\n]+)/i);
  var sectionName = sectionMatch ? cleanStr(sectionMatch[1]) : '';
  var cards = [];
  cardItems.forEach(function (slotItems, slot) {
    slotItems.sort(function (left, right) {
      if (Math.abs(left.y - right.y) > 4 * yScale) return right.y - left.y;
      return left.x - right.x;
    });
    var cardText = '';
    var lastY = null;
    slotItems.forEach(function (item) {
      if (lastY !== null && Math.abs(item.y - lastY) > 4 * yScale) cardText += '\n';
      else if (cardText && !cardText.endsWith('\n')) cardText += ' ';
      cardText += item.str;
      lastY = item.y;
    });

    var card = parseElectorBlock(cardText, sectionName);
    if (card) cards.push({ slot: slot, row: card });
  });

  cards.sort(function (left, right) {
    return left.slot - right.slot;
  });
  return cards.map(function (item) { return item.row; });
}

var tesseractLoadPromise = null;

function loadTesseract() {
  if (window.Tesseract && typeof window.Tesseract.createWorker === 'function') {
    return Promise.resolve(window.Tesseract);
  }
  if (tesseractLoadPromise) return tesseractLoadPromise;

  tesseractLoadPromise = new Promise(function (resolve, reject) {
    var script = document.createElement('script');
    script.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js';
    script.async = true;
    script.onload = function () {
      if (window.Tesseract && typeof window.Tesseract.createWorker === 'function') {
        resolve(window.Tesseract);
      } else {
        reject(new Error('OCR library loaded without worker support.'));
      }
    };
    script.onerror = function () {
      reject(new Error('Could not load browser OCR. Check the internet connection and retry.'));
    };
    document.head.appendChild(script);
  });

  return tesseractLoadPromise;
}

function extractOcrItems(data, pageHeight) {
  var words = Array.isArray(data.words) ? data.words.slice() : [];
  if (!words.length && Array.isArray(data.blocks)) {
    data.blocks.forEach(function (block) {
      (block.paragraphs || []).forEach(function (paragraph) {
        (paragraph.lines || []).forEach(function (line) {
          (line.words || []).forEach(function (word) { words.push(word); });
        });
      });
    });
  }

  return words.filter(function (word) {
    return word && word.text && word.bbox;
  }).map(function (word) {
    return {
      str: word.text,
      transform: [1, 0, 0, 1, word.bbox.x0, pageHeight - word.bbox.y1],
      hasEOL: false
    };
  });
}

async function recognizePage(worker, page, pageNumber, pageCount) {
  var viewport = page.getViewport({ scale: 2 });
  var canvas = document.createElement('canvas');
  canvas.width = Math.ceil(viewport.width);
  canvas.height = Math.ceil(viewport.height);
  var context = canvas.getContext('2d', { willReadFrequently: true });
  if (!context) throw new Error('Could not render PDF page for in-memory text recognition.');

  try {
    await page.render({ canvasContext: context, viewport: viewport }).promise;
    setStatus('Reading citizen text with OCR on page ' + pageNumber + ' of ' + pageCount + '...', false);
    var result = await worker.recognize(canvas, { preserve_interword_spaces: '1' }, { blocks: true });
    var content = { items: extractOcrItems(result.data, canvas.height) };
    var cards = extractPageCards(content, viewport.width, viewport.height);
    return {
      cards: cards,
      text: result.data.text || ''
    };
  } finally {
    canvas.width = 0;
    canvas.height = 0;
  }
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

  JanUI.renderPagination(previewPager, currentPage, pageSize, extractedRows.length, function (p) {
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
  importBtn.disabled = true;
  setStatus('Reading embedded PDF text from "' + file.name + '"...', false);

  var task = null;
  try {
    var buffer = await file.arrayBuffer();
    task = getDocument({
      data: new Uint8Array(buffer),
      useWasm: false,
      isEvalSupported: false,
      verbosity: 0,
      disableFontFace: true
    });
    var pdf = await task.promise;
    var coverMeta = { part_no: '', booth_name: '', station_address: '', village_city: '', taluka: '', district: '', state: 'Goa', pin: '' };
    var allCards = [];
    var seenEpic = new Set();
    var pagesNeedingOcr = [];

    for (var pageNumber = 1; pageNumber <= pdf.numPages; pageNumber++) {
      setStatus('Reading text on page ' + pageNumber + ' of ' + pdf.numPages + '...', false);
      var page = await pdf.getPage(pageNumber);
      var viewport = page.getViewport({ scale: 1 });
      var content = await page.getTextContent();
      var rawText = (content.items || []).map(function (item) {
        return item.str + (item.hasEOL ? '\n' : ' ');
      }).join('');

      if (pageNumber <= 2) {
        var pageMeta = extractCoverMeta(rawText);
        Object.keys(pageMeta).forEach(function (key) {
          if (pageMeta[key] && !coverMeta[key]) coverMeta[key] = pageMeta[key];
        });
      }

      var pageCards = extractPageCards(content, viewport.width, viewport.height);
      if (!pageCards.length) pagesNeedingOcr.push(pageNumber);
      pageCards.forEach(function (card) {
        if (card.epic) {
          if (seenEpic.has(card.epic)) return;
          seenEpic.add(card.epic);
        }
        allCards.push(card);
      });
      page.cleanup();
    }

    if (pagesNeedingOcr.length) {
      setStatus('Preparing browser OCR for ' + pagesNeedingOcr.length + ' page(s)...', false);
      var tesseract = await loadTesseract();
      var ocrWorker = await tesseract.createWorker('eng', 1, {
        logger: function (message) {
          if (message.status === 'loading language traineddata' || message.status === 'initializing tesseract') {
            setStatus('Preparing OCR: ' + message.status + '...', false);
          }
        }
      });

      try {
        for (var ocrIndex = 0; ocrIndex < pagesNeedingOcr.length; ocrIndex++) {
          var ocrPageNumber = pagesNeedingOcr[ocrIndex];
          var ocrPage = await pdf.getPage(ocrPageNumber);
          try {
            var ocrResult = await recognizePage(ocrWorker, ocrPage, ocrPageNumber, pdf.numPages);
            if (ocrPageNumber <= 2) {
              var ocrMeta = extractCoverMeta(ocrResult.text);
              Object.keys(ocrMeta).forEach(function (key) {
                if (ocrMeta[key] && !coverMeta[key]) coverMeta[key] = ocrMeta[key];
              });
            }
            ocrResult.cards.forEach(function (card) {
              if (card.epic) {
                if (seenEpic.has(card.epic)) return;
                seenEpic.add(card.epic);
              }
              allCards.push(card);
            });
          } finally {
            ocrPage.cleanup();
          }
        }
      } finally {
        await ocrWorker.terminate();
      }
    }

    extractedRows = allCards;
    await task.destroy();
    task = null;

    if (!extractedRows.length) {
      setStatus('No citizen records were recognized. Check that the PDF uses the supported English electoral-roll card layout and try again.', true);
      return;
    }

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
    setStatus('Extracted ' + extractedRows.length + ' citizens across ' + pdf.numPages + ' pages. Page images were not saved.', false);
    currentPage = 1;
    renderPreview();
  } catch (err) {
    if (task) {
      try {
        await task.destroy();
      } catch (destroyError) {
        // Ignore cleanup errors while reporting the original PDF parsing error.
      }
    }
    setStatus('Failed to read PDF text: ' + (err && err.message ? err.message : String(err)), true);
  } finally {
    importBtn.disabled = false;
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
</script>\r\n
