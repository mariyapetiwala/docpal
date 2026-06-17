<?php
header("Content-Type: application/json");
error_reporting(0);
ini_set('display_errors', 0);
require_once 'db_admin.php';

$query = "
    SELECT 
        a.id, 
        a.date, 
        a.time, 
        a.status, 
        a.payment_status,
        p.name as patient_name,
        d.name as doctor_name
    FROM appointments a
    LEFT JOIN patients p ON a.patientId = p.id
    LEFT JOIN doctors d ON a.doctorId = d.id
    ORDER BY a.date DESC, a.time DESC
";
$res = $conn->query($query);
$data = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $data[] = $row;
    }
}
echo json_encode(["status" => "success", "data" => $data]);
?>
