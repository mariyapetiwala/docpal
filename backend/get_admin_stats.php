<?php
header("Content-Type: application/json");
require_once '../api/db.php';

try {
    $patients = $db->querySingle("SELECT COUNT(*) as total FROM patients");
    $doctors = $db->querySingle("SELECT COUNT(*) as total FROM doctors WHERE status='approved'");
    $pending = $db->querySingle("SELECT COUNT(*) as total FROM doctors WHERE status='pending'");
    $appointments = $db->querySingle("SELECT COUNT(*) as total FROM appointments");
    $consultations = $db->querySingle("SELECT COUNT(*) as total FROM consultation_messages");

    $response = [
        "status" => "success",
        "patients" => (int)$patients,
        "doctors" => (int)$doctors,
        "pending" => (int)$pending,
        "appointments" => (int)$appointments,
        "consultations" => (int)$consultations
    ];

    echo json_encode([
        "patients_query" => $patients, // Added for debugging as requested
        "doctors_query" => $doctors,
        "status" => "success",
        "patients" => (int)$patients,
        "doctors" => (int)$doctors,
        "pending" => (int)$pending,
        "appointments" => (int)$appointments,
        "consultations" => (int)$consultations
    ]);

} catch(Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>
