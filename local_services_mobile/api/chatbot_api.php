<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST");

// Read input from Flutter
$input = json_decode(file_get_contents("php://input"), true);
$question = $input['message'] ?? "";

if (!$question) {
    echo json_encode(["status" => false, "message" => "No message received"]);
    exit;
}

// Prepare the request to Ollama
$data = json_encode([
    "model" => "mistral",
    "prompt" => $question
]);

$opts = [
    "http" => [
        "method" => "POST",
        "header" => "Content-Type: application/json",
        "content" => $data
    ]
];

// Send request to local Ollama API
$response = file_get_contents("http://localhost:11434/api/generate", false, stream_context_create($opts));

echo $response;
?>
