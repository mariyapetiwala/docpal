<?php
// ─────────────────────────────────────────────────────────────
// get_sos_contacts.php — Fetch saved emergency contacts
// ─────────────────────────────────────────────────────────────

ini_set('display_errors', 0);
error_reporting(0);

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ── 1. Connect to SQLite ───────────────────────────────────
$db_path = __DIR__ . '/../database/docpal.db';

if (!extension_loaded('sqlite3')) {
    echo json_encode(["status" => "error", "message" => "SQLite3 extension not enabled."]);
    exit;
}

try {
    $db = new SQLite3($db_path);
    $db->enableExceptions(true);
} catch (Throwable $e) {
    echo json_encode(["status" => "error", "message" => "Database connection failed: " . $e->getMessage()]);
    exit;
}

// ── 2. Ensure table exists (safe even if already created) ──
$db->exec("CREATE TABLE IF NOT EXISTS sos_contacts (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    userId     INTEGER NOT NULL DEFAULT 0,
    name       TEXT    NOT NULL,
    phone      TEXT    NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// ── 3. Get userId (optional — default to 0 for guest) ─────
$userId = isset($_GET['userId']) ? (int)$_GET['userId'] : 0;

// ── 4. Fetch contacts ──────────────────────────────────────
try {
    $stmt = $db->prepare(
        "SELECT id, name, phone, created_at FROM sos_contacts WHERE userId = :uid ORDER BY id ASC LIMIT 3"
    );
    $stmt->bindValue(':uid', $userId, SQLITE3_INTEGER);
    $result = $stmt->execute();

    $contacts = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $contacts[] = $row;
    }

    // Return both 'data' and 'contacts' keys so any version of frontend works
    echo json_encode([
        "status"   => "success",
        "data"     => $contacts,
        "contacts" => $contacts,
        "count"    => count($contacts)
    ]);

} catch (Throwable $e) {
    echo json_encode(["status" => "error", "message" => "Failed to load contacts: " . $e->getMessage()]);
}
?>
