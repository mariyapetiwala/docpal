<?php
require_once 'db.php';
$data = json_decode(file_get_contents("php://input"), true);
$id     = isset($data['id'])     ? (int)$data['id']      : 0;
$status = isset($data['status']) ? trim($data['status'])  : '';
if ($id <= 0 || !in_array($status, ['approved','rejected'])) {
    http_response_code(400);
    echo json_encode(["status"=>"error","message"=>"Invalid doctor ID or status."]);
    exit;
}
try {
    $stmt = $db->prepare("UPDATE doctors SET status = :s WHERE id = :id");
    $stmt->bindValue(':s', $status, SQLITE3_TEXT);
    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
    $stmt->execute();
    echo json_encode(["status"=>"success","message"=>"Doctor status updated to $status."]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status"=>"error","message"=>$e->getMessage()]);
}
?>
