<?php if (empty($public)): ?>
</main>
<footer class="footer">InfiJanConnect360 · Constituency Operations &amp; Citizen Services</footer>
</div><!-- /.main-col -->
</div><!-- /.shell -->
<?php endif; ?>
<div id="toast" class="toast" hidden></div>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<?php if (empty($public)): ?>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php endif; ?>
<script src="<?= $base ?>frontend/assets/js/api.js?v=20270101a"></script>
<script src="<?= $base ?>frontend/assets/js/validate.js?v=20261230c"></script>
<script src="<?= $base ?>frontend/assets/js/helpers.js?v=20261230c"></script>
<?php if (empty($public)): ?>
<script>
(function () {
  if (window.jQuery && jQuery.fn.select2) {
    jQuery('select:not(.no-select2)').select2({
      width: '100%',
      minimumResultsForSearch: 0
    });
    jQuery(document).on('click', 'label', function (e) {
      if (e.target.closest('.select2-container')) {
        e.preventDefault();
      }
    });
    document.addEventListener('toggle', function (e) {
      if (e.target && e.target.matches && e.target.matches('details.form-accordion') && e.target.open) {
        jQuery(e.target).find('select:not(.no-select2)').select2({
          width: '100%',
          minimumResultsForSearch: 0
        });
      }
    }, true);
  }
  if (window.flatpickr) {
    document.querySelectorAll('input[type="date"]').forEach(function (el) {
      flatpickr(el, {
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'd-M-Y',
        allowInput: true,
        onReady: function (sel, str, inst) {
          if (inst && inst.altInput) {
            inst.altInput.placeholder = el.getAttribute('placeholder') || 'dd-MMM-yyyy';
          }
        }
      });
    });
  }

  var user = JanAuth.getUser();
  var ws = JanAuth.getWorkspace();
  var role = JanAuth.getPrimaryRole();

  var wsEl = document.getElementById('topbarWorkspace');
  var roleEl = document.getElementById('topbarRole');
  var userEl = document.getElementById('topbarUser');
  var outBtn = document.getElementById('headerLogoutBtn');

  if (wsEl && ws) wsEl.textContent = ws.name || ws.slug || 'Workspace';
  if (roleEl && role) roleEl.textContent = role.replace(/_/g, ' ');
  if (userEl && user) userEl.textContent = user.display_name || user.email || '';

  if (outBtn) {
    outBtn.addEventListener('click', function () {
      JanAuth.logout();
    });
  }

  JanApi.get('session').then(function (res) {
    if (!res.ok || !res.data) return;
    if (res.data.user) localStorage.setItem('ijc_user', JSON.stringify(res.data.user));
    if (res.data.workspace) localStorage.setItem('ijc_workspace', JSON.stringify(res.data.workspace));
    if (res.data.grants) localStorage.setItem('ijc_grants', JSON.stringify(res.data.grants));
    if (wsEl && res.data.workspace) wsEl.textContent = res.data.workspace.name || res.data.workspace.slug;
    if (userEl && res.data.user) userEl.textContent = res.data.user.display_name || res.data.user.email;
  });
})();
</script>
<?php endif; ?>
</body>
</html>
