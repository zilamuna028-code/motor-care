<?php
require_once __DIR__ . '/../config.php';

jsonResponse([
    'status' => 'success',
    'active' => isRegistrationScanActive(),
    'expires_at' => (int)getSetting('registration_scan_expires_at', '0'),
    'server_time' => time(),
]);
