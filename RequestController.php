<?php
declare(strict_types=1);

/** Subscription rules (FR2). */
final class SubscriptionService
{
    public function __construct(private PDO $db) {}

    public function current(int $clientId): ?array
    {
        $st = $this->db->prepare('SELECT s.*, p.plan_name, p.request_limit, p.monthly_fee FROM subscriptions s
            JOIN subscription_plans p ON p.plan_id = s.plan_id
            WHERE s.client_id = ? AND s.subscription_status = \'Active\' AND CURDATE() BETWEEN s.start_date AND s.end_date
            ORDER BY s.end_date DESC LIMIT 1');
        $st->execute([$clientId]);
        return $st->fetch() ?: null;
    }

    /** Requests the client may still make in the current plan period; null = unlimited, 0 = none. */
    public function requestsRemaining(int $clientId): ?int
    {
        $sub = $this->current($clientId);
        if (!$sub) return 0;
        if ($sub['request_limit'] === null) return null;
        $st = $this->db->prepare('SELECT COUNT(*) FROM service_requests WHERE client_id = ? AND DATE(created_at) >= ?');
        $st->execute([$clientId, $sub['start_date']]);
        return max(0, (int)$sub['request_limit'] - (int)$st->fetchColumn());
    }

    public function choose(int $clientId, int $planId, ?string $mpesaCode): string
    {
        $plan = $this->db->prepare('SELECT * FROM subscription_plans WHERE plan_id = ?');
        $plan->execute([$planId]);
        $p = $plan->fetch();
        if (!$p) throw new InvalidArgumentException('Unknown plan.');
        $free = (float)$p['monthly_fee'] == 0.0;
        if (!$free && !preg_match('/^[A-Z0-9]{10}$/', (string)$mpesaCode)) {
            throw new InvalidArgumentException('Enter the 10-character M-PESA transaction code, for example QHT4K8M2PL.');
        }
        $status = $free ? 'Active' : 'Pending';
        $st = $this->db->prepare('INSERT INTO subscriptions (client_id, plan_id, start_date, end_date, payment_reference, subscription_status)
                                  VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 MONTH), ?, ?)');
        $st->execute([$clientId, $planId, $free ? null : $mpesaCode, $status]);
        return $status;
    }
}

/** Job request management (FR4, FR6): requests, assignments, status changes and ratings. */
final class RequestController
{
    public function __construct(private PDO $db) {}

    public function submitRequest(int $clientId, array $in): int
    {
        $subs = new SubscriptionService($this->db);
        if ($subs->requestsRemaining($clientId) === 0) {
            throw new DomainException('You need an active subscription plan with requests remaining before you can request a service.');
        }
        $errors = [];
        if (empty($in['service_id'])) $errors[] = 'Choose a service.';
        if (empty($in['area_id'])) $errors[] = 'Choose your area.';
        if (mb_strlen(trim($in['description'] ?? '')) < 10) $errors[] = 'Describe the job in at least 10 characters.';
        $date = DateTime::createFromFormat('Y-m-d', $in['preferred_date'] ?? '');
        if (!$date || $date->format('Y-m-d') < date('Y-m-d')) $errors[] = 'Choose a preferred date from today onwards.';
        if (!in_array($in['preferred_time'] ?? '', ['Morning', 'Afternoon', 'Evening'], true)) $errors[] = 'Choose a preferred time.';
        if (!empty($in['min_age']) && !empty($in['max_age']) && (int)$in['min_age'] > (int)$in['max_age']) $errors[] = 'The minimum age cannot be above the maximum age.';
        if (!empty($in['min_rating']) && ((float)$in['min_rating'] < 1 || (float)$in['min_rating'] > 5)) $errors[] = 'Minimum rating must be between 1 and 5.';
        if ($errors) throw new InvalidArgumentException(implode(' ', $errors));

        $st = $this->db->prepare('INSERT INTO service_requests (client_id, service_id, area_id, description, photo_path, preferred_date, preferred_time,
              min_qualification, min_experience, preferred_gender, min_age, max_age, min_rating)
              VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $st->execute([$clientId, (int)$in['service_id'], (int)$in['area_id'], trim($in['description']), $in['photo_path'] ?? null,
            $in['preferred_date'], $in['preferred_time'], $in['min_qualification'] ?: null,
            ($in['min_experience'] ?? '') === '' ? null : (int)$in['min_experience'], $in['preferred_gender'] ?: null,
            $in['min_age'] ?: null, $in['max_age'] ?: null, $in['min_rating'] ?: null]);
        return (int)$this->db->lastInsertId();
    }

    public function getRequest(int $requestId, ?int $clientId = null): ?array
    {
        $st = $this->db->prepare('SELECT r.*, s.service_name, a.area_name FROM service_requests r
            JOIN services s ON s.service_id = r.service_id JOIN areas a ON a.area_id = r.area_id WHERE r.request_id = ?'
            . ($clientId ? ' AND r.client_id = ?' : ''));
        $st->execute($clientId ? [$requestId, $clientId] : [$requestId]);
        return $st->fetch() ?: null;
    }

