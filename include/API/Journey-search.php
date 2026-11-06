
<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../private/config.php';

function sendResponse(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');

    sendResponse(405, [
        'success' => false,
        'message' => 'Method not allowed.'
    ]);
}

// Accept JSON or normal form submissions
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';

if (stripos($contentType, 'application/json') !== false) {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!is_array($input)) {
        sendResponse(400, [
            'success' => false,
            'message' => 'Invalid JSON request.'
        ]);
    }
} else {
    $input = $_POST;
}

// Retrieve input fields
$fromId = trim((string)($input['from_id'] ?? ''));
$toId = trim((string)($input['to_id'] ?? ''));
$date = trim((string)($input['date'] ?? ''));
$time = trim((string)($input['time'] ?? ''));
$timeIs = trim((string)($input['time_is'] ?? 'departing'));

// Validate fields
if (!$fromId || !$toId || !$date || !$time) {
    sendResponse(400, [
        'success' => false,
        'message' => 'Please complete all journey fields.'
    ]);
}

if (
    !preg_match('/^[A-Za-z0-9_-]+$/', $fromId) ||
    !preg_match('/^[A-Za-z0-9_-]+$/', $toId)
) {
    sendResponse(400, [
        'success' => false,
        'message' => 'Invalid station selected.'
    ]);
}

if ($fromId === $toId) {
    sendResponse(400, [
        'success' => false,
        'message' => 'Departure and destination cannot be the same.'
    ]);
}

if (!in_array($timeIs, ['departing', 'arriving'], true)) {
    sendResponse(400, [
        'success' => false,
        'message' => 'Invalid time selection.'
    ]);
}

// Validate date
$dateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
    sendResponse(400, [
        'success' => false,
        'message' => 'Invalid date.'
    ]);
}

// Validate time
$timeObject = DateTimeImmutable::createFromFormat('!H:i', $time);

if (!$timeObject || $timeObject->format('H:i') !== $time) {
    sendResponse(400, [
        'success' => false,
        'message' => 'Invalid time.'
    ]);
}

// Convert to TfL format
$tflDate = $dateObject->format('Ymd');
$tflTime = $timeObject->format('Hi');

// Check API key
if (!defined('TFL_API_KEY') || !TFL_API_KEY) {
    error_log('TfL API key missing.');

    sendResponse(500, [
        'success' => false,
        'message' => 'Journey planner configuration error.'
    ]);
}

// Build API request
$params = [
    'date' => $tflDate,
    'time' => $tflTime,
    'timeIs' => $timeIs,
    'app_key' => TFL_API_KEY
];

$url = 'https://api.tfl.gov.uk/Journey/JourneyResults/'
    . rawurlencode($fromId)
    . '/to/'
    . rawurlencode($toId)
    . '?'
    . http_build_query($params);

// Contact TfL
$ch = curl_init();

if ($ch === false) {
    sendResponse(500, [
        'success' => false,
        'message' => 'Unable to initialise journey search.'
    ]);
}

curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json'
    ]
]);

$response = curl_exec($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);

curl_close($ch);

if ($response === false) {
    error_log('TfL connection error: ' . $error);

    sendResponse(502, [
        'success' => false,
        'message' => 'Unable to contact TfL.'
    ]);
}

$data = json_decode($response, true);

if ($httpCode !== 200 || !is_array($data)) {
    error_log('TfL API error. HTTP status: ' . $httpCode);

    sendResponse(502, [
        'success' => false,
        'message' => $httpCode === 429
            ? 'Too many requests. Please try again shortly.'
            : 'Unable to retrieve journeys.'
    ]);
}

// Extract journeys
$journeys = $data['journeys'] ?? [];

if (!is_array($journeys)) {
    $journeys = [];
}

// Return JSON directly to browser
sendResponse(200, [
    'success' => true,
    'search' => [
        'from_id' => $fromId,
        'to_id' => $toId,
        'date' => $date,
        'time' => $time,
        'time_is' => $timeIs
    ],
    'count' => count($journeys),
    'journeys' => $journeys
]);