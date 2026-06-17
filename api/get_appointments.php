<?php
require_once 'db.php';

$patientId = isset($_GET['userId']) ? (int)$_GET['userId'] : 0;

if (!$patientId) {
    echo json_encode([]);
    exit;
}

try {
    $stmt = $db->prepare("
        SELECT a.*, d.name AS doctorName 
        FROM appointments a
        LEFT JOIN doctors d ON a.doctorId = d.id
        WHERE a.patientId = :patientId 
        ORDER BY a.date ASC, a.time ASC
    ");
    $stmt->bindValue(':patientId', $patientId, SQLITE3_INTEGER);
    $res = $stmt->execute();

    $appointments = [];
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
        $appointments[] = $row;
    }

    echo json_encode($appointments);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
