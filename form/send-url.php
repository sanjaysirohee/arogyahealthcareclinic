<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);
ini_set('log_errors', '1');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$recipientNumber = isset($_GET['number']) ? ltrim(preg_replace('/\D+/', '', $_GET['number']), '0') : '';
if (strlen($recipientNumber) === 10) {
    $recipientNumber = '91' . $recipientNumber;
}

$messageText = isset($_GET['message']) ? trim($_GET['message']) : '';

if ($recipientNumber === '' || $messageText === '') {
    die("Error: Please provide both 'number' and 'message' in the URL parameters.");
}

// Duplicate message prevention check (30-second cooldown)
$requestKey = md5($recipientNumber . $messageText);
if (
    isset($_SESSION['last_sent_msg'], $_SESSION['last_sent_time']) &&
    $_SESSION['last_sent_msg'] === $requestKey &&
    (time() - $_SESSION['last_sent_time']) < 30
) {
    die("Message already sent recently. Skipping duplicate request.");
}

$apiKey = 'wsk_gwYsPspdthF4WmbECvnW0p8fdeC0YgGtnxQ93tpd';
$url    = 'https://crm.flowpilot.in.net/api/v1/messages';

$data = [
    'to'   => $recipientNumber,
    'type' => 'text',
    'text' => $messageText
];

$payload = json_encode($data);
if ($payload === false) {
    error_log('Flowpilot send-url.php failed: JSON encode error.');
    die("Failed to send message. Invalid message payload.");
}

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json'
    ],
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT        => 25
]);

$response  = curl_exec($ch);
$httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($response !== false && ($httpCode === 200 || $httpCode === 201)) {
    $_SESSION['last_sent_msg']  = $requestKey;
    $_SESSION['last_sent_time'] = time();
    echo "OTP_SENT";
} else {
    $detail = $response === false ? $curlError : 'HTTP Code: ' . $httpCode . ' | Response: ' . $response;
    error_log('Flowpilot send-url.php failed: ' . $detail);
    echo "Failed to send message. " . $detail;
}
?>