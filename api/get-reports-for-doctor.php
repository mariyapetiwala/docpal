<?php
require_once 'db.php';

$doctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;

if ($doctorId <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Doctor ID is required."]);
    exit;
}

try {
    // Fetch reports for doctor's patients
    $stmt = $db->prepare("
        SELECT id, patient_name, diagnosis, file_path, upload_date 
        FROM medical_reports 
        WHERE doctor_id = :doctorId 
        ORDER BY upload_date DESC
    ");
    $stmt->bindValue(':doctorId', $doctorId, SQLITE3_INTEGER);
    $result = $stmt->execute();

    $reports = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $reports[] = $row;
    }

    echo json_encode([
        "status"  => "success",
        "reports" => $reports
    ]);

} catch (Throwable $e) {
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
?>
