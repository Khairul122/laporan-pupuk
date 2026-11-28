<?php /** Switch aktif. hidden 0 + checkbox 1 agar nilai selalu terkirim. */
$is_active_val = (string) old('is_active', !empty($item['is_active']) || !isset($item['id']) || $item['id'] === null ? '1' : '0');
?>
<div class="col-12">
  <input type="hidden" name="is_active" value="0">
  <label class="form-check form-switch form-switch-lg mb-0">
    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"<?= $is_active_val === '1' ? ' checked' : '' ?>>
    <span class="form-check-label">Aktif — tampil di form input</span>
  </label>
</div>
