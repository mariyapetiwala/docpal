<?php
require_once 'db.php';

$userId = isset($_GET['userId']) ? (int)$_GET['userId'] : 0;

if (!$userId) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "userId is required."]);
    exit;
}

try {
    $stmt = $db->prepare("SELECT id, name, phone FROM sos_contacts WHERE userId = :userId LIMIT 3");
    $stmt->bindValue(':userId', $userId, SQLITE3_INTEGER);
    $result = $stmt->execute();

    $contacts = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $contacts[] = $row;
    }

    echo json_encode(["status" => "success", "contacts" => $contacts]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
