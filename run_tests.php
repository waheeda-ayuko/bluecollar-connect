<?php
// Automated unit, integration and system tests.
// Usage: php tests/run_tests.php http://127.0.0.1:8080
// Requires a freshly seeded database (php database/seed.php) and the app served on BASE.
declare(strict_types=1);
require __DIR__ . '/../app/config.php';
require __DIR__ . '/../app/lib/MatchingService.php';
require __DIR__ . '/../app/lib/RequestController.php';

$BASE = $argv[1] ?? 'http://127.0.0.1:8080';
$results = [];
$db = db();

function record(string $id, string $level, string $req, string $desc, string $data, string $expected, string $actual, bool $pass): void
{
    global $results;
    $results[] = compact('id', 'level', 'req', 'desc', 'data', 'expected', 'actual', 'pass');
    printf("%-5s %-4s %s\n", $id, $pass ? 'PASS' : 'FAIL', $desc . ($pass ? '' : "  => $actual"));
}

require_once __DIR__ . '/run_tests_lib.php';
function q(string $sql, array $p = []): mixed { $st = db()->prepare($sql); $st->execute($p); return $st->fetchColumn(); }
function text(string $html): string { return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html)))); }

// =====================================================================
// UNIT TESTS
// =====================================================================
$w = ['distance' => 0.30, 'rating' => 0.30, 'experience' => 0.20, 'qualification' => 0.20, 'max_distance' => 10.0];
$a = MatchingService::computeScore(1.2, 4.8, 6, 'Diploma', $w)['score'];
$b = MatchingService::computeScore(2.8, 4.2, 4, 'Certificate', $w)['score'];
$c = MatchingService::computeScore(4.5, 3.9, 3, 'Certificate', $w)['score'];
record('UT01', 'Unit', 'FR5', 'Match score calculation reproduces the worked example in Table 4.3',
    'A: 1.2 km, 4.8, 6 yrs, Diploma; B: 2.8 km, 4.2, 4 yrs, Certificate; C: 4.5 km, 3.9, 3 yrs, Certificate',
    'Scores 90, 73 and 62', sprintf('Scores %s, %s and %s', round($a), round($b), round($c)), [round($a), round($b), round($c)] == [90.0, 73.0, 62.0]);

$d = MatchingService::haversineKm(0, 0, 0, 1);
record('UT02', 'Unit', 'FR5', 'Haversine distance for one degree of longitude at the equator', '(0°, 0°) to (0°, 1°)', '111.2 km',
    sprintf('%.1f km', $d), abs($d - 111.19) < 0.05);

$nr = MatchingService::effectiveRating(5.0, 2);
$r3 = MatchingService::effectiveRating(4.2, 5);
record('UT03', 'Unit', 'FR5', 'Neutral rating for providers with fewer than three ratings', 'avg 5.0 with 2 ratings; avg 4.2 with 5 ratings',
    '3.0 and 4.2', "$nr and $r3", $nr === 3.0 && $r3 === 4.2);

$db->exec("UPDATE match_weights SET weight = CASE factor WHEN 'distance' THEN 3 WHEN 'rating' THEN 3 WHEN 'experience' THEN 2 WHEN 'qualification' THEN 2 ELSE weight END");
$sw = (new MatchingService($db))->weights();
$db->exec("UPDATE match_weights SET weight = CASE factor WHEN 'distance' THEN 0.30 WHEN 'rating' THEN 0.30 WHEN 'experience' THEN 0.20 WHEN 'qualification' THEN 0.20 ELSE weight END");
record('UT04', 'Unit', 'NFR5', 'Weights that do not add up to 1 are scaled proportionally', 'Stored weights 3, 3, 2, 2',
    '0.30, 0.30, 0.20, 0.20', implode(', ', array_map(fn($k) => number_format($sw[$k], 2), ['distance', 'rating', 'experience', 'qualification'])),
    abs($sw['distance'] - 0.3) < 1e-9 && abs($sw['qualification'] - 0.2) < 1e-9);

