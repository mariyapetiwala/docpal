<?php
require_once 'db.php';

$doctorId = isset($_GET['doctorId']) ? (int)$_GET['doctorId'] : 0;
$date     = isset($_GET['date'])     ? trim($_GET['date'])     : '';

if (!$doctorId || empty($date)) {
    echo json_encode([]);
    exit;
}

// Fixed time slots
$allSlots = [
    "09:00 AM", "10:00 AM", "11:00 AM", "12:00 PM",
    "02:00 PM", "03:00 PM", "04:00 PM", "05:00 PM"
];

try {
    $stmt = $db->prepare("SELECT time FROM appointments WHERE doctorId = :doctorId AND date = :date");
    $stmt->bindValue(':doctorId', $doctorId, SQLITE3_INTEGER);
    $stmt->bindValue(':date',     $date,     SQLITE3_TEXT);
    $res = $stmt->execute();

    $bookedSlots = [];
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
        $bookedSlots[] = $row['time'];
    }

    $available = array_values(array_filter(
        array_map(fn($t) => in_array($t, $bookedSlots) ? null : ["time" => $t], $allSlots)
    ));

    echo json_encode($available);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
}
