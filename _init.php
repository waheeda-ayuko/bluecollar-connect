<?php
declare(strict_types=1);
require __DIR__ . '/../app/config.php';
require __DIR__ . '/../app/lib/MatchingService.php';
require __DIR__ . '/../app/lib/RequestController.php';
start_session();
check_csrf();
