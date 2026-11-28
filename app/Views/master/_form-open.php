<?php
/** Pembuka kartu form master. Set $form_title, $form_icon sebelum include. */
require __DIR__ . '/../partials/form-helpers.php';
?>
<div class="row justify-content-center">
  <div class="col-12 col-lg-8 col-xl-7">
    <?php require __DIR__ . '/../partials/form-errors.php'; ?>
    <form method="post" action="<?= e($action_url) ?>" class="card" novalidate data-once>
      <?= $csrf_field ?>
      <div class="card-header"><h2 class="card-title"><i class="<?= e($form_icon) ?>" aria-hidden="true"></i><?= e($form_title) ?></h2></div>
      <div class="card-body">
        <div class="row g-3">
