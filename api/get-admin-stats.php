<?php
require_once 'db.php';
try {
    $patients = $db->querySingle("SELECT COUNT(*) FROM patients");
    $doctors  = $db->querySingle("SELECT COUNT(*) FROM doctors WHERE status = 'approved'");
    $pending  = $db->querySingle("SELECT COUNT(*) FROM doctors WHERE status = 'pending'");
    $appts    = $db->querySingle("SELECT COUNT(*) FROM appointments");
    $msgs     = $db->querySingle("SELECT COUNT(*) FROM consultation_messages");

    // Monthly interaction data using SQLite strftime
    $months     = ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"];
    $apptData   = [];
    $msgData    = [];
    $currentYear = date('Y');

    for ($m = 1; $m <= 12; $m++) {
        $mp = str_pad($m, 2, '0', STR_PAD_LEFT);
        $a = $db->querySingle(
            "SELECT COUNT(*) FROM appointments 
             WHERE strftime('%m', date) = '$mp' 
             AND strftime('%Y', date) = '$currentYear'"
        );
        $c = $db->querySingle(
            "SELECT COUNT(*) FROM consultation_messages 
             WHERE strftime('%m', timestamp) = '$mp'
             AND strftime('%Y', timestamp) = '$currentYear'"
        );
        $apptData[] = (int)$a;
        $msgData[]  = (int)$c;
    }

    echo json_encode([
        "status" => "success",
        "stats"  => [
            "patients"      => (int)$patients,
            "doctors"       => (int)$doctors,
            "pending"       => (int)$pending,
            "appointments"  => (int)$appts,
            "consultations" => (int)$msgs
        ],
        "chart"  => [
            "labels"        => $months,
            "appointments"  => $apptData,
            "consultations" => $msgData
        ]
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
