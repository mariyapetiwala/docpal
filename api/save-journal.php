<?php
require_once 'db.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$userId = isset($data['userId']) ? (int)$data['userId'] : 0;
$note   = isset($data['note']) ? trim($data['note']) : '';

if (!$userId || !$note) {
    echo json_encode(["status" => "error", "message" => "userId and note are required."]);
    exit;
}

try {
    $date = date('Y-m-d');
    $stmt = $db->prepare("INSERT INTO emotional_journal (userId, note, date) VALUES (:userId, :note, :date)");
    $stmt->bindValue(':userId', $userId, SQLITE3_INTEGER);
    $stmt->bindValue(':note',   $note,   SQLITE3_TEXT);
    $stmt->bindValue(':date',   $date,   SQLITE3_TEXT);
    
    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Journal entry saved."]);
    } else {
        throw new Exception("Failed to save journal entry.");
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
