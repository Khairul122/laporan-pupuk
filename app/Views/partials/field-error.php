<?php
/** Pesan error satu field. Set $field sebelum include. Pasangkan input: aria-describedby="<field>-error". */
if (!empty($errors[$field][0])): ?>
  <div class="invalid-feedback d-block" id="<?= e($field) ?>-error"><?= e($errors[$field][0]) ?></div>
<?php endif; ?>
