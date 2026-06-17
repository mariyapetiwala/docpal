<?php
// backend/get_interactions.php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
error_reporting(0);
ini_set('display_errors', 0);

require_once '../api/db.php';

try {
    $consultations = $db->querySingle("SELECT COUNT(*) FROM consultation_messages");
    $appts = $db->querySingle("SELECT COUNT(*) FROM appointments");
    
    // We can count unique combinations of patient and doctor in messages as chats count
    $chats = $db->querySingle("SELECT COUNT(DISTINCT appointment_id) FROM consultation_messages");
    
    echo json_encode([
        "status" => "success",
        "data" => [
            "consultations" => (int)$consultations,
            "chats" => (int)$chats,
            "appointments" => (int)$appts
        ]
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
