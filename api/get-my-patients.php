<?php
require_once 'db.php';

$doctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;

if ($doctorId <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Doctor ID is required."]);
    exit;
}

try {
    // Fetch unique patients who have booked with this doctor
    $query = "
        SELECT p.id, p.name, p.email, p.phone, MAX(a.date) as last_appointment 
        FROM appointments a 
        JOIN patients p ON a.patientId = p.id 
        WHERE a.doctorId = :doctorId
        GROUP BY p.id
        ORDER BY last_appointment DESC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->bindValue(':doctorId', $doctorId, SQLITE3_INTEGER);
    $result = $stmt->execute();

    $patients = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $patients[] = $row;
    }

    echo json_encode([
        "status"   => "success",
        "patients" => $patients
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
?>
