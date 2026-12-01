<?php
// Seeds reference data and a small set of fictional demonstration accounts.
// Usage: php database/seed.php            (demo data)
//        php database/seed.php --bulk=5000 (adds N random verified providers for performance testing)
declare(strict_types=1);
require __DIR__ . '/../app/config.php';

$db = db();
$sql = preg_replace('/^--.*$/m', '', file_get_contents(__DIR__ . '/schema.sql'));
foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) $db->exec($stmt);

$areas = [
    ['Kilimani', 'Nairobi', -1.2921, 36.7840], ['Kileleshwa', 'Nairobi', -1.2805, 36.7830], ['Lavington', 'Nairobi', -1.2780, 36.7680],
    ['Westlands', 'Nairobi', -1.2675, 36.8110], ['Hurlingham', 'Nairobi', -1.2965, 36.7975], ['Upper Hill', 'Nairobi', -1.2985, 36.8165],
    ['Parklands', 'Nairobi', -1.2610, 36.8180], ['South B', 'Nairobi', -1.3105, 36.8370], ['Langata', 'Nairobi', -1.3590, 36.7450],
    ['Karen', 'Nairobi', -1.3195, 36.7075], ['Kasarani', 'Nairobi', -1.2215, 36.8975], ['Embakasi', 'Nairobi', -1.3220, 36.8960],
];
$st = $db->prepare('INSERT INTO areas (area_name, town, latitude, longitude) VALUES (?,?,?,?)');
foreach ($areas as $a) $st->execute($a);
$area = $db->query('SELECT area_name, area_id FROM areas')->fetchAll(PDO::FETCH_KEY_PAIR);

$services = [['Carpenter', 'Furniture, doors, fittings and repairs', 2500], ['Cleaner', 'Home and office cleaning', 1500],
    ['Electrician', 'Wiring, sockets, lighting and appliance installation', 2500], ['House Help', 'Day or live-in domestic work', 1000],
    ['Mason', 'Building, plastering and tiling', 3000], ['Plumber', 'Pipes, taps, tanks and water heaters', 2000]];
$st = $db->prepare('INSERT INTO services (service_name, description, indicative_cost) VALUES (?,?,?)');
foreach ($services as $s) $st->execute($s);
$svc = $db->query('SELECT service_name, service_id FROM services')->fetchAll(PDO::FETCH_KEY_PAIR);

$db->exec("INSERT INTO subscription_plans (plan_name, monthly_fee, request_limit) VALUES ('Basic', 0, 3), ('Premium', 500, NULL)");
$db->exec("INSERT INTO match_weights (factor, weight) VALUES ('distance', 0.30), ('rating', 0.30), ('experience', 0.20), ('qualification', 0.20), ('max_distance', 10)");

$pw = password_hash('Demo@2026', PASSWORD_DEFAULT);
$addUser = $db->prepare('INSERT INTO users (full_name, email, phone, password_hash, role, area_id) VALUES (?,?,?,?,?,?)');
function uid(PDO $db): int { return (int)$db->lastInsertId(); }

$addUser->execute(['System Administrator', 'admin@bluecollar.test', '0700000001', password_hash('Admin@2026', PASSWORD_DEFAULT), 'admin', $area['Upper Hill']]);

$clients = [];
foreach ([['Jane Wambui', 'jane@example.com', '0712345678', 'Kilimani'], ['Ahmed Hassan', 'ahmed@example.com', '0723456789', 'Westlands'],
          ['Ruth Njeri', 'ruth@example.com', '0734567890', 'Lavington'], ['Paul Ochieng', 'paul@example.com', '0745678901', 'Hurlingham']] as [$n, $e, $p, $a]) {
    $addUser->execute([$n, $e, $p, $pw, 'client', $area[$a]]);
    $db->prepare('INSERT INTO clients (user_id) VALUES (?)')->execute([uid($db)]);
    $clients[$e] = uid($db);
}
// Jane: Basic plan; Ahmed: Premium awaiting confirmation; Ruth and Paul: Premium active (used for rating history)
$db->exec("INSERT INTO subscriptions (client_id, plan_id, start_date, end_date, payment_reference, subscription_status) VALUES
  ({$clients['jane@example.com']}, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 MONTH), NULL, 'Active'),
  ({$clients['ahmed@example.com']}, 2, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 MONTH), 'QHT4K8M2PL', 'Pending'),
  ({$clients['ruth@example.com']}, 2, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'QGB7Z2N9XA', 'Active'),
  ({$clients['paul@example.com']}, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 25 DAY), 'QJC3P6R1WE', 'Active')");

