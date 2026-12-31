<?php if (empty($public)): ?>
<header class="topbar">
  <div class="topbar-left">
    <span class="pill" id="topbarWorkspace">Workspace</span>
    <span class="minor" id="topbarRole"></span>
  </div>
  <div class="topbar-right">
    <select id="langSelect" class="no-select2" aria-label="Choose language"></select>
    <span class="minor" id="topbarUser"></span>
    <button type="button" class="btn small" id="headerLogoutBtn" data-t="Sign out">Sign out</button>
  </div>
</header>
<main class="page">
<?php endif; ?>

