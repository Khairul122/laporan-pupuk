<?php
if (!empty($errors[$field][0])): ?>
  <div class="invalid-feedback d-block" id="<?= e($field) ?>-error"><?= e($errors[$field][0]) ?></div>
<?php endif; ?>
