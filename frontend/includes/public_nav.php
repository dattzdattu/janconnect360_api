<?php
$pubActive = $pubActive ?? 'home';
?>
<div class="public-wrap">
  <header class="public-mast">
    <a href="index.php" style="display:flex;align-items:center;gap:10px;text-decoration:none">
      <img src="frontend/assets/images/jan-logo.webp" alt="InfiJanConnect360" style="height:30px;width:auto">
    </a>

    <div class="row" style="gap:10px;align-items:center">
      <select id="langSelect" class="no-select2" aria-label="Choose language" style="width:auto;min-height:34px;padding:4px 10px;font-size:.85rem"></select>
      <a class="btn primary small" href="login.php">Sign in</a>
    </div>
  </header>

  <nav class="public-nav" aria-label="Public navigation">
    <a class="btn small <?= $pubActive === 'home' ? 'primary' : '' ?>" href="index.php">Home</a>
    <a class="btn small <?= $pubActive === 'request' ? 'primary' : '' ?>" href="request.php">Requests</a>
    <a class="btn small <?= $pubActive === 'track' ? 'primary' : '' ?>" href="track.php">Track Request</a>
    <a class="btn small <?= $pubActive === 'jobs' ? 'primary' : '' ?>" href="jobs.php">Job Portal</a>
    <a class="btn small <?= $pubActive === 'schemes' ? 'primary' : '' ?>" href="schemes.php">Welfare Schemes</a>
  </nav>
