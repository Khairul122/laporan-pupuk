<?php
/**
 * Closure kecil untuk form (hanya tampilan, tanpa logika bisnis).
 *   $inv('field')   → ' is-invalid' bila ada error
 *   $aria('field')  → atribut aria-invalid + aria-describedby ke pesan error
 *   $ferr('field')  → HTML pesan error (sudah di-escape)
 */
$inv = fn(string $f): string => !empty($errors[$f]) ? ' is-invalid' : '';
$aria = fn(string $f): string => !empty($errors[$f]) ? ' aria-invalid="true" aria-describedby="' . e($f) . '-error"' : '';
$ferr = fn(string $f): string => !empty($errors[$f][0])
    ? '<div class="invalid-feedback d-block" id="' . e($f) . '-error">' . e($errors[$f][0]) . '</div>'
    : '';
