<?php
require_once 'db.php';

$data = json_decode(file_get_contents("php://input"), true);
$appointmentId = isset($data['appointment_id']) ? (int)$data['appointment_id'] : 0;
$doctorId      = isset($data['doctor_id'])      ? (int)$data['doctor_id']      : 0;

if ($appointmentId <= 0 || $doctorId <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Appointment ID and Doctor ID are required."]);
    exit;
}

try {
    // 1. Fetch appointment date
    $stmt = $db->prepare("SELECT date FROM appointments WHERE id = :id");
    $stmt->bindValue(':id', $appointmentId, SQLITE3_INTEGER);
    $appt = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

    if (!$appt) {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Appointment not found."]);
        exit;
    }

    // 2. Calculate reminder time (1 day before)
    $date = new DateTime($appt['date']);
    $date->modify('-1 day');
    $reminderTime = $date->format('Y-m-d');

    // 3. Store reminder
    $stmt = $db->prepare("INSERT INTO reminders (doctor_id, appointment_id, reminder_time) VALUES (:doctor_id, :appointment_id, :reminder_time)");
    $stmt->bindValue(':doctor_id',      $doctorId,      SQLITE3_INTEGER);
    $stmt->bindValue(':appointment_id', $appointmentId, SQLITE3_INTEGER);
    $stmt->bindValue(':reminder_time',  $reminderTime,  SQLITE3_TEXT);
    $stmt->execute();

    echo json_encode([
        "status"  => "success",
        "message" => "Reminder set for " . $reminderTime
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
?>
