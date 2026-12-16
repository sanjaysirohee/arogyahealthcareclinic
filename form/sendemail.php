<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);
ini_set('log_errors', '1');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_POST['vercode'])) {
    if (empty($_SESSION['vercode']) || (string)$_SESSION['vercode'] !== trim((string)$_POST['vercode'])) {
        die("<script>alert('Invalid Verification Code'); history.back();</script>");
    }
}

$isContactPage = isset($_GET['iscontactpage']) && $_GET['iscontactpage'] === 'true';

// Verify WhatsApp OTP only when submitted from Contact Form (which has the OTP modal)
if ($isContactPage) {
    $enteredotp = trim((string)($_POST['otpHidden'] ?? ''));
    if (!isset($_SESSION['otp']) || $enteredotp === '' || (string)$_SESSION['otp'] !== $enteredotp) {
        die('<script>alert("OTP is not Valid. Try Again"); history.back();</script>');
    }
    unset($_SESSION['otp'], $_SESSION['otp_time']);
}

require_once __DIR__ . '/config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit();
}

if (!$isContactPage) {
    $userName     = trim((string)($_POST['full_name'] ?? ''));
    $senderEmail  = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_SANITIZE_EMAIL);
    $country_code = trim((string)($_POST['countryCode'] ?? '+91'));
    $userPhone    = trim((string)($_POST['phoneno'] ?? ''));
    $services     = trim((string)($_POST['services'] ?? ''));
    $message      = preg_replace("/(From:|To:|BCC:|CC:|Subject:|Content-Type:)/i", "", trim((string)($_POST['message'] ?? '')));
    $doctors      = trim((string)($_POST['doctors'] ?? ''));
    $app_date     = trim((string)($_POST['app_date'] ?? ''));
    $app_time     = trim((string)($_POST['app_time'] ?? ''));
    $vpage_name   = trim((string)($_POST['vpage_name'] ?? ''));
    $vpage_url    = trim((string)($_POST['vpage_url'] ?? ''));

    $userEmailBody =
        "<p>Dear <b>" . htmlspecialchars($userName) . "</b>,</p>
         <p>Thank you for Booking Appointment with <b>Arogya Healthcare Clinic</b>. We have received your appointment date and time. If you have any query feel free to contact us on our Email or Helpline number</p>
         <p><b>Your Message:</b><br>" . nl2br(htmlspecialchars($message)) . "</p>
         <br><p>Best regards,<br><b>Arogya Healthcare Clinic Team</b></p>";

    $AdminMessage =
        "<h3> New Appointment Booked at Arogya Healthcare Clinic </h3>
         <h3> " . htmlspecialchars($userName) . " has a Query</h3>
         <p><b>Name:</b> " . htmlspecialchars($userName) . "</p>
         <p><b>Phone no:</b> " . htmlspecialchars($country_code . ' ' . $userPhone) . "</p>
         <p><b>Email:</b> " . htmlspecialchars($senderEmail) . "</p>
         <p><b>Service:</b> " . htmlspecialchars($services) . "</p>
         <p><b>Doctor:</b> " . htmlspecialchars($doctors) . "</p>
         <p><b>Appointment Date:</b> " . htmlspecialchars($app_date) . "</p>
         <p><b>Appointment Time:</b> " . htmlspecialchars($app_time) . "</p>
         <p><b>Message from " . htmlspecialchars($userName) . ":</b><br>" . nl2br(htmlspecialchars($message)) . "</p>
         <p> Check Arogya healthcare clinic Admin for full client information</p>";

    $isValidEmail     = !empty($senderEmail) && filter_var($senderEmail, FILTER_VALIDATE_EMAIL);
    $mailadminsubject = "New Appointment Booked";
    $mailusersubject  = "Your Appointment is Booked";

    $stmt = $conn->prepare("INSERT INTO req_query_table (full_name, email, countrycode, phone_number, services, message, doctors, appointment_date, appointment_time, vpage_name, vpage_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("sssssssssss", $userName, $senderEmail, $country_code, $userPhone, $services, $message, $doctors, $app_date, $app_time, $vpage_name, $vpage_url);
        if (!$stmt->execute()) {
            error_log("Database Error (req_query_table): " . $stmt->error);
        }
        $stmt->close();
    } else {
        error_log("Database Prepare Error (req_query_table): " . $conn->error);
    }
} else {
    $userName     = trim((string)($_POST['name'] ?? ''));
    $senderEmail  = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_SANITIZE_EMAIL);
    $country_code = trim((string)($_POST['countryCode'] ?? '+91'));
    $userPhone    = trim((string)($_POST['phone'] ?? ''));
    $subject      = trim((string)($_POST['subject'] ?? ''));
    $message      = preg_replace("/(From:|To:|BCC:|CC:|Subject:|Content-Type:)/i", "", trim((string)($_POST['message'] ?? '')));
    $vpage_name   = trim((string)($_POST['vpage_name'] ?? ''));
    $vpage_url    = trim((string)($_POST['vpage_url'] ?? ''));

    $userEmailBody =
        "<p>Dear <b>" . htmlspecialchars($userName) . "</b>,</p>
         <p>Thank you for reaching out to <b>Arogya Healthcare Clinic</b>. We have received your message and will get back to you soon.</p>
         <p><b>Your Message:</b><br>" . nl2br(htmlspecialchars($message)) . "</p>
         <br><p>Best regards,<br><b>Arogya Healthcare Clinic Team</b></p>";

    $AdminMessage =
        "<h3> New Message from Arogya Healthcare clinic </h3>
         <h3> " . htmlspecialchars($userName) . " has a Query</h3>
         <p><b>Name:</b> " . htmlspecialchars($userName) . "</p>
         <p><b>Phone no:</b> " . htmlspecialchars($country_code . ' ' . $userPhone) . "</p>
         <p><b>Email:</b> " . htmlspecialchars($senderEmail) . "</p>
         <p><b>Message from " . htmlspecialchars($userName) . ":</b><br>" . nl2br(htmlspecialchars($message)) . "</p>
         <p> Check Arogya healthcare clinic Admin for full client information</p>";

    $mailadminsubject = "New Client Contacted";
    $mailusersubject  = "Welcome to Arogya Healthcare Clinic";
    $isValidEmail     = !empty($senderEmail) && filter_var($senderEmail, FILTER_VALIDATE_EMAIL);

    $stmt = $conn->prepare("INSERT INTO contact_table (full_name, email, countryCode, phone_number, subject, message, pagename, pageurl) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("ssssssss", $userName, $senderEmail, $country_code, $userPhone, $subject, $message, $vpage_name, $vpage_url);
        if (!$stmt->execute()) {
            error_log("Database Error (contact_table): " . $stmt->error);
        }
        $stmt->close();
    } else {
        error_log("Database Prepare Error (contact_table): " . $conn->error);
    }
}

