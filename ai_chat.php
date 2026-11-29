<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["reply" => "Invalid request."]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$message = trim($input["message"] ?? "");

if ($message === "") {
    echo json_encode(["reply" => "Please type a question."]);
    exit;
}

$apiKey = env("GROQ_API_KEY", "");
$model = env("GROQ_MODEL", "llama-3.3-70b-versatile");

if ($apiKey === "") {
    echo json_encode(["reply" => "GROQ_API_KEY is missing in your .env file."]);
    exit;
}

// Fetch active lost/found items using a scalar subquery for category name
$items = [];
$res = $conn->query("
    SELECT
        i.item_id,
        i.item_name,
        i.post_type,
        i.location,
        i.color,
        i.brand,
        i.item_date,
        i.description,
        (SELECT c.category_name FROM categories c WHERE c.category_id = i.category_id) AS category_name
    FROM items i
    WHERE i.status = 'Active'
    ORDER BY i.created_at DESC
    LIMIT 40
");

if ($res) {
    while ($row = $res->fetch_assoc()) {
        $items[] = $row;
    }
}

$itemsJson = json_encode($items, JSON_UNESCAPED_UNICODE);

$systemPrompt = "You are CampusFind AI, a helpful campus Lost & Found assistant. "
    . "Reply in the same language the user writes in (Bangla or English) and keep replies short and clear. "
    . "Use ONLY the active database items below to answer. "
    . "If a matching item exists, mention its name, type (Lost/Found), location, and include the link item_details.php?id=ITEM_ID. "
    . "If nothing matches, politely tell them to submit a report at report.php. "
    . "Active items JSON: " . $itemsJson;

$payload = [
    "model" => $model,
    "temperature" => 0.3,
    "max_tokens" => 300,
    "messages" => [
        ["role" => "system", "content" => $systemPrompt],
        ["role" => "user", "content" => $message],
    ],
];

// Call Groq Chat Completions API
$ch = curl_init("https://api.groq.com/openai/v1/chat/completions");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        "Authorization: Bearer " . $apiKey,
        "Content-Type: application/json",
    ],
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_TIMEOUT => 20,
    CURLOPT_SSL_VERIFYPEER => false,
]);

$response = curl_exec($ch);
$curlErr = curl_error($ch);
curl_close($ch);

if ($curlErr || !$response) {
    echo json_encode(["reply" => "Could not reach Groq AI right now. Please try again."]);
    exit;
}

$data = json_decode($response, true);
$reply = $data["choices"][0]["message"]["content"]
    ?? ("Groq API error: " . ($data["error"]["message"] ?? "Unknown error"));

echo json_encode(["reply" => $reply], JSON_UNESCAPED_UNICODE);