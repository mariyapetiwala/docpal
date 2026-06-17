<?php
require_once 'db.php';

$recordId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;

if ($recordId <= 0 || $patientId <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Record ID and Patient ID are required."]);
    exit;
}

try {
    // 1. Fetch record to get file path
    $stmt = $db->prepare("SELECT file_path FROM health_records WHERE id = :rid AND patient_id = :pid");
    $stmt->bindValue(':rid', $recordId, SQLITE3_INTEGER);
    $stmt->bindValue(':pid', $patientId, SQLITE3_INTEGER);
    $record = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

    if (!$record) {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Record not found."]);
        exit;
    }

    // 2. Delete file from disk
    $fullPath = '../' . $record['file_path'];
    if (file_exists($fullPath)) {
        unlink($fullPath);
    }

    // 3. Delete from DB
    $stmt = $db->prepare("DELETE FROM health_records WHERE id = :rid");
    $stmt->bindValue(':rid', $recordId, SQLITE3_INTEGER);
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "Record deleted successfully."]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
}
?>
