<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST" || empty($_FILES["image"]["tmp_name"])) {
    echo json_encode(["error" => "Please select an image first."]);
    exit;
}

$apiKey = trim((string)env("GEMINI_API_KEY", ""));
if ($apiKey === "") {
    echo json_encode(["error" => "GEMINI_API_KEY is missing in .env."]);
    exit;
}

// Validate image type and size (max 5 MB)
$tmpPath = $_FILES["image"]["tmp_name"];
$mime = mime_content_type($tmpPath);
$allowed = ["image/jpeg", "image/png", "image/webp"];
if (!in_array($mime, $allowed, true) || $_FILES["image"]["size"] > 5 * 1024 * 1024) {
    echo json_encode(["error" => "Please upload a JPG, PNG, or WEBP image under 5 MB."]);
    exit;
}

// Load available categories from database
$categories = [];
$res = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $categories[] = $row;
    }
}

$base64 = base64_encode(file_get_contents($tmpPath));

$prompt = "Analyze this campus lost-or-found item photo. Return ONLY valid JSON with these exact keys: "
    . '{"item_name":"short item name","category_id":0,"description":"2-3 clear sentences describing the item, color, brand, and visible details"}. '
    . "Pick category_id ONLY from this list: " . json_encode($categories);

// Try Gemini vision models in order
$models = [
    "gemini-3.5-flash-lite",
    "gemini-3.5-flash",
    "gemini-2.5-flash",
];

$lastError = "Could not analyze image.";
foreach ($models as $model) {
    $url = "https://generativelanguage.googleapis.com/v1beta/models/" . $model . ":generateContent?key=" . urlencode($apiKey);

    $payload = [
        "contents" => [[
            "parts" => [
                [
                    "inline_data" => [
                        "mime_type" => $mime,
                        "data" => $base64,
                    ],
                ],
                ["text" => $prompt],
            ],
        ]],
        "generationConfig" => [
            "temperature" => 0.2,
            "responseMimeType" => "application/json",
        ],
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $response = curl_exec($ch);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($curlErr) {
        $lastError = $curlErr;
        continue;
    }

    $data = json_decode((string)$response, true);
    $raw = $data["candidates"][0]["content"]["parts"][0]["text"] ?? "";
    if ($raw !== "" && preg_match('/\{.*\}/s', $raw, $m)) {
        $parsed = json_decode($m[0], true);
        if (is_array($parsed)) {
            echo json_encode($parsed, JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    if (!empty($data["error"]["message"])) {
        $lastError = $data["error"]["message"];
    }
}

echo json_encode(["error" => $lastError]);