<?php
require_once 'db.php';

$patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
if ($patientId <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Patient ID required."]);
    exit;
}

try {
    // Count upcoming appointments (future dates, not rejected)
    $upcomingCount = $db->querySingle(
        "SELECT COUNT(*) FROM appointments 
         WHERE patientId = $patientId 
         AND status != 'rejected'
         AND date >= date('now')"
    );

    // Count total appointments ever
    $totalAppts = $db->querySingle(
        "SELECT COUNT(*) FROM appointments WHERE patientId = $patientId"
    );

    // Get next confirmed appointment doctor name
    $nextStmt = $db->prepare(
        "SELECT d.name as doctorName, a.date, a.time 
         FROM appointments a 
         LEFT JOIN doctors d ON a.doctorId = d.id
         WHERE a.patientId = :pid AND a.status = 'accepted' AND a.date >= date('now')
         ORDER BY a.date ASC, a.time ASC LIMIT 1"
    );
    $nextStmt->bindValue(':pid', $patientId, SQLITE3_INTEGER);
    $nextAppt = $nextStmt->execute()->fetchArray(SQLITE3_ASSOC);

    // Count health records
    $recordCount = $db->querySingle(
        "SELECT COUNT(*) FROM health_records WHERE patient_id = $patientId"
    );

    echo json_encode([
        "status"        => "success",
        "upcoming"      => (int)$upcomingCount,
        "total_appts"   => (int)$totalAppts,
        "records"       => (int)$recordCount,
        "next_appt"     => $nextAppt ?: null
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database error."]);
}
?>
