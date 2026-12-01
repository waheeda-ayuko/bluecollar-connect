<?php
declare(strict_types=1);

/**
 * Matching module (FR5). Stage 1 filters out providers who cannot do the job;
 * Stage 2 ranks the rest with the weighted score defined in Section 4.3.2.
 */
final class MatchingService
{
    public const QUAL_SCALE = ['None' => 0.25, 'Certificate' => 0.50, 'Diploma' => 0.75, 'Degree' => 1.00];
    public const NEUTRAL_RATING = 3.0;     // used until a provider has MIN_RATINGS ratings
    public const MIN_RATINGS = 3;
    public const EXPERIENCE_CAP = 5;       // years

    public function __construct(private PDO $db) {}

    /** Great-circle distance in km between two points (haversine formula). */
    public static function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return 2 * $r * asin(min(1.0, sqrt($a)));
    }

    public static function effectiveRating(float $avg, int $count): float
    {
        return $count >= self::MIN_RATINGS ? $avg : self::NEUTRAL_RATING;
    }

    /** Current weights, scaled so the four factor weights add up to 1. */
    public function weights(): array
    {
        $rows = $this->db->query('SELECT factor, weight FROM match_weights')->fetchAll(PDO::FETCH_KEY_PAIR);
        $w = ['distance' => 0.30, 'rating' => 0.30, 'experience' => 0.20, 'qualification' => 0.20];
        foreach ($w as $k => $v) if (isset($rows[$k])) $w[$k] = (float)$rows[$k];
        $sum = array_sum($w) ?: 1.0;
        foreach ($w as $k => $v) $w[$k] = $v / $sum;
        $w['max_distance'] = isset($rows['max_distance']) ? (float)$rows['max_distance'] : 10.0;
        return $w;
    }

    /**
     * Score 0-100 for one provider. Returns the score and the scaled factors so the
     * client can see why the provider was matched.
     */
    public static function computeScore(float $distanceKm, float $rating, int $years, string $qualification, array $w): array
    {
        $D = max(0.0, 1 - $distanceKm / $w['max_distance']);
        $R = $rating / 5;
        $E = min($years, self::EXPERIENCE_CAP) / self::EXPERIENCE_CAP;
        $Q = self::QUAL_SCALE[$qualification] ?? 0.25;
        $score = 100 * ($w['distance'] * $D + $w['rating'] * $R + $w['experience'] * $E + $w['qualification'] * $Q);
        return ['score' => round($score, 2), 'D' => $D, 'R' => $R, 'E' => $E, 'Q' => $Q];
    }

    /** Eligible providers for a service request, ranked best first. */
    public function findMatches(array $request): array
    {
        $w = $this->weights();
        $sql = 'SELECT p.provider_id, p.user_id, u.full_name, p.gender, p.date_of_birth, p.qualification_level,
                       p.years_experience, p.avg_rating, p.rating_count, a.area_name, a.latitude, a.longitude
                FROM providers p
                JOIN users u ON u.user_id = p.user_id AND u.account_status = \'active\'
                JOIN provider_services ps ON ps.provider_id = p.provider_id AND ps.service_id = :service
                JOIN areas a ON a.area_id = u.area_id
                WHERE p.verification_status = \'Verified\' AND p.availability_status = \'Available\'
                  AND NOT EXISTS (SELECT 1 FROM assignments x JOIN service_requests r ON r.request_id = x.request_id
                                  WHERE x.provider_id = p.provider_id AND x.assignment_status = \'Accepted\'
                                    AND r.preferred_date = :date)
                  AND NOT EXISTS (SELECT 1 FROM assignments y WHERE y.provider_id = p.provider_id AND y.request_id = :rid)';
        $params = [':service' => $request['service_id'], ':date' => $request['preferred_date'], ':rid' => $request['request_id'] ?? 0];
        $qualOrder = array_keys(self::QUAL_SCALE);
        if (!empty($request['min_qualification'])) {
            $allowed = array_slice($qualOrder, array_search($request['min_qualification'], $qualOrder, true));
            $in = [];
            foreach ($allowed as $i => $q) { $in[] = ":q$i"; $params[":q$i"] = $q; }
            $sql .= ' AND p.qualification_level IN (' . implode(',', $in) . ')';
        }
        if ($request['min_experience'] !== null && $request['min_experience'] !== '') { $sql .= ' AND p.years_experience >= :minexp'; $params[':minexp'] = (int)$request['min_experience']; }
        if (!empty($request['preferred_gender'])) { $sql .= ' AND p.gender = :gender'; $params[':gender'] = $request['preferred_gender']; }
        if (!empty($request['min_age'])) { $sql .= ' AND TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE()) >= :minage'; $params[':minage'] = (int)$request['min_age']; }
        if (!empty($request['max_age'])) { $sql .= ' AND TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE()) <= :maxage'; $params[':maxage'] = (int)$request['max_age']; }

        $st = $this->db->prepare($sql);
        $st->execute($params);

        $area = $this->db->prepare('SELECT latitude, longitude FROM areas WHERE area_id = ?');
        $area->execute([$request['area_id']]);
        $origin = $area->fetch();

        $out = [];
        foreach ($st as $p) {
            $d = self::haversineKm((float)$origin['latitude'], (float)$origin['longitude'], (float)$p['latitude'], (float)$p['longitude']);
            if ($d > $w['max_distance']) continue;
            $rating = self::effectiveRating((float)$p['avg_rating'], (int)$p['rating_count']);
            if (!empty($request['min_rating']) && $rating < (float)$request['min_rating']) continue;
            $s = self::computeScore($d, $rating, (int)$p['years_experience'], $p['qualification_level'], $w);
            $out[] = $p + ['distance_km' => round($d, 1), 'effective_rating' => $rating] + $s;
        }
        usort($out, fn($a, $b) => [$b['score'], $b['rating_count'], $a['distance_km']] <=> [$a['score'], $a['rating_count'], $b['distance_km']]);
        return $out;
    }
}
