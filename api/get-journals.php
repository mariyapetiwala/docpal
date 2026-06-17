<?php
require_once 'db.php';

header('Content-Type: application/json');

$userId = isset($_GET['userId']) ? (int)$_GET['userId'] : 0;

if (!$userId) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "userId is required."]);
    exit;
}

try {
    $stmt = $db->prepare("SELECT id, userId, note, date FROM emotional_journal WHERE userId = :userId ORDER BY id DESC LIMIT 5");
    $stmt->bindValue(':userId', $userId, SQLITE3_INTEGER);
    $res = $stmt->execute();

    $entries = [];
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
        $entries[] = $row;
    }

    echo json_encode(["status" => "success", "entries" => $entries]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
