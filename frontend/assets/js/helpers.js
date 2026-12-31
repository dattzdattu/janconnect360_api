/* helpers.js - Shared UI formatting, escaping, pills, pagination & Swal alerts */
window.JanUI = (function () {
  'use strict';

  var toastTimer = null;

  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
    });
  }

  function formatDate(value) {
    if (!value) return '-';
    var str = String(value).trim();
    var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    if (/^\d{4}-\d{2}-\d{2}$/.test(str)) {
      var p = str.split('-');
      return p[2] + '-' + (months[parseInt(p[1], 10) - 1] || p[1]) + '-' + p[0];
    }
    var d = new Date(str);
    if (isNaN(d.getTime())) return esc(str);
    var dd = String(d.getDate()).padStart(2, '0');
    var mmm = months[d.getMonth()];
    return dd + '-' + mmm + '-' + d.getFullYear();
  }

  function pill(status) {
    if (!status) return '';
    var s = String(status);
    var cls = 'pill';
    if (/active|closed|resolved|verified|approved|completed/i.test(s) && !/inactive/i.test(s)) cls += ' good';
    else if (/pending|assigned|in_progress|review|draft/i.test(s)) cls += ' warn';
    else if (/inactive|delayed|overdue|rejected|suspended|archived|cancelled/i.test(s)) cls += ' bad';
    return '<span class="' + cls + '">' + esc(s.replace(/_/g, ' ')) + '</span>';
  }

  function toast(message) {
    var el = document.getElementById('toast');
    if (!el) return;
    el.textContent = message;
    el.hidden = false;
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.hidden = true; }, 3200);
  }

  function swalSuccess(title, text) {
    if (window.Swal) {
      return Swal.fire({
        icon: 'success',
        title: title || 'Success',
        text: text || '',
        confirmButtonColor: '#59309a'
      });
    }
    toast(text || title);
    return Promise.resolve({ isConfirmed: true });
  }

  function swalError(title, text) {
    if (window.Swal) {
      return Swal.fire({
        icon: 'error',
        title: title || 'Error',
        text: text || 'Something went wrong.',
        confirmButtonColor: '#59309a'
      });
    }
    toast(text || title);
    return Promise.resolve({ isConfirmed: true });
  }

  function swalConfirm(title, text, confirmText) {
    if (window.Swal) {
      return Swal.fire({
        icon: 'warning',
        title: title || 'Are you sure?',
        text: text || '',
        showCancelButton: true,
        confirmButtonText: confirmText || 'Yes, proceed',
        confirmButtonColor: '#59309a',
        cancelButtonColor: '#625977'
      });
    }
    return Promise.resolve({ isConfirmed: window.confirm(text || title) });
  }

  function renderPagination(containerEl, page, pageSize, totalItems, onPageChange) {
    if (!containerEl) return;
    if (!totalItems || totalItems <= 0) {
      containerEl.innerHTML = '';
      containerEl.hidden = true;
      return;
    }
    var totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
    if (page > totalPages) page = totalPages;
    if (page < 1) page = 1;

    var start = Math.max(1, page - 2);
    var end = Math.min(totalPages, start + 4);
    if (end - start < 4) start = Math.max(1, end - 4);

    var btns = '<button type="button" class="btn small" data-page="' + (page - 1) + '"' + (page <= 1 ? ' disabled' : '') + '>Prev</button>';
    for (var p = start; p <= end; p++) {
      btns += '<button type="button" class="btn small' + (p === page ? ' active' : '') + '" data-page="' + p + '">' + p + '</button>';
    }
    btns += '<button type="button" class="btn small" data-page="' + (page + 1) + '"' + (page >= totalPages ? ' disabled' : '') + '>Next</button>';

    containerEl.hidden = false;
    containerEl.innerHTML =
      '<div>Showing page ' + page + ' of ' + totalPages + ' (' + totalItems + ' records)</div>' +
      '<div class="pagination-btns">' + btns + '</div>';

    var allBtns = containerEl.querySelectorAll('button[data-page]');
    for (var i = 0; i < allBtns.length; i++) {
      allBtns[i].addEventListener('click', function () {
        var target = parseInt(this.getAttribute('data-page'), 10);
        if (!isNaN(target) && target >= 1 && target <= totalPages && target !== page) {
          onPageChange(target);
        }
      });
    }
  }

  return {
    esc: esc,
    formatDate: formatDate,
    pill: pill,
    toast: toast,
    swalSuccess: swalSuccess,
    swalError: swalError,
    swalConfirm: swalConfirm,
    renderPagination: renderPagination
  };
})();
