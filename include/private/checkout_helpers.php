<?php
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function journeyTime($value): string {
    if (!$value) return 'Unavailable';
    try {
        return (new DateTimeImmutable($value, new DateTimeZone('Europe/London')))
            ->setTimezone(new DateTimeZone('Europe/London'))->format('d M Y, H:i');
    } catch (Exception $exception) { return 'Unavailable'; }
}
function bookingDetails(array $booking): array {
    $legs = is_array($booking['legs'] ?? null) ? $booking['legs'] : [];
    $first = $legs ? reset($legs) : [];
    $last = $legs ? end($legs) : [];
    $booking['from'] = $booking['from'] ?? $first['from'] ?? $booking['from_id'] ?? 'Unavailable';
    $booking['to'] = $booking['to'] ?? $last['to'] ?? $booking['to_id'] ?? 'Unavailable';
    $booking['legs'] = $legs;
    $fare = $booking['fare_pence'] ?? null;
    $booking['fare_pence'] = is_numeric($fare) && $fare >= 0 && $fare <= 99999999
        ? (int)$fare : null;
    return $booking;
}
function fareText(array $booking): string {
    return $booking['fare_pence'] === null ? 'Unavailable' : '£' . number_format($booking['fare_pence'] / 100, 2);
}
