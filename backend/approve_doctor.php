<?php
header("Content-Type: application/json");
require_once '../api/db.php';

$data = json_decode(file_get_contents("php://input"), true);
$doctorId = $data['doctor_id'] ?? 0;

try {
    // Ensure we use the SQLite database
    $sql = "UPDATE doctors SET status='approved' WHERE id='" . intval($doctorId) . "'";
    
    if ($db->exec($sql)) {
        echo json_encode([
            "status" => "success",
            "message" => "Doctor approved successfully"
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Failed to approve doctor"
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>
