<?php
require_once 'db.php';

$appointmentId = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : 0;
$requestorId   = isset($_GET['user_id'])        ? (int)$_GET['user_id']        : 0;
$role          = isset($_GET['role'])           ? trim($_GET['role'])          : '';

if ($appointmentId <= 0 || !$requestorId || empty($role)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing parameters."]);
    exit;
}

try {
    // 1. Fetch appointment details to verify access
    $stmt = $db->prepare("SELECT patientId, doctorId FROM appointments WHERE id = :id");
    $stmt->bindValue(':id', $appointmentId, SQLITE3_INTEGER);
    $appt = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

    if (!$appt) {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Appointment not found."]);
        exit;
    }

    // 2. Privacy Check: Only that patient or that doctor
    $isAuthorized = false;
    if ($role === 'patient' && $appt['patientId'] == $requestorId) $isAuthorized = true;
    if ($role === 'doctor' && $appt['doctorId'] == $requestorId) $isAuthorized = true;

    if (!$isAuthorized) {
        http_response_code(403);
        echo json_encode(["status" => "error", "message" => "Unauthorized access to this chat."]);
        exit;
    }

    // 3. Fetch messages
    $stmt = $db->prepare("
        SELECT id, sender, message, timestamp 
        FROM consultation_messages 
        WHERE appointment_id = :appointmentId 
        ORDER BY timestamp ASC
    ");
    $stmt->bindValue(':appointmentId', $appointmentId, SQLITE3_INTEGER);
    $result = $stmt->execute();

    $messages = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $messages[] = $row;
    }

    echo json_encode([
        "status"   => "success",
        "messages" => $messages,
        "participants" => [
            "patient_id" => $appt['patientId'],
            "doctor_id"  => $appt['doctorId']
        ]
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
?>