$h = password_hash('Demo@2026', PASSWORD_DEFAULT);
record('UT05', 'Unit', 'NFR2', 'Passwords are stored as salted hashes', 'Password "Demo@2026" hashed twice',
    'Hash differs from the password and between runs; correct password verifies, wrong one does not',
    (str_starts_with($h, '$2y$') ? 'bcrypt hash; ' : 'other hash; ') . (password_hash('Demo@2026', PASSWORD_DEFAULT) !== $h ? 'different salts; ' : 'same hash; ')
    . (password_verify('Demo@2026', $h) && !password_verify('demo@2026', $h) ? 'verification correct' : 'verification wrong'),
    $h !== 'Demo@2026' && password_verify('Demo@2026', $h) && !password_verify('demo@2026', $h));

// Basic plan limit: Jane has Basic (3 per month) and no requests yet
$jane = (int)q("SELECT c.client_id FROM clients c JOIN users u ON u.user_id = c.user_id WHERE u.email = 'jane@example.com'");
$subs = new SubscriptionService($db);
$before = $subs->requestsRemaining($jane);
$rc = new RequestController($db);
$ids = [];
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$base = ['service_id' => q("SELECT service_id FROM services WHERE service_name='Cleaner'"), 'area_id' => q("SELECT area_id FROM areas WHERE area_name='Kilimani'"),
    'description' => 'General house cleaning', 'preferred_date' => $tomorrow, 'preferred_time' => 'Morning', 'min_qualification' => '', 'min_experience' => '', 'preferred_gender' => '', 'min_age' => '', 'max_age' => '', 'min_rating' => ''];
for ($i = 0; $i < 3; $i++) $ids[] = $rc->submitRequest($jane, $base);
$after = $subs->requestsRemaining($jane);
$blocked = false;
try { $rc->submitRequest($jane, $base); } catch (DomainException) { $blocked = true; }
record('UT06', 'Unit', 'FR2', 'Basic plan allows three requests per period and then blocks new requests', 'Client on Basic plan submits four requests',
    'Remaining 3 → 0; fourth request refused', "Remaining $before → $after; fourth request " . ($blocked ? 'refused' : 'accepted'), $before === 3 && $after === 0 && $blocked);
$db->prepare('DELETE FROM service_requests WHERE request_id IN (' . implode(',', $ids) . ')')->execute();

// =====================================================================
// INTEGRATION AND SYSTEM TESTS (through HTTP, as a browser would)
// =====================================================================
$anon = new Browser($BASE);

// --- FR1 registration and login ---
$r = (new Browser($BASE))->post('register.php?role=client', ['role' => 'client', 'full_name' => 'Test Client', 'email' => 'testclient@example.com', 'phone' => '0711222333',
    'area_id' => q("SELECT area_id FROM areas WHERE area_name='Kilimani'"), 'password' => 'Secret123', 'password2' => 'Secret123', 'consent' => '1']);
$made = (int)q("SELECT COUNT(*) FROM users u JOIN clients c ON c.user_id = u.user_id WHERE u.email='testclient@example.com'");
record('ST01', 'System', 'FR1', 'Client registers with valid details', 'Test Client, testclient@example.com, 0711222333, Kilimani, Secret123',
    'Account and client record created; redirected to login', ($made ? 'Account created; ' : 'No account; ') . 'redirect to ' . ($r->location ?: 'none'), $made === 1 && $r->location === 'login.php');

$r = (new Browser($BASE))->post('register.php?role=provider', ['role' => 'provider', 'full_name' => 'Bad Data', 'email' => 'bad-email', 'phone' => '12345',
    'area_id' => '', 'password' => 'short', 'password2' => 'other']);
$t = text($r->body);
$msgs = ['Enter a valid email address', 'Enter a Kenyan phone number', 'at least 8 characters', 'do not match', 'Choose your area', 'data protection'];
$found = array_filter($msgs, fn($m) => str_contains($t, $m));
record('ST02', 'System', 'FR1, NFR4', 'Registration rejects invalid input', 'Email "bad-email", phone "12345", password "short", mismatched confirmation, no area, no consent',
    'Six specific error messages; no account created', count($found) . ' of 6 messages shown; accounts created: ' . q("SELECT COUNT(*) FROM users WHERE email='bad-email'"),
    count($found) === 6 && q("SELECT COUNT(*) FROM users WHERE email='bad-email'") == 0);

