<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

// PHP receives the report upload and forwards it to AI engine
$response = @file_get_contents("http://127.0.0.1:5000/analyze", false, stream_context_create([
    'http' => [
        'method'  => 'POST',
        'header'  => 'Content-Type: application/json',
        'content' => file_get_contents("php://input") ?: '{}'
    ]
]));

if ($response === FALSE) {
    http_response_code(500);
    echo json_encode(["error" => "Failed to reach AI Engine"]);
} else {
    echo $response;
}
?>
