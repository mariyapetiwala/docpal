<?php
// 1. Enable PHP error reporting for debugging as requested
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 2. Set JSON response headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// 3. Ensure SQLite3 extension is loaded
if (!extension_loaded('sqlite3')) {
    echo json_encode(["status" => "error", "message" => "SQLite3 extension is not enabled."]);
    exit;
}

// 4. Standardize SQLite database connection path as requested
$db_path = __DIR__ . '/../database/docpal.db';
$db_dir  = dirname($db_path);

if (!is_dir($db_dir)) {
    mkdir($db_dir, 0777, true);
}

try {
    $db = new SQLite3($db_path);
    $db->enableExceptions(true);
} catch (Throwable $e) {
    echo json_encode(["status" => "error", "message" => "Database connection failed: " . $e->getMessage()]);
    exit;
}

// 5. Ensure required tables exist with provided schemas
$db->exec("CREATE TABLE IF NOT EXISTS patients (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT,
    email      TEXT UNIQUE,
    phone      TEXT,
    password   TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// Migration: add created_at if missing
$pCols = $db->query("PRAGMA table_info(patients)");
$pColNames = [];
while ($c = $pCols->fetchArray(SQLITE3_ASSOC)) { $pColNames[] = $c['name']; }
if (!in_array('created_at', $pColNames)) { $db->exec("ALTER TABLE patients ADD COLUMN created_at DATETIME"); }

$db->exec("CREATE TABLE IF NOT EXISTS doctors (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    name           TEXT,
    email          TEXT UNIQUE,
    phone          TEXT,
    password       TEXT,
    specialization TEXT,
    cv_path        TEXT,
    status         TEXT DEFAULT 'pending'
)");

// Migration: ensure phone, cv_path and status exist for older DBs
$dCols = $db->query("PRAGMA table_info(doctors)");
$dColNames = [];
while ($c = $dCols->fetchArray(SQLITE3_ASSOC)) { $dColNames[] = $c['name']; }
if (!in_array('phone',      $dColNames)) { $db->exec("ALTER TABLE doctors ADD COLUMN phone TEXT"); }
if (!in_array('status',     $dColNames)) { $db->exec("ALTER TABLE doctors ADD COLUMN status TEXT DEFAULT 'pending'"); }
if (!in_array('cv_path',    $dColNames)) { $db->exec("ALTER TABLE doctors ADD COLUMN cv_path TEXT"); }
if (!in_array('upi_id',     $dColNames)) { $db->exec("ALTER TABLE doctors ADD COLUMN upi_id TEXT"); }
if (!in_array('created_at', $dColNames)) { $db->exec("ALTER TABLE doctors ADD COLUMN created_at DATETIME"); }
// Grandfather existing doctors that have no status set
$db->exec("UPDATE doctors SET status = 'approved' WHERE status IS NULL OR status = ''");

$db->exec("CREATE TABLE IF NOT EXISTS admins (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE,
    password TEXT
)");

// Ensure other tables like appointments also exist if they were previously created
$db->exec("CREATE TABLE IF NOT EXISTS appointments (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    patientId      INTEGER,
    doctorId       INTEGER,
    date           TEXT,
    time           TEXT,
    status         TEXT DEFAULT 'pending',
    reason         TEXT,
    suggested_time TEXT,
    reschedule_date TEXT,
    reschedule_time TEXT
)");

// Migration: Add columns if they don't exist in older databases
$cols = $db->query("PRAGMA table_info(appointments)");
$existingCols = [];
while ($c = $cols->fetchArray(SQLITE3_ASSOC)) { $existingCols[] = $c['name']; }

if (!in_array('reschedule_date', $existingCols)) { $db->exec("ALTER TABLE appointments ADD COLUMN reschedule_date TEXT"); }
if (!in_array('reschedule_time', $existingCols)) { $db->exec("ALTER TABLE appointments ADD COLUMN reschedule_time TEXT"); }
if (!in_array('payment_status',  $existingCols)) { $db->exec("ALTER TABLE appointments ADD COLUMN payment_status TEXT DEFAULT 'pending'"); }
if (!in_array('payment_id',      $existingCols)) { $db->exec("ALTER TABLE appointments ADD COLUMN payment_id TEXT"); }

$db->exec("CREATE TABLE IF NOT EXISTS emotional_health (
    id        INTEGER  PRIMARY KEY AUTOINCREMENT,
    userId    INTEGER  NOT NULL,
    q1        INTEGER,
    q2        INTEGER,
    q3        INTEGER,
    q4        INTEGER,
    q5        INTEGER,
    q6        INTEGER,
    q7        INTEGER,
    q8        INTEGER,
    q9        INTEGER,
    q10       INTEGER,
    score     REAL     DEFAULT 0,
    date      TEXT     DEFAULT '',
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$db->exec("CREATE TABLE IF NOT EXISTS reminders (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    doctor_id      INTEGER,
    appointment_id INTEGER,
    reminder_time  TEXT
)");

$db->exec("CREATE TABLE IF NOT EXISTS medical_reports (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    patient_id      INTEGER,
    patient_name    TEXT,
    doctor_id       INTEGER,
    file_path       TEXT,
    diagnosis       TEXT,
    upload_date     TEXT
)");

$db->exec("CREATE TABLE IF NOT EXISTS consultation_messages (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    appointment_id INTEGER,
    patient_id      INTEGER,
    doctor_id       INTEGER,
    sender          TEXT, -- 'patient' or 'doctor'
    message         TEXT,
    timestamp       DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$db->exec("CREATE TABLE IF NOT EXISTS health_records (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    patient_id   INTEGER,
    patient_name TEXT,
    type         TEXT, -- 'report' or 'prescription'
    title        TEXT,
    file_path    TEXT,
    description  TEXT,
    upload_date  DATETIME DEFAULT CURRENT_TIMESTAMP
)");


// Admin login is handled via hardcoded frontend credentials — no DB seeding required.
