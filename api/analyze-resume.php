<?php
header('Content-Type: application/json');

// Get your Groq API key from config
$apiKey = require __DIR__ . '/../config/api.php';

if (empty($apiKey)) {
    http_response_code(500);
    echo json_encode([
        'error' => 'API key not configured. Please add your Groq API key to config/api.php'
    ]);
    exit;
}

// Get request body
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['resumeText']) || empty($input['resumeText'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing resume text']);
    exit;
}

$resumeText = $input['resumeText'];
$focusAreas = $input['focusAreas'] ?? [];

// Build prompt
$focusAreasText = !empty($focusAreas)
    ? "\n\nFocus areas: " . implode(', ', $focusAreas)
    : '';

$prompt = "You are an expert resume analyst. Analyze the following resume and provide detailed feedback.

IMPORTANT: You must return ONLY a raw JSON object with NO markdown, NO backticks, and NO markdown code fence. Return the JSON directly.

Resume Content:
{$resumeText}{$focusAreasText}

Analyze the resume across these dimensions: Impact & Metrics, ATS Keywords, Clarity, Formatting, Career Gaps, and Skills Section.

Return a JSON object with this exact structure:
{
  \"scores\": [
    { \"label\": \"Impact & Metrics\", \"value\": 75 },
    { \"label\": \"ATS Keywords\", \"value\": 82 },
    { \"label\": \"Clarity\", \"value\": 88 },
    { \"label\": \"Formatting\", \"value\": 90 },
    { \"label\": \"Career Gaps\", \"value\": 65 },
    { \"label\": \"Skills Section\", \"value\": 80 }
  ],
  \"feedback\": [
    { \"title\": \"Strong Action Verbs\", \"severity\": \"good\", \"summary\": \"Your resume uses powerful action verbs effectively.\", \"points\": [\"Started with 'Led', 'Implemented', 'Designed'\", \"These verbs convey leadership and ownership\"] },
    { \"title\": \"Missing Metrics\", \"severity\": \"warning\", \"summary\": \"Some accomplishments lack quantifiable results.\", \"points\": [\"Consider adding percentages or numbers\", \"e.g., 'Increased efficiency by 30%'\"] }
  ]
}

Provide 4-6 feedback items covering strengths (good), areas to improve (warning), and critical issues (critical). Severity must be exactly one of: \"good\", \"warning\", or \"critical\".";

// Call Groq API (OpenAI-compatible)
$ch = curl_init('https://api.groq.com/openai/v1/chat/completions');

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 60,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $apiKey,
        'content-type: application/json'
    ],
    CURLOPT_POSTFIELDS => json_encode([
        'model' => 'llama-3.3-70b-versatile',
        'temperature' => 0.7,
        'max_tokens' => 2000,
        'messages' => [
            [
                'role' => 'user',
                'content' => $prompt
            ]
        ]
    ])
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

// Output raw response for debugging
if ($httpCode !== 200) {
    http_response_code(500);
    echo json_encode(['error' => 'API Error: ' . $httpCode . ' - ' . $response]);
    exit;
}

$apiResponse = json_decode($response, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    echo json_encode(['error' => 'JSON decode error: ' . json_last_error_msg()]);
    exit;
}

if (!isset($apiResponse['choices'][0]['message']['content'])) {
    http_response_code(500);
    echo json_encode(['error' => 'Invalid API response format']);
    exit;
}

$content = $apiResponse['choices'][0]['message']['content'];

// Strip markdown code fences if present
$jsonStr = trim($content);
if (strpos($jsonStr, '```json') === 0) {
    $jsonStr = substr($jsonStr, 7);
}
if (strpos($jsonStr, '```') === 0) {
    $jsonStr = substr($jsonStr, 3);
}
if (substr($jsonStr, -3) === '```') {
    $jsonStr = substr($jsonStr, 0, -3);
}
$jsonStr = trim($jsonStr);

// Parse and validate JSON
$result = json_decode($jsonStr, true);

if (!$result) {
    error_log('JSON Parse Error - Content: ' . $jsonStr);
    http_response_code(500);
    echo json_encode(['error' => 'Failed to parse API response as JSON']);
    exit;
}

// Return success
http_response_code(200);
echo json_encode($result);
?>
