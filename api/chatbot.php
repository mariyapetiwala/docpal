<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

ini_set('display_errors', 0);
error_reporting(E_ALL);

// Load API key from environment variable (set in your .env or server config)
// To set: add OPENROUTER_API_KEY=sk-or-v1-your-key-here to your environment
$apiKey = getenv('OPENROUTER_API_KEY') ?: '';

$input = file_get_contents("php://input");
$data = json_decode($input, true);

if (!$data || !isset($data['message'])) {
    echo json_encode(["status" => "error", "error" => "Invalid request. Message is required."]);
    exit;
}

$userMessage = $data['message'];
$history = isset($data['history']) ? $data['history'] : [];

// Models to try in order of preference
$models = [
    "mistralai/mixtral-8x7b-instruct", // Primary
    "meta-llama/llama-3.2-3b-instruct:free" // Fallback
];

$url = "https://openrouter.ai/api/v1/chat/completions";
$messages = [
    [
        "role" => "system",
        "content" => "You are an emotional support assistant for DOCPAL. Be kind, calm, and supportive. Help users manage stress and emotions. Do not give medical diagnosis. Use simple, empathetic language."
    ]
];

if (!empty($history)) {
    foreach ($history as $msg) {
        if (isset($msg['side']) && isset($msg['text'])) {
            $role = ($msg['side'] === 'user') ? 'user' : 'assistant';
            $messages[] = ["role" => $role, "content" => $msg['text']];
        }
    }
}
$messages[] = ["role" => "user", "content" => $userMessage];

$headers = [
    "Content-Type: application/json",
    "Authorization: Bearer $apiKey",
    "HTTP-Referer: http://localhost",
    "X-Title: DOCPAL"
];

$lastResponse = null;
$lastHttpCode = 0;
$lastError = "";

foreach ($models as $model) {
    $postData = [
        "model" => $model,
        "messages" => $messages
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response !== false && $httpCode === 200) {
        echo $response;
        exit;
    }

    $lastResponse = $response;
    $lastHttpCode = $httpCode;
    $lastError = $curlError;
}

// If we reached here, both models failed
if ($lastHttpCode === 503 || $lastHttpCode === 429) {
    echo json_encode([
        "status" => "error",
        "error_type" => "capacity",
        "error" => "AI is currently busy.",
        "details" => json_decode($lastResponse, true)
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "error_type" => "general",
        "error" => "AI is currently unavailable. Please try again.",
        "details" => json_decode($lastResponse, true)
    ]);
}
?>