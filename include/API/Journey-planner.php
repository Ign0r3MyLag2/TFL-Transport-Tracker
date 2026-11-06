
<?php

require_once __DIR__ . '/../private/config.php';

// Get submitted journey details
$date = $_POST['date'] ?? '';
$time = $_POST['time'] ?? '';
$timeIs = $_POST['time_is'] ?? 'departing';

// Validate time type
if (!in_array($timeIs, ['departing', 'arriving'], true)) {
    $timeIs = 'departing';
}

// Convert date and time to TfL API format
$tflDate = str_replace('-', '', $date);
$tflTime = str_replace(':', '', $time);

// These are the parameters for the TfL API
$params = [
    'date' => $tflDate,
    'time' => $tflTime,
    'timeIs' => $timeIs,
    'app_key' => TFL_API_KEY
];

$queryString = http_build_query($params);
?>
