<?php
require_once 'db.php';
try {
    $res = $db->query("SELECT id, name, email, specialization, cv_path FROM doctors WHERE status = 'pending' ORDER BY id DESC");
    $list = [];
    while ($r = $res->fetchArray(SQLITE3_ASSOC)) $list[] = $r;
    echo json_encode(["status"=>"success","doctors"=>$list]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["status"=>"error","message"=>$e->getMessage()]);
}
?>
