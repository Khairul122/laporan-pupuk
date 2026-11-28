<?php
$err = ['code' => 419, 'title' => 'Sesi formulir kedaluwarsa', 'icon' => 'ti ti-clock-exclamation',
        'text' => 'Halaman terlalu lama dibuka sehingga token keamanan tidak berlaku lagi. Muat ulang halaman lalu kirim ulang formulir.',
        'action_url' => url('/login'), 'action_label' => 'Masuk lagi'];
require __DIR__ . '/_layout.php';
