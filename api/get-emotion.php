<?php
require_once 'db.php';

$userId = isset($_GET['userId']) ? (int)$_GET['userId'] : 0;

if (!$userId) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "userId is required."]);
    exit;
}

try {
    $today     = date('Y-m-d');
    $currStart = date('Y-m-d', strtotime('-6 days'));
    $prevStart = date('Y-m-d', strtotime('-13 days'));
    $prevEnd   = date('Y-m-d', strtotime('-7 days'));

    // Current week (last 7 days)
    $stmt = $db->prepare(
        "SELECT score, date FROM emotional_health
         WHERE userId = :userId AND date >= :start AND date <= :end AND score > 0
         ORDER BY date ASC"
    );
    $stmt->bindValue(':userId', $userId, SQLITE3_INTEGER);
    $stmt->bindValue(':start',  $currStart, SQLITE3_TEXT);
    $stmt->bindValue(':end',    $today,     SQLITE3_TEXT);
    $res = $stmt->execute();

    $currentEntries = [];
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
        $currentEntries[] = ["date" => $row['date'], "score" => (float)$row['score']];
    }

    // Previous week
    $stmt2 = $db->prepare(
        "SELECT score, date FROM emotional_health
         WHERE userId = :userId AND date >= :start AND date <= :end AND score > 0
         ORDER BY date ASC"
    );
    $stmt2->bindValue(':userId', $userId, SQLITE3_INTEGER);
    $stmt2->bindValue(':start',  $prevStart, SQLITE3_TEXT);
    $stmt2->bindValue(':end',    $prevEnd,   SQLITE3_TEXT);
    $res2 = $stmt2->execute();

    $previousEntries = [];
    while ($row = $res2->fetchArray(SQLITE3_ASSOC)) {
        $previousEntries[] = ["date" => $row['date'], "score" => (float)$row['score']];
    }

    // Today's latest score
    $todayStmt = $db->prepare(
        "SELECT score FROM emotional_health
         WHERE userId = :userId AND date = :today AND score > 0
         ORDER BY id DESC LIMIT 1"
    );
    $todayStmt->bindValue(':userId', $userId, SQLITE3_INTEGER);
    $todayStmt->bindValue(':today',  $today,  SQLITE3_TEXT);
    $todayRes  = $todayStmt->execute();
    $todayRow  = $todayRes->fetchArray(SQLITE3_ASSOC);
    $todayScore = $todayRow ? (float)$todayRow['score'] : null;

    // Averages
    $currentAvg = count($currentEntries) > 0
        ? round(array_sum(array_column($currentEntries, 'score')) / count($currentEntries), 1)
        : null;
    $previousAvg = count($previousEntries) > 0
        ? round(array_sum(array_column($previousEntries, 'score')) / count($previousEntries), 1)
        : null;

    // Trend
    if ($currentAvg !== null && $previousAvg !== null) {
        if ($currentAvg > $previousAvg)      { $trend = 'improving'; $trendMsg = "Your emotional health is improving. Keep it up!"; }
        elseif ($currentAvg < $previousAvg)  { $trend = 'declining';  $trendMsg = "Your emotional health is declining. Take care."; }
        else                                  { $trend = 'stable';    $trendMsg = "Your emotional health is stable."; }
    } elseif ($currentAvg !== null) {
        $trend = 'first_week'; $trendMsg = "Good start! Keep tracking to see your weekly trend.";
    } else {
        $trend = 'no_data'; $trendMsg = "No data yet. Complete the assessment to begin tracking.";
    }

    // Band
    $ref = $currentAvg ?? $todayScore ?? 0;
    if ($currentAvg === null && $todayScore === null) {
        $band = 'none'; $bandMsg = "Complete your first assessment to see your health status.";
    } elseif ($ref >= 80) {
        $band = 'good';     $bandMsg = "Excellent! Your emotional health is in great shape. Keep it up!";
    } elseif ($ref >= 50) {
        $band = 'moderate'; $bandMsg = "Moderate condition. Maintain balance with self-care activities.";
    } else {
        $band = 'low';      $bandMsg = "Low score. Consider rest, relaxation, or speaking to a professional.";
    }

    echo json_encode([
        "status"          => "success",
        "todayScore"      => $todayScore,
        "currentAvg"      => $currentAvg,
        "previousAvg"     => $previousAvg,
        "currentEntries"  => $currentEntries,
        "previousEntries" => $previousEntries,
        "trend"           => $trend,
        "trendMessage"    => $trendMsg,
        "band"            => $band,
        "bandMessage"     => $bandMsg,
        "dateRange"       => [
            "currentWeek"  => ["from" => $currStart, "to" => $today],
            "previousWeek" => ["from" => $prevStart, "to" => $prevEnd]
        ]
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
