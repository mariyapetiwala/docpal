<?php
require_once 'db.php';

// Validate input (GET parameter as requested)
$doctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;

if ($doctorId <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Doctor ID is required."]);
    exit;
}

try {
    // JOIN appointments with patients (correcting from 'users')
    $stmt = $db->prepare("
        SELECT a.id, a.date, a.time, a.status, a.reason, a.reschedule_date, a.reschedule_time, a.payment_status, p.name as patientName 
        FROM appointments a 
        JOIN patients p ON a.patientId = p.id 
        WHERE a.doctorId = :doctorId
        ORDER BY a.date DESC, a.time DESC
    ");
    $stmt->bindValue(':doctorId', $doctorId, SQLITE3_INTEGER);
    $result = $stmt->execute();

    $appointments = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $appointments[] = $row;
    }

    echo json_encode([
        "status"       => "success",
        "appointments" => $appointments
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
?>
