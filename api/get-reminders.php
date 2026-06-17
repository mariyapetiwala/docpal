<?php
require_once 'db.php';

$doctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;

if ($doctorId <= 0) {
    echo json_encode(["status" => "error", "message" => "Doctor ID is required."]);
    exit;
}

try {
    $currentDate = date('Y-m-d');
    $query = "
        SELECT r.id, a.time, p.name as patientName 
        FROM reminders r
        JOIN appointments a ON r.appointment_id = a.id
        JOIN patients p ON a.patientId = p.id
        WHERE r.doctor_id = :doctorId AND r.reminder_time = :currentDate
    ";
    
    $stmt = $db->prepare($query);
    $stmt->bindValue(':doctorId',    $doctorId,    SQLITE3_INTEGER);
    $stmt->bindValue(':currentDate', $currentDate, SQLITE3_TEXT);
    $result = $stmt->execute();

    $reminders = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $reminders[] = $row;
    }

    echo json_encode([
        "status"    => "success",
        "reminders" => $reminders
    ]);

} catch (Throwable $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
