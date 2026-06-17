<?php
require_once 'db.php';

$name           = isset($_POST['name'])           ? trim($_POST['name'])           : '';
$email          = isset($_POST['email'])          ? trim($_POST['email'])          : '';
$phone          = isset($_POST['phone'])          ? trim($_POST['phone'])          : '';
$password       = isset($_POST['password'])       ? trim($_POST['password'])       : '';
$specialization = isset($_POST['specialization']) ? trim($_POST['specialization']) : 'General';

if (empty($name) || empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Name, email and password are required."]);
    exit;
}

// Validate phone: 10–15 digits only
if (!empty($phone) && !preg_match('/^\d{10,15}$/', $phone)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Phone number must be 10–15 digits (numbers only)."]);
    exit;
}

// Handle CV upload
$cvPath = null;
if (isset($_FILES['cv']) && $_FILES['cv']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['cv'];
    if ($file['type'] !== 'application/pdf') {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "CV must be a PDF file."]);
        exit;
    }
    $uploadDir = "../uploads/cv/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($file['name']));
    $targetPath = $uploadDir . $fileName;
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Failed to save CV file."]);
        exit;
    }
    $cvPath = 'uploads/cv/' . $fileName;
}

try {
    $check = $db->prepare("SELECT id FROM doctors WHERE email = :email");
    $check->bindValue(':email', $email, SQLITE3_TEXT);
    if ($check->execute()->fetchArray()) {
        http_response_code(409);
        echo json_encode(["status" => "error", "message" => "This email is already registered."]);
        exit;
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("
        INSERT INTO doctors (name, email, phone, password, specialization, cv_path, status)
        VALUES (:name, :email, :phone, :password, :spec, :cv, 'pending')
    ");
    $stmt->bindValue(':name',     $name,           SQLITE3_TEXT);
    $stmt->bindValue(':email',    $email,          SQLITE3_TEXT);
    $stmt->bindValue(':phone',    $phone,          SQLITE3_TEXT);
    $stmt->bindValue(':password', $hashed,         SQLITE3_TEXT);
    $stmt->bindValue(':spec',     $specialization, SQLITE3_TEXT);
    $stmt->bindValue(':cv',       $cvPath,         SQLITE3_TEXT);
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "Application submitted successfully."]);
} catch (Throwable $e) {
    http_response_code(500);
    error_log("Doctor signup error: " . $e->getMessage()); // Log for debug
    echo json_encode(["status" => "error", "message" => "Signup failed. Please try again or contact support."]);
}
?>
