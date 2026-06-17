<?php
header("Content-Type: application/json");
require_once '../api/db.php';

$data = json_decode(file_get_contents("php://input"), true);
$doctorId = isset($data['id']) ? (int)$data['id'] : 0;
$status = isset($data['status']) ? $data['status'] : '';

if (!$doctorId || !$status) {
    echo json_encode(["status" => "error", "message" => "Invalid ID or status"]);
    exit;
}

try {
    $stmt = $db->prepare("UPDATE doctors SET status=:status WHERE id=:id");
    $stmt->bindValue(':status', $status, SQLITE3_TEXT);
    $stmt->bindValue(':id', $doctorId, SQLITE3_INTEGER);
    
    if ($stmt->execute()) {
        echo json_encode([
            "status" => "success",
            "message" => "Doctor status updated to " . $status
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Failed to update doctor status"
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>
