<?php
header("Content-Type: application/json");
error_reporting(0);
ini_set('display_errors', 0);
require_once 'db_admin.php';

$res = $conn->query("SELECT id, name, email, phone, created_at as joined_date FROM patients ORDER BY id DESC");
$data = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $data[] = $row;
    }
}
echo json_encode(["status" => "success", "data" => $data]);
?>
