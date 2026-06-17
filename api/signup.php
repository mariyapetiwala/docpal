<?php
require_once 'db.php';

// 1. Validate incoming JSON properly
$input = file_get_contents("php://input");
$data = json_decode($input, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid JSON input."]);
    exit;
}

// 2. Handle missing fields
$name     = isset($data['name'])     ? trim($data['name'])     : '';
$email    = isset($data['email'])    ? trim($data['email'])    : '';
$phone    = isset($data['phone'])    ? trim($data['phone'])    : '';
$password = isset($data['password']) ? trim($data['password']) : '';
$role     = isset($data['role'])     ? trim($data['role'])     : 'patient';

if (empty($name) || empty($email) || empty($phone) || empty($password)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "All fields are required (Name, Email, Phone, Password)."]);
    exit;
}

$table = ($role === "doctor") ? "doctors" : "patients";

try {
    // 3. Prevent duplicate email signup
    $check = $db->prepare("SELECT id FROM $table WHERE email = :email");
    $check->bindValue(':email', $email, SQLITE3_TEXT);
    $exists = $check->execute()->fetchArray(SQLITE3_ASSOC);

    if ($exists) {
        http_response_code(409);
        echo json_encode(["status" => "error", "message" => "Email already registered."]);
        exit;
    }

    // 4. Insert data safely into database
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    
    // Prepare column list based on role
    $cols = "name, email, phone, password";
    $vals = ":name, :email, :phone, :password";
    
    if ($role === "doctor") {
        $cols .= ", specialization";
        $vals .= ", :specialization";
    }

    $stmt = $db->prepare("INSERT INTO $table ($cols) VALUES ($vals)");
    $stmt->bindValue(':name',     $name,     SQLITE3_TEXT);
    $stmt->bindValue(':email',    $email,    SQLITE3_TEXT);
    $stmt->bindValue(':phone',    $phone,    SQLITE3_TEXT);
    $stmt->bindValue(':password', $hashed,   SQLITE3_TEXT);
    
    if ($role === "doctor") {
        $spec = isset($data['specialization']) ? trim($data['specialization']) : 'General';
        $stmt->bindValue(':specialization', $spec, SQLITE3_TEXT);
    }

    $stmt->execute();

    // 5. Return proper JSON response
    echo json_encode([
        "status" => "success", 
        "message" => ucfirst($role) . " registered successfully."
    ]);

} catch (Throwable $e) {
    // 6. Add proper error handling
    http_response_code(500);
    echo json_encode([
        "status" => "error", 
        "message" => "Database error: " . $e->getMessage()
    ]);
}
?>