// name, email, area, gender, dob, qualification, years, availability, verification, services, past ratings
$providers = [
    ['Peter Otieno', 'peter@example.com', 'Kileleshwa', 'Male', '1990-03-14', 'Diploma', 6, 'Available', 'Verified', ['Plumber'], [5, 5, 5, 5, 4]],
    ['James Mwangi', 'james@example.com', 'Lavington', 'Male', '1994-07-02', 'Certificate', 4, 'Available', 'Verified', ['Plumber'], [4, 4, 5, 4, 4]],
    ['Brian Kiptoo', 'brian@example.com', 'Westlands', 'Male', '1996-11-21', 'Certificate', 3, 'Available', 'Verified', ['Plumber'], [4, 4, 4, 4, 4, 4, 4, 4, 3, 4]],
    ['Kevin Ouma', 'kevin@example.com', 'Hurlingham', 'Male', '1998-01-09', 'Certificate', 2, 'Available', 'Pending', ['Plumber'], []],
    ['Daniel Mutua', 'daniel@example.com', 'Kilimani', 'Male', '1985-05-30', 'Degree', 12, 'Unavailable', 'Verified', ['Plumber', 'Electrician'], [5, 5, 4]],
    ['Samuel Njoroge', 'samuel@example.com', 'Kasarani', 'Male', '1988-09-17', 'Diploma', 9, 'Available', 'Verified', ['Plumber'], [5, 5, 5]],
    ['Grace Wanjiru', 'grace@example.com', 'Upper Hill', 'Female', '1991-04-25', 'Degree', 8, 'Available', 'Verified', ['Electrician'], [5, 5, 4, 5]],
    ['Hassan Ali', 'hassan@example.com', 'South B', 'Male', '1999-12-03', 'Certificate', 1, 'Available', 'Verified', ['Electrician'], []],
    ['Mary Akinyi', 'mary@example.com', 'Kilimani', 'Female', '1986-02-11', 'None', 7, 'Available', 'Verified', ['House Help', 'Cleaner'], [5, 4, 5, 5, 4]],
    ['Faith Chebet', 'faith@example.com', 'Hurlingham', 'Female', '1997-06-19', 'Certificate', 3, 'Available', 'Verified', ['House Help'], [4, 4, 5]],
    ['Esther Nduta', 'esther@example.com', 'Lavington', 'Female', '1972-08-08', 'None', 15, 'Available', 'Verified', ['House Help'], [5, 5, 5, 4]],
    ['Lucy Atieno', 'lucy@example.com', 'Parklands', 'Female', '1993-10-27', 'Certificate', 5, 'Available', 'Verified', ['Cleaner'], [4, 5, 4]],
    ['Joseph Kamau', 'joseph@example.com', 'Langata', 'Male', '1983-12-15', 'Diploma', 14, 'Available', 'Verified', ['Carpenter'], [5, 4, 5, 5]],
    ['John Mutiso', 'john@example.com', 'Embakasi', 'Male', '1987-03-03', 'Certificate', 10, 'Available', 'Verified', ['Mason'], [4, 4, 4]],
];
$historyClients = [$clients['ruth@example.com'], $clients['paul@example.com']];
$day = 40;
foreach ($providers as [$n, $e, $a, $g, $dob, $q, $y, $av, $ver, $svcs, $ratings]) {
    $addUser->execute([$n, $e, '07' . random_int(10000000, 99999999), $pw, 'provider', $area[$a]]);
    $u = uid($db);
    $db->prepare('INSERT INTO providers (user_id, date_of_birth, gender, qualification_level, years_experience, bio, availability_status, verification_status) VALUES (?,?,?,?,?,?,?,?)')
       ->execute([$u, $dob, $g, $q, $y, "$y years of experience as a " . strtolower($svcs[0]) . ". Reliable, punctual and careful with clients' homes.", $av, $ver]);
    $pid = uid($db);
    foreach ($svcs as $s) $db->prepare('INSERT INTO provider_services VALUES (?, ?)')->execute([$pid, $svc[$s]]);
    if ($ver !== 'Pending' || true) {
        $db->prepare("INSERT INTO provider_documents (provider_id, document_type, file_path) VALUES (?, 'CV', 'sample-cv.pdf'), (?, 'Certificate', 'sample-certificate.pdf')")->execute([$pid, $pid]);
    }
    // completed past jobs with ratings, so that averages come from real rating records
    foreach ($ratings as $i => $score) {
        $cid = $historyClients[$i % 2];
        $db->prepare("INSERT INTO service_requests (client_id, service_id, area_id, description, preferred_date, preferred_time, request_status, created_at)
                      VALUES (?, ?, ?, ?, DATE_SUB(CURDATE(), INTERVAL ? DAY), 'Morning', 'Completed', DATE_SUB(NOW(), INTERVAL ? DAY))")
           ->execute([$cid, $svc[$svcs[0]], $area[$a], 'Past ' . strtolower($svcs[0]) . ' job', $day, $day + 1]);
        $rid = uid($db);
        $db->prepare("INSERT INTO assignments (request_id, provider_id, match_score, assignment_status, sent_at, responded_at, completed_at)
                      VALUES (?, ?, 80, 'Completed', DATE_SUB(NOW(), INTERVAL ? DAY), DATE_SUB(NOW(), INTERVAL ? DAY), DATE_SUB(NOW(), INTERVAL ? DAY))")
           ->execute([$rid, $pid, $day + 1, $day + 1, $day]);
        $comments = [5 => 'Excellent work, arrived on time.', 4 => 'Good job, would hire again.', 3 => 'Work done but arrived late.'];
        $db->prepare('INSERT INTO ratings (assignment_id, score, comment, created_at) VALUES (?, ?, ?, DATE_SUB(NOW(), INTERVAL ? DAY))')->execute([uid($db), $score, $comments[$score], $day]);
        $day = $day > 12 ? $day - 1 : 40;
    }
}
$db->exec('UPDATE providers p SET
   avg_rating = COALESCE((SELECT AVG(g.score) FROM ratings g JOIN assignments x ON x.assignment_id = g.assignment_id WHERE x.provider_id = p.provider_id), 0),
   rating_count = (SELECT COUNT(*) FROM ratings g JOIN assignments x ON x.assignment_id = g.assignment_id WHERE x.provider_id = p.provider_id)');

// ---- optional bulk providers for performance testing (NFR1) ----
foreach ($argv as $arg) if (str_starts_with($arg, '--bulk=')) {
    $n = (int)substr($arg, 7);
    $first = ['Peter', 'Mary', 'John', 'Grace', 'James', 'Faith', 'Brian', 'Lucy', 'Kevin', 'Esther', 'Samuel', 'Ann', 'David', 'Mercy', 'Joseph'];
    $last = ['Otieno', 'Wanjiru', 'Mwangi', 'Akinyi', 'Kiptoo', 'Chebet', 'Kamau', 'Atieno', 'Mutua', 'Njeri', 'Ouma', 'Wambui'];
    $quals = ['None', 'Certificate', 'Certificate', 'Diploma', 'Degree'];
    $areaIds = array_values($area); $svcIds = array_values($svc);
    $db->beginTransaction();
    for ($i = 0; $i < $n; $i++) {
        $addUser->execute([$first[array_rand($first)] . ' ' . $last[array_rand($last)], "bulk$i@example.com", '07' . random_int(10000000, 99999999), $pw, 'provider', $areaIds[array_rand($areaIds)]]);
        $u = uid($db);
        $rc = random_int(0, 12);
        $db->prepare("INSERT INTO providers (user_id, date_of_birth, gender, qualification_level, years_experience, availability_status, verification_status, avg_rating, rating_count)
                      VALUES (?, ?, ?, ?, ?, ?, 'Verified', ?, ?)")
           ->execute([$u, sprintf('%d-%02d-15', random_int(1970, 2004), random_int(1, 12)), random_int(0, 1) ? 'Male' : 'Female', $quals[array_rand($quals)],
                      random_int(0, 20), random_int(1, 10) <= 8 ? 'Available' : 'Unavailable', $rc ? round(random_int(25, 50) / 10, 2) : 0, $rc]);
        $pid = uid($db);
        $db->prepare('INSERT INTO provider_services VALUES (?, ?)')->execute([$pid, $svcIds[array_rand($svcIds)]]);
    }
    $db->commit();
    echo "Added $n bulk providers.\n";
}
echo "Seed complete.\n";