$conn->close();

// 1. Send Emails via PHPMailer (isolated so SMTP failure never blocks WhatsApp)
$sendClinicMail = function ($toEmail, $toName, $mailSubject, $mailBody, $replyToEmail = '', $replyToName = '') {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'mail.arogyahealthcareclinic.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'emails@arogyahealthcareclinic.com';
        $mail->Password   = 'ahc.pwd@121';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->Timeout    = 10;
        $mail->CharSet    = 'UTF-8';
        $mail->isHTML(true);
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true
            ]
        ];

        $mail->setFrom('emails@arogyahealthcareclinic.com', "Arogya Healthcare Clinic");
        if ($replyToEmail !== '') {
            $mail->addReplyTo($replyToEmail, $replyToName);
        }
        $mail->addAddress($toEmail, $toName);
        $mail->Subject = $mailSubject;
        $mail->Body    = $mailBody;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Arogya Mailer Error ({$toEmail}): " . $mail->ErrorInfo);
        return false;
    }
};

$sendClinicMail(
    'emails@arogyahealthcareclinic.com',
    "Admin",
    $mailadminsubject,
    $AdminMessage,
    $isValidEmail ? $senderEmail : '',
    $userName
);

if ($isValidEmail) {
    $sendClinicMail($senderEmail, $userName, $mailusersubject, $userEmailBody);
}

// 2. Flowpilot WhatsApp Delivery
$cleanCode  = preg_replace('/\D+/', '', $country_code);
$cleanPhone = ltrim(preg_replace('/\D+/', '', $userPhone), '0');

