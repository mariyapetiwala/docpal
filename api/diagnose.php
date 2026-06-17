<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$response = [
    "php_version" => phpversion(),
    "sqlite_enabled" => extension_loaded('sqlite3'),
    "db_exists" => file_exists(__DIR__ . '/../database/docpal.db'),
    "db_writable" => is_writable(__DIR__ . '/../database/'),
    "cwd" => getcwd(),
    "script" => $_SERVER['SCRIPT_FILENAME']
];

echo json_encode($response, JSON_PRETTY_PRINT);
?>