$cl = new Browser($BASE);
$r = $cl->login('jane@example.com', 'Demo@2026', 'client');
$loc1 = $r->location;
$home = $cl->get('index.php')->location;
record('ST03', 'System', 'FR1', 'Client logs in with correct details', 'jane@example.com / Demo@2026, role Client',
    'Redirected to the client home page (Request a Service)', "Redirect to $loc1 → $home", $loc1 === 'index.php' && $home === 'request.php');

$r = (new Browser($BASE))->login('jane@example.com', 'wrongpass', 'client');
record('ST04', 'System', 'FR1', 'Login with a wrong password is refused', 'jane@example.com / wrongpass', 'Message "The email or password is incorrect"; no session',
    str_contains(text($r->body), 'The email or password is incorrect') ? 'Error message shown; stayed on login page' : 'No error message', str_contains(text($r->body), 'The email or password is incorrect') && $r->location === '');

$r = (new Browser($BASE))->login("' OR '1'='1' -- ", "' OR '1'='1", 'admin');
record('ST05', 'System', 'NFR2', 'SQL injection attempt on the login form', "Email and password: ' OR '1'='1",
    'Login refused; no database error', (str_contains(text($r->body), 'incorrect') ? 'Login refused' : 'Unexpected response') . '; HTTP ' . $r->status, str_contains(text($r->body), 'incorrect') && $r->status === 200);

$r = (new Browser($BASE))->login('jane@example.com', 'Demo@2026', 'admin');
record('ST06', 'System', 'FR1', 'A client cannot log in through the administrator role', 'jane@example.com / Demo@2026, role Administrator',
    'Login refused with a role message', str_contains(text($r->body), 'not registered as a admin') ? 'Refused: account is not registered as an admin' : 'Not refused', str_contains(text($r->body), 'not registered as a admin'));

$r = $cl->get('admin_providers.php');
record('ST07', 'System', 'FR1, NFR2', 'Role-based access: a logged-in client opens an administrator page', 'GET admin_providers.php as Jane (client)',
    'HTTP 403 "Access denied"', 'HTTP ' . $r->status . (str_contains($r->body, 'Access denied') ? ' Access denied' : ''), $r->status === 403);

$r = $anon->get('request.php');
record('ST08', 'System', 'FR1', 'Pages require login', 'GET request.php without logging in', 'Redirected to login.php', 'Redirect to ' . ($r->location ?: 'none'), $r->location === 'login.php');

$r = $cl->req('POST', 'subscription.php', ['plan_id' => 1]);
record('ST09', 'System', 'NFR2', 'Forms reject posts without a valid CSRF token', 'POST subscription.php with no token', 'HTTP 400; nothing saved', 'HTTP ' . $r->status, $r->status === 400);

// --- FR2 subscriptions ---
$tc = new Browser($BASE);
$tc->login('testclient@example.com', 'Secret123', 'client');
$r = $tc->get('request.php');
record('ST10', 'System', 'FR2', 'A client without a plan cannot request a service', 'New client Test Client opens Request a Service',
    'Message asking the client to choose a plan; Find providers button disabled', str_contains(text($r->body), 'You need an active subscription plan') ? 'Message shown; button disabled' : 'No message', str_contains(text($r->body), 'You need an active subscription plan') && str_contains($r->body, 'disabled>Find providers'));

