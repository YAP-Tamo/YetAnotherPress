<?php

$rawPath = trim((string) env('ADMIN_PATH', 'admin'), '/');
if ($rawPath === '' || !preg_match('/^[a-zA-Z0-9\-_]+$/', $rawPath)) {
    $rawPath = 'admin';
}

return [
    'admin_path' => $rawPath,
    'admin_ip_allowlist' => (string) env('ADMIN_IP_ALLOWLIST', ''),
];
