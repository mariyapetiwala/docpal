<?php
require_once 'db.php';

$doctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;

if ($doctorId <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Doctor ID is required."]);
    exit;
}

try {
    $stmt = $db->prepare("SELECT id, name, email, phone, specialization, upi_id, status FROM doctors WHERE id = :id");
    $stmt->bindValue(':id', $doctorId, SQLITE3_INTEGER);
    $res = $stmt->execute();
    $doctor = $res->fetchArray(SQLITE3_ASSOC);

    if ($doctor) {
        echo json_encode(["status" => "success", "doctor" => $doctor]);
    } else {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Doctor not found."]);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
?>