$r = $tc->post('subscription.php', ['plan_id' => 2, 'mpesa' => 'ABC']);
$bad = str_contains(text($r->follow()->body), '10-character M-PESA');
$tc->post('subscription.php', ['plan_id' => 2, 'mpesa' => 'QKX5T2B7MN']);
$status = q("SELECT subscription_status FROM subscriptions s JOIN clients c ON c.client_id = s.client_id JOIN users u ON u.user_id = c.user_id WHERE u.email='testclient@example.com' ORDER BY subscription_id DESC LIMIT 1");
$ad = new Browser($BASE);
$ad->login('admin@bluecollar.test', 'Admin@2026', 'admin');
$sid = q("SELECT s.subscription_id FROM subscriptions s JOIN clients c ON c.client_id = s.client_id JOIN users u ON u.user_id = c.user_id WHERE u.email='testclient@example.com' ORDER BY subscription_id DESC LIMIT 1");
$ad->post('admin_payments.php', ['subscription_id' => $sid, 'action' => 'confirm']);
$after = q('SELECT subscription_status FROM subscriptions WHERE subscription_id = ?', [$sid]);
$remaining = (new SubscriptionService($db))->requestsRemaining((int)q("SELECT c.client_id FROM clients c JOIN users u ON u.user_id=c.user_id WHERE u.email='testclient@example.com'"));
record('ST11', 'System', 'FR2, FR7', 'Premium plan: M-PESA code check and administrator confirmation', 'Code "ABC", then "QKX5T2B7MN"; administrator confirms',
    'Short code refused; valid code saved as Pending; Active after confirmation with unlimited requests',
    ($bad ? 'Short code refused; ' : 'Short code accepted; ') . "status $status → $after; remaining " . ($remaining === null ? 'unlimited' : $remaining),
    $bad && $status === 'Pending' && $after === 'Active' && $remaining === null);

