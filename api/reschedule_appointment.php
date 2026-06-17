<?php
require_once 'db.php';

$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$data = json_decode(file_get_contents("php://input"), true);
$date = isset($data['date']) ? trim($data['date']) : '';
$time = isset($data['time']) ? trim($data['time']) : '';

if (!$id || empty($date) || empty($time)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Appointment ID, date, and time are required."]);
    exit;
}

try {
    // Get the existing appointment to find the doctor
    $stmt = $db->prepare("SELECT doctorId FROM appointments WHERE id = :id");
    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
    $res  = $stmt->execute();
    $appt = $res->fetchArray(SQLITE3_ASSOC);

    if (!$appt) {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Appointment not found."]);
        exit;
    }

    $doctorId = $appt['doctorId'];

    // Check if new slot is already taken by someone else
    $check = $db->prepare("SELECT id FROM appointments WHERE doctorId = :doctorId AND date = :date AND time = :time AND id != :id");
    $check->bindValue(':doctorId', $doctorId, SQLITE3_INTEGER);
    $check->bindValue(':date',     $date,     SQLITE3_TEXT);
    $check->bindValue(':time',     $time,     SQLITE3_TEXT);
    $check->bindValue(':id',       $id,       SQLITE3_INTEGER);
    $res = $check->execute();

    if ($res->fetchArray()) {
        http_response_code(409);
        echo json_encode(["status" => "error", "message" => "This time slot is already booked. Please choose another."]);
        exit;
    }

    // Reschedule
    $stmt = $db->prepare("UPDATE appointments SET date = :date, time = :time WHERE id = :id");
    $stmt->bindValue(':date', $date, SQLITE3_TEXT);
    $stmt->bindValue(':time', $time, SQLITE3_TEXT);
    $stmt->bindValue(':id',   $id,   SQLITE3_INTEGER);
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "Appointment rescheduled successfully."]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
