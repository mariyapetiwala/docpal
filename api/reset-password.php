<?php
header("Content-Type: application/json");
require_once 'db.php';

$input = file_get_contents("php://input");
$data = json_decode($input, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid JSON input."]);
    exit;
}

$email    = isset($data['email'])    ? trim($data['email'])    : '';
$phone    = isset($data['phone'])    ? trim($data['phone'])    : '';
$password = isset($data['password']) ? trim($data['password']) : '';
$role     = isset($data['role'])     ? trim($data['role'])     : 'patient';

if (empty($password) || (empty($email) && empty($phone))) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Email/Phone and New Password are required."]);
    exit;
}

$table = ($role === "doctor") ? "doctors" : "patients";
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $db->prepare("UPDATE $table SET password = :password WHERE (email = :email AND :email != '') OR (phone = :phone AND :phone != '')");
    $stmt->bindValue(':password', $hashedPassword, SQLITE3_TEXT);
    $stmt->bindValue(':email', $email, SQLITE3_TEXT);
    $stmt->bindValue(':phone', $phone, SQLITE3_TEXT);
    
    $result = $stmt->execute();
    
    if ($db->changes() > 0) {
        echo json_encode(["status" => "updated"]);
    } else {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "No account found with that information."]);
    }

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
?>