    /** Send a request to a matched provider in one transaction (NFR4). */
    public function sendRequest(int $clientId, int $requestId, int $providerId): int
    {
        $req = $this->getRequest($requestId, $clientId);
        if (!$req || $req['request_status'] !== 'Open') throw new DomainException('This request cannot be sent.');
        $matches = (new MatchingService($this->db))->findMatches($req);
        $match = null;
        foreach ($matches as $m) if ((int)$m['provider_id'] === $providerId) $match = $m;
        if (!$match) throw new DomainException('That provider is no longer available for this request.');

        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO assignments (request_id, provider_id, match_score) VALUES (?, ?, ?)')
                ->execute([$requestId, $providerId, $match['score']]);
            $aid = (int)$this->db->lastInsertId();
            $this->db->prepare('UPDATE service_requests SET request_status = \'Assigned\' WHERE request_id = ?')->execute([$requestId]);
            $this->db->commit();
        } catch (Throwable $t) {
            $this->db->rollBack();
            throw $t;
        }
        NotificationService::notify((int)$match['user_id'], "New job request #$requestId: {$req['service_name']} in {$req['area_name']} on {$req['preferred_date']}.", 'provider_dashboard.php');
        return $aid;
    }

    private function assignmentForProvider(int $assignmentId, int $providerId): array
    {
        $st = $this->db->prepare('SELECT x.*, r.client_id, r.request_id, c.user_id AS client_user_id, s.service_name
            FROM assignments x JOIN service_requests r ON r.request_id = x.request_id
            JOIN clients c ON c.client_id = r.client_id JOIN services s ON s.service_id = r.service_id
            WHERE x.assignment_id = ? AND x.provider_id = ?');
        $st->execute([$assignmentId, $providerId]);
        $a = $st->fetch();
        if (!$a) throw new DomainException('Job not found.');
        return $a;
    }

    public function respond(int $providerId, int $assignmentId, bool $accept): void
    {
        $a = $this->assignmentForProvider($assignmentId, $providerId);
        if ($a['assignment_status'] !== 'Pending') throw new DomainException('This request has already been answered.');
        $this->db->beginTransaction();
        $this->db->prepare('UPDATE assignments SET assignment_status = ?, responded_at = NOW() WHERE assignment_id = ?')
            ->execute([$accept ? 'Accepted' : 'Rejected', $assignmentId]);
        if (!$accept) {   // request returns to Open so the client can choose another provider
            $this->db->prepare('UPDATE service_requests SET request_status = \'Open\' WHERE request_id = ?')->execute([$a['request_id']]);
        }
        $this->db->commit();
        NotificationService::notify((int)$a['client_user_id'], $accept
            ? "Your request #{$a['request_id']} ({$a['service_name']}) was accepted."
            : "Your request #{$a['request_id']} ({$a['service_name']}) was declined. You can choose another provider.", 'my_requests.php');
    }

    public function complete(int $providerId, int $assignmentId): void
    {
        $a = $this->assignmentForProvider($assignmentId, $providerId);
        if ($a['assignment_status'] !== 'Accepted') throw new DomainException('Only accepted jobs can be completed.');
        $this->db->beginTransaction();
        $this->db->prepare('UPDATE assignments SET assignment_status = \'Completed\', completed_at = NOW() WHERE assignment_id = ?')->execute([$assignmentId]);
        $this->db->prepare('UPDATE service_requests SET request_status = \'Completed\' WHERE request_id = ?')->execute([$a['request_id']]);
        $this->db->commit();
        NotificationService::notify((int)$a['client_user_id'], "Request #{$a['request_id']} has been marked completed. Please rate the provider.", 'my_requests.php');
    }

    public function cancel(int $clientId, int $requestId): void
    {
        $req = $this->getRequest($requestId, $clientId);
        if (!$req || !in_array($req['request_status'], ['Open', 'Assigned'], true)) throw new DomainException('This request cannot be cancelled.');
        $st = $this->db->prepare('SELECT assignment_id, provider_id, assignment_status FROM assignments WHERE request_id = ? AND assignment_status IN (\'Pending\',\'Accepted\')');
        $st->execute([$requestId]);
        $active = $st->fetch();
        if ($active && $active['assignment_status'] === 'Accepted') throw new DomainException('An accepted request cannot be cancelled online.');
        $this->db->beginTransaction();
        $this->db->prepare('UPDATE service_requests SET request_status = \'Cancelled\' WHERE request_id = ?')->execute([$requestId]);
        if ($active) $this->db->prepare('UPDATE assignments SET assignment_status = \'Rejected\', responded_at = NOW() WHERE assignment_id = ?')->execute([$active['assignment_id']]);
        $this->db->commit();
    }

    /** Rating and feedback module: save rating and update the provider average. */
    public function rate(int $clientId, int $assignmentId, int $score, string $comment): void
    {
        if ($score < 1 || $score > 5) throw new InvalidArgumentException('Choose between 1 and 5 stars.');
        $st = $this->db->prepare('SELECT x.provider_id, x.assignment_status FROM assignments x JOIN service_requests r ON r.request_id = x.request_id
                                  WHERE x.assignment_id = ? AND r.client_id = ?');
        $st->execute([$assignmentId, $clientId]);
        $a = $st->fetch();
        if (!$a || $a['assignment_status'] !== 'Completed') throw new DomainException('Only completed jobs can be rated.');
        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO ratings (assignment_id, score, comment) VALUES (?, ?, ?)')->execute([$assignmentId, $score, trim($comment) ?: null]);
        } catch (PDOException $ex) {
            $this->db->rollBack();
            throw new DomainException('This job has already been rated.');
        }
        $this->db->prepare('UPDATE providers p SET
              avg_rating = (SELECT AVG(g.score) FROM ratings g JOIN assignments y ON y.assignment_id = g.assignment_id WHERE y.provider_id = p.provider_id),
              rating_count = (SELECT COUNT(*) FROM ratings g JOIN assignments y ON y.assignment_id = g.assignment_id WHERE y.provider_id = p.provider_id)
            WHERE p.provider_id = ?')->execute([$a['provider_id']]);
        $this->db->commit();
    }
}
