<?php if (empty($public)): ?>
<aside class="side">
  <a class="brand" href="<?= $base ?>index.php">
    <img src="<?= $base ?>frontend/assets/images/jan-logo.webp" alt="InfiJanConnect360">
  </a>
  <div class="side-section">Workspace</div>
  <nav aria-label="Primary navigation">
    <a href="<?= $base ?>frontend/modules/dashboard/index.php" class="navlink <?= $active === 'dashboard' ? 'active' : '' ?>" data-t="Dashboard">
      <svg class="icon" viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10H3z"/><path d="M9 20v-6h6v6"/></svg>
      <span>Dashboard</span>
    </a>

    <div class="side-section">Citizen Services</div>
    <a href="<?= $base ?>frontend/modules/requests/list.php" class="navlink <?= $active === 'requests' ? 'active' : '' ?>">
      <svg class="icon" viewBox="0 0 24 24"><path d="M5 3h14v14H9l-4 4z"/><path d="M8 8h8M8 12h6"/></svg>
      <span>Requests</span>
    </a>
    <a href="<?= $base ?>frontend/modules/citizens/list.php" class="navlink <?= $active === 'citizens' ? 'active' : '' ?>">
      <svg class="icon" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <span>Citizens</span>
    </a>
    <a href="<?= $base ?>frontend/modules/households/list.php" class="navlink <?= $active === 'households' ? 'active' : '' ?>">
      <svg class="icon" viewBox="0 0 24 24"><path d="M3 20h18M5 20V8h14v12M3 8l9-5 9 5M9 10v6m6-6v6"/></svg>
      <span>Households</span>
    </a>

    <div class="side-section">Administration</div>
    <a href="<?= $base ?>frontend/modules/workspaces/list.php" class="navlink <?= $active === 'workspaces' ? 'active' : '' ?>">
      <svg class="icon" viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 9v2m6-2v2m-6 4v2m6-2v2"/></svg>
      <span>Constituencies</span>
    </a>
    <a href="<?= $base ?>frontend/modules/imports/electoral_roll.php" class="navlink <?= $active === 'imports' ? 'active' : '' ?>">
      <svg class="icon" viewBox="0 0 24 24"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
      <span>Electoral Roll Import</span>
    </a>
    <a href="<?= $base ?>frontend/modules/polling_stations/list.php" class="navlink <?= $active === 'polling_stations' ? 'active' : '' ?>">
      <svg class="icon" viewBox="0 0 24 24"><path d="M12 21s-6-5.33-6-10a6 6 0 1112 0c0 4.67-6 10-6 10zm0-7a3 3 0 100-6 3 3 0 000 6z"/></svg>
      <span>Polling Stations</span>
    </a>
    <a href="<?= $base ?>frontend/modules/masters/list.php" class="navlink <?= $active === 'masters' ? 'active' : '' ?>">
      <svg class="icon" viewBox="0 0 24 24"><path d="M4 7h16M4 17h16m-11-12v4m6 6v4"/></svg>
      <span>Masters</span>
    </a>
  </nav>
</aside>
<div class="main-col">
<?php endif; ?>
