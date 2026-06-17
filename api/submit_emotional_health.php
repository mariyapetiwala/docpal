<?php
require_once 'db.php';

$data   = json_decode(file_get_contents("php://input"), true);
$userId = isset($data['userId']) ? (int)$data['userId'] : 0;

if (!$userId) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "userId is required."]);
    exit;
}

$q1  = isset($data['q1'])  ? (int)$data['q1']  : 0;
$q2  = isset($data['q2'])  ? (int)$data['q2']  : 0;
$q3  = isset($data['q3'])  ? (int)$data['q3']  : 0;
$q4  = isset($data['q4'])  ? (int)$data['q4']  : 0;
$q5  = isset($data['q5'])  ? (int)$data['q5']  : 0;
$q6  = isset($data['q6'])  ? (int)$data['q6']  : 0;
$q7  = isset($data['q7'])  ? (int)$data['q7']  : 0;
$q8  = isset($data['q8'])  ? (int)$data['q8']  : 0;
$q9  = isset($data['q9'])  ? (int)$data['q9']  : 0;
$q10 = isset($data['q10']) ? (int)$data['q10'] : 0;

// Calculate score as percentage (max 50 points = 10 questions × max 5 per question)
$rawTotal = $q1 + $q2 + $q3 + $q4 + $q5 + $q6 + $q7 + $q8 + $q9 + $q10;
$score    = round(($rawTotal / 50) * 100, 1);
$date     = date('Y-m-d'); // Store today's date

try {
    $stmt = $db->prepare(
        "INSERT INTO emotional_health (userId, q1, q2, q3, q4, q5, q6, q7, q8, q9, q10, score, date)
         VALUES (:userId, :q1, :q2, :q3, :q4, :q5, :q6, :q7, :q8, :q9, :q10, :score, :date)"
    );
    $stmt->bindValue(':userId', $userId, SQLITE3_INTEGER);
    $stmt->bindValue(':q1',  $q1,  SQLITE3_INTEGER);
    $stmt->bindValue(':q2',  $q2,  SQLITE3_INTEGER);
    $stmt->bindValue(':q3',  $q3,  SQLITE3_INTEGER);
    $stmt->bindValue(':q4',  $q4,  SQLITE3_INTEGER);
    $stmt->bindValue(':q5',  $q5,  SQLITE3_INTEGER);
    $stmt->bindValue(':q6',  $q6,  SQLITE3_INTEGER);
    $stmt->bindValue(':q7',  $q7,  SQLITE3_INTEGER);
    $stmt->bindValue(':q8',  $q8,  SQLITE3_INTEGER);
    $stmt->bindValue(':q9',  $q9,  SQLITE3_INTEGER);
    $stmt->bindValue(':q10', $q10, SQLITE3_INTEGER);
    $stmt->bindValue(':score', $score, SQLITE3_FLOAT);
    $stmt->bindValue(':date',  $date,  SQLITE3_TEXT);
    $stmt->execute();

    echo json_encode([
        "status"  => "success",
        "message" => "Assessment submitted successfully.",
        "score"   => $score,
        "date"    => $date
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
