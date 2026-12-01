<?php
require __DIR__ . '/_init.php';
$u = current_user();
redirect(match ($u['role'] ?? null) {
    'client' => 'request.php', 'provider' => 'provider_dashboard.php', 'admin' => 'admin_providers.php', default => 'login.php',
});
