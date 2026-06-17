<?php
require_once 'db.php';

$input = file_get_contents("php://input");
$data = json_decode($input, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid JSON input."]);
    exit;
}

$email    = isset($data['email'])    ? trim($data['email'])    : '';
$password = isset($data['password']) ? trim($data['password']) : '';
$role     = isset($data['role'])     ? trim($data['role'])     : 'patient';

if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Email/Username and password are required."]);
    exit;
}

if ($role === "admin") {
    $table = "admins";
    $identifier_col = "username";
} else if ($role === "doctor") {
    $table = "doctors";
    $identifier_col = "email";
} else {
    $table = "patients";
    $identifier_col = "email";
}

try {
    $stmt = $db->prepare("SELECT * FROM $table WHERE $identifier_col = :id");
    $stmt->bindValue(':id', $email, SQLITE3_TEXT);
    $result = $stmt->execute();
    $user   = $result->fetchArray(SQLITE3_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $displayName = ($role === 'admin') ? $user['username'] : $user['name'];
        echo json_encode([
            "status"  => "success",
            "message" => "Login successful.",
            "name"    => $displayName,
            "id"      => $user['id'],
            "role"    => $role
        ]);
    } else {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Invalid email or password."]);
    }

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
?>
