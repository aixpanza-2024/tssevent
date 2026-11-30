<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Replace these with your actual values
$accountSid = 'YOUR_TWILIO_ACCOUNT_SID'; // Your Twilio Account SID
$authToken = 'YOUR_TWILIO_AUTH_TOKEN';   // Your Twilio Auth Token
$apiUrl = 'https://api.twilio.com/2010-04-01/Accounts/' . $accountSid . '/Messages.json'; // Twilio endpoint for messaging (adjust if /v1/account is custom)

// Request body for WhatsApp number verification
$requestBody = [
    'cc' => '91', // Country code (e.g., "91" for India)
    'phone_number' => '6238709056', // Phone number without country code
    'method' => 'sms', // Verification method (sms or voice)
    'cert' => 'Cm0KKQixgp2HmOKDAhIGZW50OndhIhBTd2F5YW12YXJhIFNpbGtzUJ+98L0GGkDoYaI3665ZfDECj58iJgtyGtgXn4vCrrreDtCoCjLiNqpe2WoBANlxdD1TN/vyEN07FymrAJcxUOWkgRv9ATUFEi9teF/Hi4q6nvFasruZqm8qnV3k7FzA9gXZcXH1ixz8W3A/XyuXnkjSxxDKz1o/AQ==', // Base64-encoded verified name certificate
    //'pin' => '123456' 6-digit PIN if two-step verification is enabled (optional, remove if not needed)
];

// Initialize cURL
$ch = curl_init();

// Set cURL options
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($requestBody)); // Twilio typically uses form-encoded data
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/x-www-form-urlencoded' // Twilio uses this format
]);
curl_setopt($ch, CURLOPT_USERPWD, $accountSid . ':' . $authToken); // Basic authentication for Twilio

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