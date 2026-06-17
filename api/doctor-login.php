<?php
require_once 'db.php';

$data     = json_decode(file_get_contents("php://input"), true);
$email    = isset($data['email'])    ? trim($data['email'])    : '';
$password = isset($data['password']) ? trim($data['password']) : '';

if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Email and password are required."]);
    exit;
}

try {
    $stmt = $db->prepare("SELECT * FROM doctors WHERE email = :email");
    $stmt->bindValue(':email', $email, SQLITE3_TEXT);
    $result = $stmt->execute();
    $doctor = $result->fetchArray(SQLITE3_ASSOC);

    if ($doctor && password_verify($password, $doctor['password'])) {
        // Check approval status
        $status = $doctor['status'] ?? 'pending';
        if ($status === 'pending') {
            http_response_code(403);
            echo json_encode(["status" => "pending", "message" => "Your account is not approved yet. Please wait for admin verification."]);
            exit;
        }
        if ($status === 'rejected') {
            http_response_code(403);
            echo json_encode(["status" => "rejected", "message" => "Your application was rejected. Please contact admin for details."]);
            exit;
        }

        echo json_encode([
            "status"  => "success",
            "message" => "Doctor login successful.",
            "doctor"  => [
                "id"             => (int)$doctor['id'],
                "name"           => $doctor['name'],
                "email"          => $doctor['email'],
                "specialization" => $doctor['specialization']
            ]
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
