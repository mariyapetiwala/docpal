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

$identifier = isset($data['identifier']) ? trim($data['identifier']) : '';
$role       = isset($data['role'])       ? trim($data['role'])       : 'patient';

if (empty($identifier)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Email or Phone is required."]);
    exit;
}

$table = ($role === "doctor") ? "doctors" : "patients";

try {
    // Check if user exists by email or phone
    $stmt = $db->prepare("SELECT id FROM $table WHERE email = :id OR phone = :id");
    $stmt->bindValue(':id', $identifier, SQLITE3_TEXT);
    $result = $stmt->execute();
    $user = $result->fetchArray(SQLITE3_ASSOC);

    if ($user) {
        // SIMULATION: In a real app, you would generate a token and send an email/SMS
        echo json_encode([
            "status"  => "success",
            "message" => "Reset link has been sent to your registered " . (filter_var($identifier, FILTER_VALIDATE_EMAIL) ? "email" : "phone") . "."
        ]);
    } else {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "No account found with that information."]);
    }

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
?>
