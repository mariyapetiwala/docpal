<?php
// ─────────────────────────────────────────────────────────────
// save_sos_contacts.php — Save emergency contacts to SQLite DB
// ─────────────────────────────────────────────────────────────

// Must be FIRST — suppress any PHP warnings from leaking into JSON
ini_set('display_errors', 0);
error_reporting(0);

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ── 1. Connect to SQLite database ──────────────────────────
$db_path = __DIR__ . '/../database/docpal.db';

if (!file_exists(dirname($db_path))) {
    mkdir(dirname($db_path), 0777, true);
}

if (!extension_loaded('sqlite3')) {
    echo json_encode(["status" => "error", "message" => "SQLite3 extension not enabled on server."]);
    exit;
}

try {
    $db = new SQLite3($db_path);
    $db->enableExceptions(true);
} catch (Throwable $e) {
    echo json_encode(["status" => "error", "message" => "Database connection failed: " . $e->getMessage()]);
    exit;
}

// ── 2. Ensure sos_contacts table exists ────────────────────
$db->exec("CREATE TABLE IF NOT EXISTS sos_contacts (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    userId     INTEGER NOT NULL DEFAULT 0,
    name       TEXT    NOT NULL,
    phone      TEXT    NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// ── 3. Read JSON input ─────────────────────────────────────
$rawInput = file_get_contents("php://input");
$data     = json_decode($rawInput, true);

// Debug log (safe — won't affect JSON output as headers already set)
error_log("[SOS Save] Raw input: " . $rawInput);

if (!$data) {
    echo json_encode(["status" => "error", "message" => "Invalid JSON input."]);
    exit;
}

// ── 4. Extract contacts ────────────────────────────────────
// Frontend sends either:
//   (a) Plain array: [{name, phone}, ...]
//   (b) Object: {userId: X, contacts: [...]}
$contacts = [];
$userId   = 0;

if (isset($data['contacts']) && is_array($data['contacts'])) {
    // Format (b)
    $contacts = $data['contacts'];
    $userId   = isset($data['userId']) ? (int)$data['userId'] : 0;
} elseif (is_array($data) && isset($data[0])) {
    // Format (a) — plain array
    $contacts = $data;
    $userId   = 0; // No userId sent — store as guest/0
}

if (empty($contacts)) {
    echo json_encode(["status" => "error", "message" => "No contacts provided."]);
    exit;
}

// ── 5. Validate first contact is present ──────────────────
$firstContact = $contacts[0] ?? [];
if (empty($firstContact['name']) || empty($firstContact['phone'])) {
    echo json_encode(["status" => "error", "message" => "Contact 1 name and phone are required."]);
    exit;
}

// ── 6. Replace all existing contacts for this userId ──────
try {
    $del = $db->prepare("DELETE FROM sos_contacts WHERE userId = :uid");
    $del->bindValue(':uid', $userId, SQLITE3_INTEGER);
    $del->execute();

    $savedCount = 0;
    foreach (array_slice($contacts, 0, 3) as $c) {
        $name  = isset($c['name'])  ? trim($c['name'])  : '';
        $phone = isset($c['phone']) ? trim($c['phone']) : '';

        // Skip blank entries
        if (empty($name) || empty($phone)) continue;

        $stmt = $db->prepare(
            "INSERT INTO sos_contacts (userId, name, phone) VALUES (:uid, :name, :phone)"
        );
        $stmt->bindValue(':uid',   $userId, SQLITE3_INTEGER);
        $stmt->bindValue(':name',  $name,   SQLITE3_TEXT);
        $stmt->bindValue(':phone', $phone,  SQLITE3_TEXT);
        $stmt->execute();
        $savedCount++;
    }

    echo json_encode([
        "status"  => "success",
        "message" => "Emergency contacts saved successfully.",
        "saved"   => $savedCount
    ]);

} catch (Throwable $e) {
    error_log("[SOS Save] DB Error: " . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "Failed to save contacts: " . $e->getMessage()]);
}
?>
