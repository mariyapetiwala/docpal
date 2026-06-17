<?php
require_once 'db.php';

$data = json_decode(file_get_contents("php://input"), true);
$appointmentId = isset($data['appointment_id']) ? (int)$data['appointment_id'] : 0;
$paymentId     = isset($data['payment_id'])     ? trim($data['payment_id'])   : '';

if ($appointmentId <= 0 || empty($paymentId)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Appointment ID and Payment ID are required."]);
    exit;
}

try {
    $stmt = $db->prepare("UPDATE appointments SET payment_status = 'paid', payment_id = :payId WHERE id = :id");
    $stmt->bindValue(':payId', $paymentId,     SQLITE3_TEXT);
    $stmt->bindValue(':id',    $appointmentId, SQLITE3_INTEGER);
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "Payment status updated to paid."]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
?>
