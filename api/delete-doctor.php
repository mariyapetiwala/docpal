<?php
require_once 'db.php';
$data = json_decode(file_get_contents("php://input"), true);
$id   = isset($data['id']) ? (int)$data['id'] : 0;
if ($id <= 0) { http_response_code(400); echo json_encode(["status"=>"error","message"=>"Doctor ID required."]); exit; }
try {
    $stmt = $db->prepare("DELETE FROM doctors WHERE id = :id");
    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
    $stmt->execute();
    echo json_encode(["status"=>"success","message"=>"Doctor removed."]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status"=>"error","message"=>$e->getMessage()]);
}
?>
