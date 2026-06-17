<?php
header("Content-Type: application/json");
require_once '../api/db.php';

try {
    $result = $db->query("SELECT * FROM doctors WHERE status='pending'");
    $data = [];
    if ($result) {
        while($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $data[] = $row;
        }
    }
    echo json_encode([
        "status" => "success",
        "data" => $data
    ]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
