<?php
require_once 'db.php';

// Validate input
$data = json_decode(file_get_contents("php://input"), true);
$appointmentId = isset($data['appointment_id']) ? (int)$data['appointment_id'] : (isset($data['appointmentId']) ? (int)$data['appointmentId'] : 0);
$status        = isset($data['status']) ? trim($data['status']) : '';
$reason        = isset($data['reason']) ? trim($data['reason']) : '';
$rescheduleDate = isset($data['reschedule_date']) ? trim($data['reschedule_date']) : '';
$rescheduleTime = isset($data['reschedule_time']) ? trim($data['reschedule_time']) : '';

if ($appointmentId <= 0 || empty($status)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Appointment ID and status are required."]);
    exit;
}

// Validation: If accepting, doctor must have a UPI ID
if ($status === 'accepted') {
    try {
        $checkStmt = $db->prepare("
            SELECT d.upi_id 
            FROM appointments a 
            JOIN doctors d ON a.doctorId = d.id 
            WHERE a.id = :id
        ");
        $checkStmt->bindValue(':id', $appointmentId, SQLITE3_INTEGER);
        $checkRes = $checkStmt->execute();
        $row = $checkRes->fetchArray(SQLITE3_ASSOC);
        
        if (!$row || empty($row['upi_id'])) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Please add your UPI ID in Profile Settings before confirming appointments."]);
            exit;
        }
    } catch (Throwable $e) {}
}

try {
    // Update the appointment
    $stmt = $db->prepare("
        UPDATE appointments 
        SET status = :status, 
            reason = :reason, 
            reschedule_date = :res_date, 
            reschedule_time = :res_time
        WHERE id = :appointmentId
    ");
    $stmt->bindValue(':status', $status, SQLITE3_TEXT);
    $stmt->bindValue(':reason', $reason, SQLITE3_TEXT);
    $stmt->bindValue(':res_date', $rescheduleDate, SQLITE3_TEXT);
    $stmt->bindValue(':res_time', $rescheduleTime, SQLITE3_TEXT);
    $stmt->bindValue(':appointmentId', $appointmentId, SQLITE3_INTEGER);
    $result = $stmt->execute();

    echo json_encode(["status" => "success"]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
?>
