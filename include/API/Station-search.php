<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Load global configuration
require_once __DIR__ . '/../private/config.php';

// Get station search query
$query = trim($_GET['q'] ?? '');

if (mb_strlen($query) < 2 || mb_strlen($query) > 100) {
    echo json_encode([]);
    exit;
}

// Supported transport modes
$modes = [
    'tube',
    'dlr',
    'overground',
    'elizabeth-line',
    'national-rail',
    'tram'
];

// Build API request
$url = rtrim(TFL_API_URL, '/') . '/StopPoint/Search/'
    . rawurlencode($query)
    . '?' . http_build_query([
        'modes' => implode(',', $modes),
        'maxResults' => 20,
        'includeHubs' => 'false',
        'app_key' => TFL_API_KEY
    ]);

// Initialise cURL
$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json'
    ]
]);

$response = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);

curl_close($ch);

// Handle API errors
if ($response === false || $status !== 200) {
    error_log('TfL API error: HTTP ' . $status . ' ' . $error);

    http_response_code(502);

    echo json_encode([
        'error' => 'Unable to retrieve stations'
    ]);

    exit;
}

// Decode API response
$data = json_decode($response, true);

if (!is_array($data)) {
    http_response_code(502);

    echo json_encode([
        'error' => 'Invalid response from TfL API'
    ]);

    exit;
}

// Extract station data
$stations = [];

foreach (($data['matches'] ?? []) as $station) {

    if (empty($station['id']) || empty($station['name'])) {
        continue;
    }

    $stations[] = [
        'id' => $station['id'],
        'name' => $station['name']
    ];
}

// Return station suggestions
echo json_encode($stations);
?>