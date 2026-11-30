<?php

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Replace these with your actual values
$phoneNumberId = 'YOUR_PHONE_NUMBER_ID'; // From Meta Business Manager (e.g., "123456789012345")
$apiToken = 'YOUR_ACCESS_TOKEN'; // Permanent token from Meta Developer Dashboard
$apiUrl = "https://graph.facebook.com/v19.0/{$phoneNumberId}/register"; // Cloud API endpoint
$pin = '123456'; // Your 6-digit pin if two-step verification is enabled; optional

// Request body (cloud API uses a simpler payload)
$requestBody = [
    'messaging_product' => 'whatsapp',
    'pin' => $pin // Remove this if no two-step verification
];

// Initialize cURL
$ch = curl_init();

// Set cURL options
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($requestBody));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $apiToken
]);

// Execute the request
$response = curl_exec($ch);

// Check for errors
if ($response === false) {
    echo 'cURL Error: ' . curl_error($ch);
} else {
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($httpCode >= 200 && $httpCode < 300) {
        echo 'Success! Response: ' . $response;
    } else {
        echo 'Error! HTTP Status: ' . $httpCode . ' Response: ' . $response;
    }
}

// Close cURL session
curl_close($ch);

?>