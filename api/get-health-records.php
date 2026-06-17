<?php
require_once 'db.php';

$patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
$type      = isset($_GET['type']) ? $_GET['type'] : null;

if ($patientId <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Patient ID is required."]);
    exit;
}

try {
    $query = "SELECT * FROM health_records WHERE patient_id = :pid";
    if ($type) {
        $query .= " AND type = :type";
    }
    $query .= " ORDER BY upload_date DESC";

    $stmt = $db->prepare($query);
    $stmt->bindValue(':pid', $patientId, SQLITE3_INTEGER);
    if ($type) {
        $stmt->bindValue(':type', $type, SQLITE3_TEXT);
    }
    $result = $stmt->execute();

    $records = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $records[] = $row;
    }

    echo json_encode($records);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
}
?>