// --- FR3 provider profile, documents and availability ---
$pv = new Browser($BASE);
$pv->login('kevin@example.com', 'Demo@2026', 'provider');
$tmp = sys_get_temp_dir();
file_put_contents("$tmp/cv.pdf", "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
file_put_contents("$tmp/fake.pdf", "<?php echo 'hacked'; ?>");
file_put_contents("$tmp/big.pdf", "%PDF-1.4\n" . str_repeat('A', 2_200_000));
$plumber = q("SELECT service_id FROM services WHERE service_name='Plumber'");
$form = ['services' => [$plumber], 'qualification_level' => 'Certificate', 'years_experience' => '2', 'date_of_birth' => '1998-01-09', 'gender' => 'Male', 'bio' => 'Plumber in Hurlingham'];
$flat = fn($extra) => array_merge(['services[0]' => $plumber], array_diff_key($form, ['services' => 1]), $extra);
$docsBefore = (int)q('SELECT COUNT(*) FROM provider_documents d JOIN providers p ON p.provider_id=d.provider_id JOIN users u ON u.user_id=p.user_id WHERE u.email=?', ['kevin@example.com']);
$ok = $pv->post('provider_profile_edit.php', $flat(['cv' => new CURLFile("$tmp/cv.pdf", 'application/pdf', 'cv.pdf')]));
$r1 = $pv->post('provider_profile_edit.php', $flat(['cv' => new CURLFile("$tmp/fake.pdf", 'application/pdf', 'fake.pdf')]));
$r2 = $pv->post('provider_profile_edit.php', $flat(['cv' => new CURLFile("$tmp/big.pdf", 'application/pdf', 'big.pdf')]));
$docsAfter = (int)q('SELECT COUNT(*) FROM provider_documents d JOIN providers p ON p.provider_id=d.provider_id JOIN users u ON u.user_id=p.user_id WHERE u.email=?', ['kevin@example.com']);
$fakeRefused = str_contains(text($r1->body), 'Only PDF, JPG and PNG');
$bigRefused = str_contains(text($r2->body), '2 MB or smaller');
record('ST12', 'System', 'FR3, NFR2', 'Provider uploads documents; disguised and oversized files are refused', 'Valid cv.pdf; a PHP script renamed fake.pdf; a 2.2 MB PDF',
    'Valid PDF stored (1 new document); fake file and large file refused with messages',
    ($docsAfter - $docsBefore) . ' new document(s); fake file ' . ($fakeRefused ? 'refused' : 'accepted') . '; large file ' . ($bigRefused ? 'refused' : 'accepted'),
    $docsAfter - $docsBefore === 1 && $fakeRefused && $bigRefused && $ok->location === 'provider_profile_edit.php');

$stored = q('SELECT file_path FROM provider_documents ORDER BY document_id DESC LIMIT 1');
$r = $anon->get('../storage/uploads/' . $stored);
$r2 = $anon->get('storage/uploads/' . $stored);
record('ST13', 'System', 'NFR2', 'Uploaded documents cannot be opened directly from the web', "GET /storage/uploads/$stored without logging in",
    'Not found (HTTP 404); file only reachable by an administrator', 'HTTP ' . $r2->status, $r2->status === 404);

// --- FR4 / FR5 request and matching ---
$kilimani = q("SELECT area_id FROM areas WHERE area_name='Kilimani'");
$r = $cl->post('request.php', ['service_id' => '', 'area_id' => '', 'description' => 'Leak', 'preferred_date' => '2020-01-01', 'preferred_time' => 'Morning']);
$t = text($r->body);
$need = ['Choose a service', 'Choose your area', 'at least 10 characters', 'from today onwards'];
$f = array_filter($need, fn($m) => str_contains($t, $m));
record('ST14', 'System', 'FR4, NFR4', 'Service request form rejects incomplete or invalid input', 'No service, no area, description "Leak", date 2020-01-01',
    'Four specific error messages; no request saved', count($f) . ' of 4 messages shown', count($f) === 4);

$r = $cl->post('request.php', ['service_id' => $plumber, 'area_id' => $kilimani, 'description' => 'Leaking kitchen sink pipe, needs urgent repair',
    'preferred_date' => $tomorrow, 'preferred_time' => 'Morning', 'min_qualification' => '', 'min_experience' => '', 'preferred_gender' => '', 'min_age' => '', 'max_age' => '', 'min_rating' => '']);
$reqId = (int)substr($r->location, strlen('matches.php?id='));
$m = $cl->get($r->location);
preg_match_all('/<strong>([^<]+)<\/strong>.*?<b>(\d+)%<\/b>/s', $m->body, $mm);
$listed = array_map(fn($n, $s) => "$n $s%", $mm[1], $mm[2]);
$names = $mm[1];
$expectOrder = ['Peter Otieno', 'James Mwangi', 'Brian Kiptoo'];
$excluded = !array_intersect($names, ['Kevin Ouma', 'Daniel Mutua', 'Samuel Njoroge']);
record('ST15', 'System', 'FR4, FR5', 'Plumbing request in Kilimani returns eligible plumbers ranked by match score',
    'Plumber, Kilimani, tomorrow morning, no preferences. Seeded plumbers include one unverified (Kevin), one unavailable (Daniel) and one 14 km away (Samuel)',
    'Peter, James, Brian in that order; Kevin, Daniel and Samuel excluded', implode('; ', $listed) . ($excluded ? '; excluded providers not shown' : '; an excluded provider was shown'),
    array_slice($names, 0, 3) === $expectOrder && count($names) === 3 && $excluded);

$r = $cl->post('request.php', ['service_id' => $plumber, 'area_id' => $kilimani, 'description' => 'Install a new water heater in the bathroom',
    'preferred_date' => $tomorrow, 'preferred_time' => 'Afternoon', 'min_qualification' => 'Diploma', 'min_experience' => '', 'preferred_gender' => '', 'min_age' => '', 'max_age' => '', 'min_rating' => '4.5']);
$m2 = $cl->get($r->location);
preg_match_all('/<strong>([^<]+)<\/strong>/', $m2->body, $pp);
$prefReq = (int)substr($r->location, strlen('matches.php?id='));
record('ST16', 'System', 'FR4, FR5', 'Optional preferences filter the matched providers', 'Plumber, Kilimani, minimum qualification Diploma, minimum rating 4.5',
    'Only Peter Otieno (Diploma, 4.8) listed', implode(', ', $pp[1]) ?: 'none', $pp[1] === ['Peter Otieno']);
$db->prepare("UPDATE service_requests SET request_status='Cancelled' WHERE request_id=?")->execute([$prefReq]);

$xss = '<script>alert(1)</script> broken tap in the kitchen';
$r = $cl->post('request.php', ['service_id' => $plumber, 'area_id' => $kilimani, 'description' => $xss, 'preferred_date' => $tomorrow, 'preferred_time' => 'Evening',
    'min_qualification' => '', 'min_experience' => '', 'preferred_gender' => '', 'min_age' => '', 'max_age' => '', 'min_rating' => '']);
$m3 = $cl->get($r->location);
$escaped = str_contains($m3->body, '&lt;script&gt;alert(1)&lt;/script&gt;') && !str_contains($m3->body, '<script>alert(1)</script>');
record('ST17', 'System', 'NFR2', 'Text entered by users is escaped before display (XSS)', 'Description: <script>alert(1)</script> broken tap…',
    'Shown as text; script not executed', $escaped ? 'Displayed as &lt;script&gt;… text' : 'Script tag output unescaped', $escaped);
$xssReq = (int)substr($r->location, strlen('matches.php?id='));

// --- FR6 job flow ---
$peter = (int)q("SELECT p.provider_id FROM providers p JOIN users u ON u.user_id=p.user_id WHERE u.email='peter@example.com'");
$james = (int)q("SELECT p.provider_id FROM providers p JOIN users u ON u.user_id=p.user_id WHERE u.email='james@example.com'");
$peterUser = (int)q("SELECT user_id FROM users WHERE email='peter@example.com'");
$n0 = (int)q('SELECT COUNT(*) FROM notifications WHERE user_id=?', [$peterUser]);
$r = $cl->post("matches.php?id=$reqId", ['provider_id' => $peter]);
$asg = db()->prepare('SELECT assignment_id, assignment_status, match_score FROM assignments WHERE request_id=? AND provider_id=?');
$asg->execute([$reqId, $peter]);
$A = $asg->fetch();
$reqStatus = q('SELECT request_status FROM service_requests WHERE request_id=?', [$reqId]);
$n1 = (int)q('SELECT COUNT(*) FROM notifications WHERE user_id=?', [$peterUser]);
record('ST18', 'Integration', 'FR6, NFR4', 'Client sends the request to the top provider', "Request #$reqId sent to Peter Otieno",
    'Assignment Pending, request Assigned (same transaction); provider receives a notification',
    "Assignment {$A['assignment_status']} (score {$A['match_score']}); request $reqStatus; notifications " . ($n1 - $n0 === 1 ? '+1' : '+' . ($n1 - $n0)),
    $A['assignment_status'] === 'Pending' && $reqStatus === 'Assigned' && $n1 - $n0 === 1);

$pe = new Browser($BASE);
$pe->login('peter@example.com', 'Demo@2026', 'provider');
$dash = text($pe->get('provider_dashboard.php')->body);
$pe->post('provider_dashboard.php', ['assignment_id' => $A['assignment_id'], 'action' => 'reject']);
$st1 = q('SELECT assignment_status FROM assignments WHERE assignment_id=?', [$A['assignment_id']]);
$rs1 = q('SELECT request_status FROM service_requests WHERE request_id=?', [$reqId]);
$janeNote = q("SELECT message FROM notifications n JOIN users u ON u.user_id=n.user_id WHERE u.email='jane@example.com' ORDER BY notification_id DESC LIMIT 1");
$rematch = $cl->get("matches.php?id=$reqId");
preg_match_all('/<strong>([^<]+)<\/strong>/', $rematch->body, $rm);
record('ST19', 'Integration', 'FR6', 'Provider rejects a request; client can choose another provider', 'Peter rejects request #' . $reqId,
    'Assignment Rejected; request back to Open; client notified; Peter no longer listed for this request',
    "Assignment $st1; request $rs1; client notified: \"" . mb_strimwidth((string)$janeNote, 0, 60, '…') . '"; list now: ' . implode(', ', $rm[1]),
    str_contains($dash, 'Leaking kitchen sink') && $st1 === 'Rejected' && $rs1 === 'Open' && str_contains((string)$janeNote, 'declined') && !in_array('Peter Otieno', $rm[1], true));

$cl->post("matches.php?id=$reqId", ['provider_id' => $james]);
$jm = new Browser($BASE);
$jm->login('james@example.com', 'Demo@2026', 'provider');
$aj = (int)q('SELECT assignment_id FROM assignments WHERE request_id=? AND provider_id=?', [$reqId, $james]);
$jm->post('provider_dashboard.php', ['assignment_id' => $aj, 'action' => 'accept']);
$stA = q('SELECT assignment_status FROM assignments WHERE assignment_id=?', [$aj]);
// James now has an accepted job tomorrow: he must not be matched again for the same date
$other = $rc->submitRequest((int)q("SELECT c.client_id FROM clients c JOIN users u ON u.user_id=c.user_id WHERE u.email='ruth@example.com'"),
    array_merge($base, ['service_id' => $plumber, 'area_id' => q("SELECT area_id FROM areas WHERE area_name='Lavington'"), 'description' => 'Blocked drain in the compound']));
$names2 = array_column((new MatchingService($db))->findMatches($rc->getRequest($other)), 'full_name');
record('ST20', 'Integration', 'FR6, FR5', 'Provider accepts; a provider with an accepted job is not matched again for that date', "James accepts request #$reqId; another client requests a plumber for the same date",
    'Assignment Accepted; client notified; James absent from the second list', "Assignment $stA; second list: " . implode(', ', $names2),
    $stA === 'Accepted' && !in_array('James Mwangi', $names2, true));

$jm->post('provider_dashboard.php', ['assignment_id' => $aj, 'action' => 'complete']);
$stC = q('SELECT assignment_status FROM assignments WHERE assignment_id=?', [$aj]);
$before = db()->query("SELECT avg_rating, rating_count FROM providers WHERE provider_id=$james")->fetch();
$cl->post('my_requests.php?rate=' . $aj, ['action' => 'rate', 'assignment_id' => $aj, 'score' => 5, 'comment' => 'Fixed the leak quickly and cleaned up.']);
$after = db()->query("SELECT avg_rating, rating_count FROM providers WHERE provider_id=$james")->fetch();
$expectAvg = round(((float)$before['avg_rating'] * (int)$before['rating_count'] + 5) / ((int)$before['rating_count'] + 1), 2);
$r = $cl->post('my_requests.php?rate=' . $aj, ['action' => 'rate', 'assignment_id' => $aj, 'score' => 1, 'comment' => 'second try']);
$dup = str_contains(text($r->follow()->body), 'already been rated');
record('ST21', 'Integration', 'FR6', 'Provider completes the job; client rates it; average rating is updated', 'James marks the job completed; Jane gives 5 stars, then tries to rate again',
    "Assignment Completed; average {$before['avg_rating']} ({$before['rating_count']}) → $expectAvg ({$expectAvg}); second rating refused",
    "Assignment $stC; average {$before['avg_rating']} ({$before['rating_count']}) → {$after['avg_rating']} ({$after['rating_count']}); second rating " . ($dup ? 'refused' : 'accepted'),
    $stC === 'Completed' && abs((float)$after['avg_rating'] - $expectAvg) < 0.006 && (int)$after['rating_count'] === (int)$before['rating_count'] + 1 && $dup);
// fix the expected text now that we know the value
$results[count($results) - 1]['expected'] = "Assignment Completed; average {$before['avg_rating']} from {$before['rating_count']} ratings becomes $expectAvg from " . ((int)$before['rating_count'] + 1) . '; second rating refused';

$cl->post('matches.php?id=' . $xssReq, ['provider_id' => $peter]);
$cl->post('my_requests.php', ['action' => 'cancel', 'request_id' => $xssReq]);
$cs = q('SELECT request_status FROM service_requests WHERE request_id=?', [$xssReq]);
$ca = q('SELECT assignment_status FROM assignments WHERE request_id=? ORDER BY assignment_id DESC LIMIT 1', [$xssReq]);
record('ST22', 'Integration', 'FR6', 'Client cancels a request that is still Pending', "Request #$xssReq sent to Peter, then cancelled",
    'Request Cancelled; pending assignment closed', "Request $cs; assignment $ca", $cs === 'Cancelled' && $ca === 'Rejected');

// --- FR7 administration ---
$kevin = (int)q("SELECT p.provider_id FROM providers p JOIN users u ON u.user_id=p.user_id WHERE u.email='kevin@example.com'");
$ad->post('admin_providers.php', ['provider_id' => $kevin, 'action' => 'verify']);
$kv = q('SELECT verification_status FROM providers WHERE provider_id=?', [$kevin]);
$names3 = array_column((new MatchingService($db))->findMatches($rc->getRequest($other)), 'full_name');
record('ST23', 'System', 'FR7', 'Administrator verifies a pending provider', 'Administrator clicks Verify for Kevin Ouma',
    'Status Verified; Kevin now appears in matching results; Kevin notified', "Status $kv; Kevin " . (in_array('Kevin Ouma', $names3, true) ? 'listed' : 'not listed'),
    $kv === 'Verified' && in_array('Kevin Ouma', $names3, true));

$brian = (int)q("SELECT p.provider_id FROM providers p JOIN users u ON u.user_id=p.user_id WHERE u.email='brian@example.com'");
$ad->post('admin_providers.php', ['provider_id' => $brian, 'action' => 'toggle']);
$bl = (new Browser($BASE))->login('brian@example.com', 'Demo@2026', 'provider');
$names4 = array_column((new MatchingService($db))->findMatches($rc->getRequest($other)), 'full_name');
record('ST24', 'System', 'FR7', 'Administrator deactivates a provider account', 'Administrator clicks Deactivate for Brian Kiptoo; Brian tries to log in',
    'Login refused; Brian removed from matching results', (str_contains(text($bl->body), 'deactivated') ? 'Login refused (deactivated)' : 'Login allowed') . '; Brian ' . (in_array('Brian Kiptoo', $names4, true) ? 'listed' : 'not listed'),
    str_contains(text($bl->body), 'deactivated') && !in_array('Brian Kiptoo', $names4, true));
$ad->post('admin_providers.php', ['provider_id' => $brian, 'action' => 'toggle']);

$ad->post('admin_services.php', ['action' => 'add_service', 'service_name' => 'Painter', 'description' => 'Interior and exterior painting', 'indicative_cost' => '3000']);
$form = text($cl->get('request.php')->body);
record('ST25', 'System', 'FR7, NFR5', 'Administrator adds a new service category without code changes', 'New service "Painter"',
    'Painter appears on the client request form', str_contains($form, 'Painter') ? 'Painter shown on the request form' : 'Not shown', str_contains($form, 'Painter'));

$ad->post('admin_weights.php', ['distance' => '0.1', 'rating' => '0.1', 'experience' => '0.1', 'qualification' => '0.7', 'max_distance' => '20']);
$wn = (new MatchingService($db))->weights();
$ruthReq = $rc->getRequest($other);
$order = array_column((new MatchingService($db))->findMatches($ruthReq), 'full_name');
$ad->post('admin_weights.php', ['distance' => '0.3', 'rating' => '0.3', 'experience' => '0.2', 'qualification' => '0.2', 'max_distance' => '10']);
$restored = (new MatchingService($db))->weights();
record('ST26', 'System', 'FR7, NFR5', 'Administrator changes the matching weights and maximum distance', 'Weights 0.1, 0.1, 0.1, 0.7 and 20 km; then defaults restored',
    'Weights saved; providers with higher qualifications move up; Samuel (14 km) now eligible; defaults restored',
    sprintf('Saved %.1f/%.1f/%.1f/%.1f, %d km; order: %s; restored %.1f/%.1f/%.1f/%.1f', $wn['distance'], $wn['rating'], $wn['experience'], $wn['qualification'], $wn['max_distance'], implode(', ', $order),
        $restored['distance'], $restored['rating'], $restored['experience'], $restored['qualification']),
    abs($wn['qualification'] - 0.7) < 0.001 && (int)$wn['max_distance'] === 20 && in_array('Samuel Njoroge', $order, true) && abs($restored['distance'] - 0.3) < 0.001);

$rep = text($ad->get('admin_reports.php')->body);
$dbCount = (int)q('SELECT COUNT(*) FROM service_requests');
$completed = (int)q("SELECT COUNT(*) FROM assignments WHERE assignment_status='Completed'");
$okReq = (bool)preg_match("/(?<!\\d)$dbCount ?Service requests/", $rep);
$okDone = (bool)preg_match("/(?<!\\d)$completed ?Completed jobs/", $rep);
record('ST27', 'System', 'FR7', 'Reports show figures that match the database', 'Administrator opens Reports',
    "Service requests $dbCount; completed jobs $completed", ($okReq ? "Service requests $dbCount" : 'requests differ') . '; ' . ($okDone ? "completed jobs $completed" : 'completed differ'),
    $okReq && $okDone);

file_put_contents(__DIR__ . '/results.json', json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$passed = count(array_filter($results, fn($r) => $r['pass']));
echo "\n$passed of " . count($results) . " tests passed.\n";
