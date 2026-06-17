<?php
require_once 'db.php';

$data   = json_decode(file_get_contents("php://input"), true);
$userId = isset($data['userId']) ? (int)$data['userId'] : 0;
$contacts = isset($data['contacts']) ? $data['contacts'] : [];

if (!$userId) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "userId is required."]);
    exit;
}

if (empty($contacts) || !is_array($contacts)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "At least 1 contact is required."]);
    exit;
}

if (count($contacts) > 3) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Maximum 3 contacts allowed."]);
    exit;
}

try {
    // Delete existing contacts for this user (full replace)
    $del = $db->prepare("DELETE FROM sos_contacts WHERE userId = :userId");
    $del->bindValue(':userId', $userId, SQLITE3_INTEGER);
    $del->execute();

    // Insert new contacts
    foreach ($contacts as $c) {
        $name  = isset($c['name'])  ? trim($c['name'])  : '';
        $phone = isset($c['phone']) ? trim($c['phone']) : '';

        if (empty($name) || empty($phone)) continue;

        $stmt = $db->prepare("INSERT INTO sos_contacts (userId, name, phone) VALUES (:userId, :name, :phone)");
        $stmt->bindValue(':userId', $userId, SQLITE3_INTEGER);
        $stmt->bindValue(':name',   $name,   SQLITE3_TEXT);
        $stmt->bindValue(':phone',  $phone,  SQLITE3_TEXT);
        $stmt->execute();
    }

    echo json_encode(["status" => "success", "message" => "Emergency contacts saved successfully."]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
