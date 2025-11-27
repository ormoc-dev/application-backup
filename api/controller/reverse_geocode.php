<?php
/**
 * Reverse Geocoding API
 * Converts latitude and longitude to a complete address
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../../config/database.php';

// Get parameters
$latitude = isset($_GET['lat']) ? floatval($_GET['lat']) : null;
$longitude = isset($_GET['lng']) ? floatval($_GET['lng']) : null;

if ($latitude === null || $longitude === null) {
    echo json_encode([
        'success' => false,
        'message' => 'Latitude and longitude are required'
    ]);
    exit;
}

// Use OpenStreetMap Nominatim for reverse geocoding (free, no API key needed)
$url = "https://nominatim.openstreetmap.org/reverse?format=json&lat={$latitude}&lon={$longitude}&addressdetails=1&zoom=18";

// Initialize cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'OBO-SYSTEMAD/1.0'); // Required by Nominatim
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200 || !$response) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch address from geocoding service'
    ]);
    exit;
}

$data = json_decode($response, true);

if (!$data || !isset($data['address'])) {
    echo json_encode([
        'success' => false,
        'message' => 'No address found for the given coordinates'
    ]);
    exit;
}

// Format address from response
$address = $data['address'];
$formattedAddress = [];

// Build address components
if (isset($address['house_number'])) {
    $formattedAddress[] = $address['house_number'];
}
if (isset($address['road']) || isset($address['street'])) {
    $formattedAddress[] = $address['road'] ?? $address['street'];
}
if (isset($address['suburb']) || isset($address['neighbourhood'])) {
    $formattedAddress[] = $address['suburb'] ?? $address['neighbourhood'];
}
if (isset($address['city']) || isset($address['town']) || isset($address['municipality'])) {
    $formattedAddress[] = $address['city'] ?? $address['town'] ?? $address['municipality'];
}
if (isset($address['state']) || isset($address['province'])) {
    $formattedAddress[] = $address['state'] ?? $address['province'];
}
if (isset($address['country'])) {
    $formattedAddress[] = $address['country'];
}

$fullAddress = implode(', ', $formattedAddress);

// If no formatted address, use display_name
if (empty($fullAddress) && isset($data['display_name'])) {
    $fullAddress = $data['display_name'];
}

echo json_encode([
    'success' => true,
    'address' => $fullAddress,
    'components' => [
        'building' => $address['house_number'] ?? '',
        'street' => $address['road'] ?? $address['street'] ?? '',
        'city' => $address['city'] ?? $address['town'] ?? $address['municipality'] ?? '',
        'state' => $address['state'] ?? $address['province'] ?? '',
        'country' => $address['country'] ?? ''
    ],
    'raw' => $data['display_name'] ?? ''
]);


