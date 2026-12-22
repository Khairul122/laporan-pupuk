<?php
$inv = fn(string $f): string => !empty($errors[$f]) ? ' is-invalid' : '';
$aria = fn(string $f): string => !empty($errors[$f]) ? ' aria-invalid="true" aria-describedby="' . e($f) . '-error"' : '';
$ferr = fn(string $f): string => !empty($errors[$f][0])
    ? '<div class="invalid-feedback d-block" id="' . e($f) . '-error">' . e($errors[$f][0]) . '</div>'
    : '';
