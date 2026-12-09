<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);
ini_set('log_errors', '1');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$vercode = trim((string)($_GET['vercode'] ?? ''));
if ($vercode === '' || !isset($_SESSION['vercode']) || (string)$_SESSION['vercode'] !== $vercode) {
    echo "INVALID_CAPTCHA";
    exit;
}

$phone = $_GET['phone'] ?? '';
$cleanPhone = ltrim(preg_replace('/\D+/', '', $phone), '0');

if ($cleanPhone === '') {
    echo "PHONE_MISSING";
    exit;
}

$countrycode = preg_replace('/\D+/', '', $_GET['countryCode'] ?? '91');
if ($countrycode === '') {
    $countrycode = '91';
}

$otp = (string)random_int(1000, 9999);
$_SESSION['otp'] = $otp;
$_SESSION['otp_time'] = time();

$otp_message = "OTP for Arogya Healthcare Clinic is: " . $otp . ". Please enter it to verify your number.";

$_GET['number']  = $countrycode . $cleanPhone;
$_GET['message'] = $otp_message;

require 'send-url.php';
?>