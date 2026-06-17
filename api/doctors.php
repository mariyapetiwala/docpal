<?php
require_once 'db.php';

// scope=admin → returns all doctors (for admin panel)
// scope=public or no scope → returns only approved doctors (for patient booking)
$scope = isset($_GET['scope']) ? $_GET['scope'] : 'public';

try {
    if ($scope === 'admin') {
        $results = $db->query("SELECT id, name, email, specialization, cv_path, status FROM doctors ORDER BY id DESC");
    } else {
        $results = $db->query("SELECT id, name, specialization FROM doctors WHERE status = 'approved' ORDER BY name ASC");
    }
    $doctors = [];
    while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
        $doctors[] = $row;
    }
    echo json_encode($doctors);
} catch (Throwable $e) {
    echo json_encode([]);
}
?>
