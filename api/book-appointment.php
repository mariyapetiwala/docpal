<?php
require_once 'db.php';

$data      = json_decode(file_get_contents("php://input"), true);
$patientId = isset($data['userId']) ? (int)$data['userId'] : 0;
$doctorId  = isset($data['doctorId']) ? (int)$data['doctorId'] : 0;
$date      = isset($data['date'])   ? trim($data['date'])   : '';
$time      = isset($data['time'])   ? trim($data['time'])   : '';
$reason    = isset($data['reason']) ? trim($data['reason']) : '';

if (!$patientId || !$doctorId || empty($date) || empty($time)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "patientId, doctorId, date, and time are required."]);
    exit;
}

try {
    // Check for double booking (excluding declined appointments)
    $check = $db->prepare("
        SELECT id FROM appointments 
        WHERE doctorId = :doctorId 
        AND date = :date 
        AND time = :time 
        AND status != 'declined'
    ");
    $check->bindValue(':doctorId', $doctorId, SQLITE3_INTEGER);
    $check->bindValue(':date',     $date,     SQLITE3_TEXT);
    $check->bindValue(':time',     $time,     SQLITE3_TEXT);
    $res = $check->execute();

    if ($res->fetchArray()) {
        http_response_code(409);
        echo json_encode(["status" => "error", "message" => "This time slot is already booked for the selected doctor. Please choose another time."]);
        exit;
    }

    // Book the appointment
    $stmt = $db->prepare("INSERT INTO appointments (patientId, doctorId, date, time, reason) VALUES (:patientId, :doctorId, :date, :time, :reason)");
    $stmt->bindValue(':patientId', $patientId, SQLITE3_INTEGER);
    $stmt->bindValue(':doctorId',  $doctorId,  SQLITE3_INTEGER);
    $stmt->bindValue(':date',      $date,      SQLITE3_TEXT);
    $stmt->bindValue(':time',      $time,      SQLITE3_TEXT);
    $stmt->bindValue(':reason',    $reason,    SQLITE3_TEXT);
    $stmt->execute();

    $apptId = $db->lastInsertRowID();
    echo json_encode([
        "status"        => "success",
        "message"       => "Appointment booked successfully.",
        "appointmentId" => $apptId
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
