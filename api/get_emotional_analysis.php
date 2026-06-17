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
    $currStart = date('Y-m-d', strtotime('-6 days'));  // Last 7 days including today
    $prevStart = date('Y-m-d', strtotime('-13 days')); // 7 days before that
    $prevEnd   = date('Y-m-d', strtotime('-7 days'));

    // --- Current week scores ---
    $stmt = $db->prepare(
        "SELECT score, date FROM emotional_health
         WHERE userId = :userId AND date >= :start AND date <= :end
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

    // --- Previous week scores ---
    $stmt2 = $db->prepare(
        "SELECT score, date FROM emotional_health
         WHERE userId = :userId AND date >= :start AND date <= :end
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

    // --- Calculate averages ---
    $currentAvg  = count($currentEntries)  > 0
        ? round(array_sum(array_column($currentEntries,  'score')) / count($currentEntries),  1)
        : null;
    $previousAvg = count($previousEntries) > 0
        ? round(array_sum(array_column($previousEntries, 'score')) / count($previousEntries), 1)
        : null;

    // --- Trend analysis ---
    $trend   = 'no_data';
    $trendMsg = "No previous data to compare. Keep completing assessments!";

    if ($currentAvg !== null && $previousAvg !== null) {
        if ($currentAvg > $previousAvg) {
            $trend    = 'improving';
            $trendMsg = "Your emotional health is improving. Keep it up!";
        } elseif ($currentAvg < $previousAvg) {
            $trend    = 'declining';
            $trendMsg = "Your emotional health has declined. Take care.";
        } else {
            $trend    = 'stable';
            $trendMsg = "Your emotional health is stable.";
        }
    } elseif ($currentAvg !== null) {
        $trend    = 'first_week';
        $trendMsg = "Good start! Complete more assessments next week to see your trend.";
    }

    // --- Score band feedback ---
    $scoreToRate = $currentAvg ?? 0;
    if ($currentAvg === null) {
        $bandMsg   = "No assessments this week yet.";
        $bandLevel = 'none';
    } elseif ($currentAvg >= 80) {
        $bandMsg   = "Excellent emotional health.";
        $bandLevel = 'excellent';
    } elseif ($currentAvg >= 50) {
        $bandMsg   = "Moderate condition. Try more self-care activities.";
        $bandLevel = 'moderate';
    } else {
        $bandMsg   = "Low emotional health. Consider seeking support.";
        $bandLevel = 'low';
    }

    echo json_encode([
        "status"          => "success",
        "currentAvg"      => $currentAvg,
        "previousAvg"     => $previousAvg,
        "currentEntries"  => $currentEntries,
        "previousEntries" => $previousEntries,
        "trend"           => $trend,
        "trendMessage"    => $trendMsg,
        "bandLevel"       => $bandLevel,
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