if ($cleanPhone === '') {
    $userRecipientNumber = '';
} elseif (strlen($cleanPhone) === 10) {
    $userRecipientNumber = ($cleanCode !== '' ? $cleanCode : '91') . $cleanPhone;
} else {
    $userRecipientNumber = $cleanPhone;
}

$adminRecipientNumber = '917292001010';

if ($isContactPage) {
    $adminwhatsappText = "🚨 New Contact Inquiry:\n👤 Name: " . $userName
        . "\n📧 Email: " . $senderEmail
        . "\n📱 Phone: " . $country_code . " " . $userPhone
        . "\n📝 Subject: " . $subject
        . "\n💬 Message: " . $message;
    $userwhatsappText = "Hi " . $userName . ", thank you for contacting Arogya Healthcare Clinic! We have received your inquiry and will get back to you soon.";
} else {
    $adminwhatsappText = "🚨 New Appointment Booked:\n👤 Name: " . $userName
        . "\n📧 Email: " . $senderEmail
        . "\n📱 Phone: " . $country_code . " " . $userPhone
        . "\n🩺 Service: " . $services
        . "\n👨‍⚕️ Doctor: " . $doctors
        . "\n📅 Date: " . $app_date
        . "\n🕒 Time: " . $app_time
        . "\n💬 Message: " . $message;
    $userwhatsappText = "Hi " . $userName . ", we have received your appointment request for " . $app_date . " at " . $app_time . ". Arogya Healthcare Clinic will contact you to confirm.";
}

$whatsappMessages = [
    ['recipient' => 'admin', 'to' => $adminRecipientNumber, 'text' => $adminwhatsappText],
    ['recipient' => 'user',  'to' => $userRecipientNumber,  'text' => $userwhatsappText]
];

$apiKey = 'wsk_gwYsPspdthF4WmbECvnW0p8fdeC0YgGtnxQ93tpd';
$url    = 'https://crm.flowpilot.in.net/api/v1/messages';
$whatsappDeliveryFailed = false;

if (!function_exists('curl_init')) {
    error_log('Arogya Flowpilot WhatsApp failed: PHP cURL extension is not available.');
    $whatsappDeliveryFailed = true;
} else {
    foreach ($whatsappMessages as $whatsappMessage) {
        if ($whatsappMessage['to'] === '') {
            error_log('Arogya Flowpilot WhatsApp failed: missing ' . $whatsappMessage['recipient'] . ' recipient number.');
            $whatsappDeliveryFailed = true;
            continue;
        }

        $payload = json_encode([
            'to'   => $whatsappMessage['to'],
            'type' => 'text',
            'text' => $whatsappMessage['text']
        ]);

        if ($payload === false) {
            error_log('Arogya Flowpilot WhatsApp failed: JSON encode error for ' . $whatsappMessage['recipient']);
            $whatsappDeliveryFailed = true;
            continue;
        }

        $ch = curl_init($url);
        if ($ch === false) {
            error_log('Arogya Flowpilot WhatsApp failed: curl_init failed for ' . $whatsappMessage['recipient']);
            $whatsappDeliveryFailed = true;
            continue;
        }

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

        error_log('Flowpilot WA Raw [' . $whatsappMessage['recipient'] . '] to=' . $whatsappMessage['to'] . ' code=' . $httpCode . ' err=' . $curlError . ' resp=' . (string)$response);

        $decoded = is_string($response) ? json_decode($response, true) : null;
        $apiReportedFailure = is_array($decoded) && (
            (isset($decoded['status']) && strtolower((string)$decoded['status']) === 'failed') ||
            (isset($decoded['success']) && $decoded['success'] === false)
        );

        if ($response === false || $httpCode < 200 || $httpCode >= 300 || $apiReportedFailure) {
            $detail = $response === false ? $curlError : ('HTTP ' . $httpCode . ' | ' . (string)$response);
            error_log('Arogya Flowpilot WhatsApp failed for ' . $whatsappMessage['recipient'] . ': ' . $detail);
            $whatsappDeliveryFailed = true;
        }
    }
}

$confirmationMessage = $whatsappDeliveryFailed
    ? 'Your request was received, but WhatsApp notifications could not be delivered. Please contact the clinic if needed.'
    : 'Thank you! Your message has been sent successfully.';

echo '<script>alert(' . json_encode($confirmationMessage) . '); window.location="../thankyou";</script>';