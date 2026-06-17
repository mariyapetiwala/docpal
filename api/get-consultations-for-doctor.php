<?php
require_once 'db.php';

$doctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;

if ($doctorId <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Doctor ID is required."]);
    exit;
}

try {
    // 1. Fetch patients with accepted appointments (eligibility for consultation)
    $stmt = $db->prepare("
        SELECT a.id as appointmentId, p.id as patientId, p.name as patientName 
        FROM appointments a 
        JOIN patients p ON a.patientId = p.id 
        WHERE a.doctorId = :doctorId AND a.status = 'accepted'
        ORDER BY p.name ASC
    ");
    $stmt->bindValue(':doctorId', $doctorId, SQLITE3_INTEGER);
    $result = $stmt->execute();

    $consultations = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $consultations[] = $row;
    }

    echo json_encode([
        "status"        => "success",
        "consultations" => $consultations
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
?>
