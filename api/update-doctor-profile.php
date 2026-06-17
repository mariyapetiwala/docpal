<?php
require_once 'db.php';

$data = json_decode(file_get_contents("php://input"), true);
$doctorId = isset($data['doctor_id']) ? (int)$data['doctor_id'] : 0;
$upiId    = isset($data['upi_id'])    ? trim($data['upi_id'])  : '';

if ($doctorId <= 0 || empty($upiId)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Doctor ID and UPI ID are required."]);
    exit;
}

try {
    $stmt = $db->prepare("UPDATE doctors SET upi_id = :upi WHERE id = :id");
    $stmt->bindValue(':upi', $upiId,    SQLITE3_TEXT);
    $stmt->bindValue(':id',  $doctorId, SQLITE3_INTEGER);
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "UPI ID updated successfully."]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
?>
