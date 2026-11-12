
<?php

session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, [
        'success' => false,
        'message' => 'Method not allowed.'
    ]);
}

// Only accept same-origin AJAX requests
if (
    ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin')
    !== 'same-origin'
    && ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')
    !== 'none'
) {
    respond(403, [
        'success' => false,
        'message' => 'Invalid request origin.'
    ]);
}

// Load configuration
$configPath = __DIR__ . '/../private/config.php';

if (!is_file($configPath)) {
    respond(500, [
        'success' => false,
        'message' => 'Configuration unavailable.'
    ]);
}

require_once $configPath;

if (!defined('TFL_API_KEY') || !TFL_API_KEY) {
    respond(500, [
        'success' => false,
        'message' => 'TfL API is not configured.'
    ]);
}

// Read JSON
$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    respond(400, [
        'success' => false,
        'message' => 'Invalid booking request.'
    ]);
}

// Validate search details
$fromId = $input['from_id'] ?? '';
$toId = $input['to_id'] ?? '';
$date = $input['date'] ?? '';
$time = $input['time'] ?? '';
$timeIs = $input['time_is'] ?? 'departing';
$journeyIndex = $input['journey_index'] ?? null;
$departure = $input['departure'] ?? '';
$arrival = $input['arrival'] ?? '';

if (
    !is_string($fromId) ||
    !is_string($toId) ||
    !preg_match('/^[A-Za-z0-9_-]+$/', $fromId) ||
    !preg_match('/^[A-Za-z0-9_-]+$/', $toId) ||
    $fromId === $toId
) {
    respond(400, [
        'success' => false,
        'message' => 'Invalid stations.'
    ]);
}

if (
    !is_string($date) ||
    !is_string($time) ||
    !is_string($timeIs) ||
    !is_string($departure) ||
    !is_string($arrival) ||
    !in_array($timeIs, ['departing', 'arriving'], true)
) {
    respond(400, [
        'success' => false,
        'message' => 'Invalid journey details.'
    ]);
}

$dateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
$timeObject = DateTimeImmutable::createFromFormat('!H:i', $time);

if (
    !$dateObject ||
    $dateObject->format('Y-m-d') !== $date ||
    !$timeObject ||
    $timeObject->format('H:i') !== $time
) {
    respond(400, [
        'success' => false,
        'message' => 'Invalid journey date or time.'
    ]);
}

if (
    !is_int($journeyIndex) ||
    $journeyIndex < 0 ||
    $journeyIndex > 20
) {
    respond(400, [
        'success' => false,
        'message' => 'Invalid journey selection.'
    ]);
}

// Query TfL again rather than trusting browser data
$params = [
    'date' => $dateObject->format('Ymd'),
    'time' => $timeObject->format('Hi'),
    'timeIs' => $timeIs,
    'app_key' => TFL_API_KEY
];

$url = 'https://api.tfl.gov.uk/Journey/JourneyResults/'
    . rawurlencode($fromId)
    . '/to/'
    . rawurlencode($toId)
    . '?'
    . http_build_query($params);

$ch = curl_init();

if ($ch === false) {
    respond(500, [
        'success' => false,
        'message' => 'Unable to initialise booking.'
    ]);
}

curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json'
    ]
]);

$response = curl_exec($ch);
$status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

if ($response === false || $status !== 200) {
    respond(502, [
        'success' => false,
        'message' => 'Unable to verify the journey with TfL.'
    ]);
}

$data = json_decode($response, true);
$journeys = is_array($data) ? ($data['journeys'] ?? []) : [];

if (!is_array($journeys)) {
    respond(502, [
        'success' => false,
        'message' => 'Invalid TfL response.'
    ]);
}

// Find the exact journey selected
$selectedJourney = null;

foreach ($journeys as $index => $journey) {
    if (
        $index === $journeyIndex &&
        ($journey['startDateTime'] ?? null) === $departure &&
        ($journey['arrivalDateTime'] ?? null) === $arrival
    ) {
        $selectedJourney = $journey;
        break;
    }
}

if ($selectedJourney === null) {
    respond(409, [
        'success' => false,
        'message' => 'This journey may have changed. Please search again.'
    ]);
}

// Convert selected route into a session record
$legs = [];

foreach (($selectedJourney['legs'] ?? []) as $leg) {
    $legs[] = [
        'mode' => $leg['mode']['name'] ?? null,
        'line' => $leg['routeOptions'][0]['name'] ?? null,
        'from' => $leg['departurePoint']['commonName'] ?? null,
        'to' => $leg['arrivalPoint']['commonName'] ?? null,
        'duration' => $leg['duration'] ?? null
    ];
}

$totalCost = $selectedJourney['fare']['totalCost'] ?? null;

// Store only the selected journey
$_SESSION['selected_journey'] = [
    'from_id' => $fromId,
    'to_id' => $toId,
    'date' => $date,
    'time' => $time,
    'time_is' => $timeIs,
    'departure' => $selectedJourney['startDateTime'],
    'arrival' => $selectedJourney['arrivalDateTime'],
    'duration' => $selectedJourney['duration'] ?? null,
    'fare_pence' => is_numeric($totalCost)
        ? (int)$totalCost
        : null,
    'legs' => $legs,
    'selected_at' => time()
];

respond(200, [
    'success' => true,
    'message' => 'Journey selected successfully.',
    'redirect' => 'tickets/checkout.php'
]);
