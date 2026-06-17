<?php
require_once 'db.php';

$doctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;

if ($doctorId <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Doctor ID is required."]);
    exit;
}

try {
    // Fetch future accepted appointments
    $currentDate = date('Y-m-d');
    $query = "
        SELECT a.id, a.date, a.time, a.status, p.name as patientName 
        FROM appointments a 
        JOIN patients p ON a.patientId = p.id 
        WHERE a.doctorId = :doctorId
        AND a.date >= :currentDate
        AND a.status = 'accepted'
        ORDER BY a.date ASC, a.time ASC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->bindValue(':doctorId',    $doctorId,    SQLITE3_INTEGER);
    $stmt->bindValue(':currentDate', $currentDate, SQLITE3_TEXT);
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
