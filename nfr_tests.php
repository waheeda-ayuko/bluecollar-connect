<?php
// Non-functional tests: session time-out (NFR2) and performance with 5,000 providers (NFR1).
// Usage: php tests/nfr_tests.php <timeout-server-url> <perf-server-url>
declare(strict_types=1);
require_once __DIR__ . '/run_tests_lib.php';

[$_, $TIMEOUT_BASE, $PERF_BASE] = $argv;
$out = [];

// ---- ST28 session time-out (server started with SESSION_TIMEOUT=5 seconds) ----
$b = new Browser($TIMEOUT_BASE);
$b->login('jane@example.com', 'Demo@2026', 'client');
$first = $b->get('request.php')->status;
sleep(7);
$after = $b->get('request.php');
$out[] = ['id' => 'ST28', 'level' => 'System', 'req' => 'NFR2', 'desc' => 'Session expires after the time-out period of inactivity',
    'data' => 'Time-out shortened to 5 seconds for the test; client idle for 7 seconds, then opens Request a Service',
    'expected' => 'Redirected to the login page', 'actual' => "Before: HTTP $first; after idling: redirect to " . ($after->location ?: 'none'),
    'pass' => $first === 200 && $after->location === 'login.php'];

// ---- NFR1 performance ----
$c = new Browser($PERF_BASE);
$c->login('jane@example.com', 'Demo@2026', 'client');
$pdo = new PDO('mysql:host=127.0.0.1;dbname=bluecollar_perf;charset=utf8mb4', 'bc_app', 'bc_app_pw');
$providers = (int)$pdo->query('SELECT COUNT(*) FROM providers')->fetchColumn();
$plumber = $pdo->query("SELECT service_id FROM services WHERE service_name='Plumber'")->fetchColumn();
$area = $pdo->query("SELECT area_id FROM areas WHERE area_name='Kilimani'")->fetchColumn();
$r = $c->post('request.php', ['service_id' => $plumber, 'area_id' => $area, 'description' => 'Performance test: leaking pipe', 'preferred_date' => date('Y-m-d', strtotime('+2 day')),
    'preferred_time' => 'Morning', 'min_qualification' => '', 'min_experience' => '', 'preferred_gender' => '', 'min_age' => '', 'max_age' => '', 'min_rating' => '']);
$path = $r->location;
$times = []; $bytes = 0; $count = 0;
for ($i = 0; $i < 30; $i++) { $p = $c->get($path); $times[] = $p->ms; $bytes = strlen($p->body); preg_match('/(\d+) provider\(s\) matched/', $p->body, $m); $count = (int)($m[1] ?? 0); }
sort($times);
$median = $times[14]; $p95 = $times[28]; $max = end($times);
$dash = [];
$pv = new Browser($PERF_BASE);
$pv->login('peter@example.com', 'Demo@2026', 'provider');
for ($i = 0; $i < 30; $i++) $dash[] = $pv->get('provider_dashboard.php')->ms;
sort($dash);
$ad = new Browser($PERF_BASE);
$ad->login('admin@bluecollar.test', 'Admin@2026', 'admin');
$adm = [];
for ($i = 0; $i < 30; $i++) $adm[] = $ad->get('admin_providers.php')->ms;
sort($adm);
$out[] = ['id' => 'ST29', 'level' => 'System', 'req' => 'NFR1', 'desc' => 'Response time with 5,000 provider records',
    'data' => "Database with $providers providers; matched providers page for a plumbing request requested 30 times; provider dashboard and administrator provider list 30 times each",
    'expected' => 'Each page generated in well under 3 seconds on the server',
    'actual' => sprintf('Matched providers (%d matches, %.0f KB page): median %.0f ms, 95th percentile %.0f ms, slowest %.0f ms. Provider dashboard median %.0f ms. Admin provider list median %.0f ms.',
        $count, $bytes / 1024, $median, $p95, $max, $dash[14], $adm[14]),
    'pass' => $max < 3000 && $dash[29] < 3000 && $adm[29] < 3000,
    'raw' => compact('providers', 'count', 'bytes', 'median', 'p95', 'max') + ['dash_median' => $dash[14], 'admin_median' => $adm[14]]];

file_put_contents(__DIR__ . '/results_nfr.json', json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
foreach ($out as $o) printf("%s %s %s\n   %s\n", $o['id'], $o['pass'] ? 'PASS' : 'FAIL', $o['desc'], $o['actual']);
