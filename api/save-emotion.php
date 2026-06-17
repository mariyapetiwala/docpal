<?php
require_once 'db.php';

$data   = json_decode(file_get_contents("php://input"), true);
$userId = isset($data['userId']) ? (int)$data['userId'] : 0;
$score  = isset($data['score'])  ? (float)$data['score']  : -1;
$date   = isset($data['date'])   ? trim($data['date'])    : date('Y-m-d');

if (!$userId || $score < 0 || $score > 100) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Valid userId and score (0–100) are required."]);
    exit;
}

try {
    // Insert a lightweight record — only score + date (no question breakdown needed here)
    $stmt = $db->prepare(
        "INSERT INTO emotional_health (userId, q1, q2, q3, q4, q5, q6, q7, q8, q9, q10, score, date)
         VALUES (:userId, 0,0,0,0,0,0,0,0,0,0, :score, :date)"
    );
    $stmt->bindValue(':userId', $userId, SQLITE3_INTEGER);
    $stmt->bindValue(':score',  $score,  SQLITE3_FLOAT);
    $stmt->bindValue(':date',   $date,   SQLITE3_TEXT);
    $stmt->execute();

    echo json_encode([
        "status"  => "success",
        "message" => "Score saved successfully.",
        "score"   => $score,
        "date"    => $date
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
