<?php
// includes/layout_open.php — pages connectées uniquement
require_once __DIR__ . '/sidebar.php';
?>
<script>document.body.classList.add('has-sidebar');</script>
<div class="sd-layout-wrap">
  <?php require_once __DIR__ . '/topbar.php'; ?>
  <div class="sd-layout-body">
    <main class="sd-main-content">