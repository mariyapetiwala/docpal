<?php
require_once 'db.php';

$data = json_decode(file_get_contents("php://input"), true);
$appointmentId = isset($data['appointment_id']) ? (int)$data['appointment_id'] : 0;
$patientId     = isset($data['patient_id'])     ? (int)$data['patient_id']     : 0;
$doctorId      = isset($data['doctor_id'])      ? (int)$data['doctor_id']      : 0;
$sender        = isset($data['sender'])         ? trim($data['sender'])        : '';
$message       = isset($data['message'])        ? trim($data['message'])       : '';

if ($appointmentId <= 0 || !$patientId || !$doctorId || empty($sender) || empty($message)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing required fields."]);
    exit;
}

try {
    // Save to consultation_messages
    $stmt = $db->prepare("
        INSERT INTO consultation_messages (appointment_id, patient_id, doctor_id, sender, message)
        VALUES (:appointment_id, :patient_id, :doctor_id, :sender, :message)
    ");
    $stmt->bindValue(':appointment_id', $appointmentId, SQLITE3_INTEGER);
    $stmt->bindValue(':patient_id',     $patientId,     SQLITE3_INTEGER);
    $stmt->bindValue(':doctor_id',      $doctorId,      SQLITE3_INTEGER);
    $stmt->bindValue(':sender',          $sender,          SQLITE3_TEXT);
    $stmt->bindValue(':message',         $message,         SQLITE3_TEXT);
    $stmt->execute();

    echo json_encode([
        "status"    => "success",
        "message_id" => $db->lastInsertRowID()
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
?>
