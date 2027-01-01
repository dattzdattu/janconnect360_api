<?php
$base   = $base ?? '';
$title  = $title ?? 'InfiJanConnect360';
$portal = $portal ?? 'web';
$active = $active ?? '';
$public = $public ?? false;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#241346">
  <title><?= htmlspecialchars($title) ?> · InfiJanConnect360</title>
  <?php if (!$public): ?>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= $base ?>frontend/assets/css/style.css?v=20261230b">
  <script src="<?= $base ?>frontend/assets/js/language.js?v=20261230b"></script>
  <script src="<?= $base ?>frontend/assets/js/auth.js?v=20270101a"
    data-base="<?= htmlspecialchars($base) ?>"
    data-public="<?= $public ? '1' : '0' ?>"
    data-portal="<?= htmlspecialchars($portal) ?>"></script>
</head>
<body data-base="<?= htmlspecialchars($base) ?>" data-portal="<?= htmlspecialchars($portal) ?>"<?= $public ? ' class="login-mode"' : '' ?>>
<?php if (!$public): ?>
<div class="shell">
<?php endif; ?>
