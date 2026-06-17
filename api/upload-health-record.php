<?php
require_once 'db.php';

// Ensure required fields
if (!isset($_POST['patient_id']) || !isset($_POST['type']) || !isset($_POST['title']) || !isset($_FILES['file'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing required fields."]);
    exit;
}

$patientId   = (int)$_POST['patient_id'];
$patientName = isset($_POST['patient_name']) ? $_POST['patient_name'] : 'Unknown';
$type        = $_POST['type']; // 'report' or 'prescription'
$title       = $_POST['title'];
$description = isset($_POST['description']) ? $_POST['description'] : '';

// Handle File Upload
$targetDir = "../uploads/health_records/";
$file      = $_FILES['file'];
$fileName  = time() . '_' . basename($file['name']);
$targetPath = $targetDir . $fileName;

$allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
if (!in_array($file['type'], $allowedTypes)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid file type. Only PDF and Images allowed."]);
    exit;
}

if (move_uploaded_file($file['tmp_name'], $targetPath)) {
    try {
        // Save to DB
        $stmt = $db->prepare("
            INSERT INTO health_records (patient_id, patient_name, type, title, file_path, description)
            VALUES (:pid, :pname, :type, :title, :fpath, :desc)
        ");
        $stmt->bindValue(':pid',   $patientId,   SQLITE3_INTEGER);
        $stmt->bindValue(':pname', $patientName, SQLITE3_TEXT);
        $stmt->bindValue(':type',  $type,        SQLITE3_TEXT);
        $stmt->bindValue(':title', $title,       SQLITE3_TEXT);
        $stmt->bindValue(':fpath', 'uploads/health_records/' . $fileName, SQLITE3_TEXT);
        $stmt->bindValue(':desc',  $description, SQLITE3_TEXT);
        $stmt->execute();

        echo json_encode(["status" => "success", "message" => "Record uploaded successfully."]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
    }
} else {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Failed to save file."]);
}
?>
