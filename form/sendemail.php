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

require 'config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

if (!$isContactPage) {
    $userName     = isset($_POST['full_name']) ? preg_replace("/[^\s\S\.\-\_\@a-zA-Z0-9]/", "", $_POST['full_name']) : "";
    $senderEmail  = isset($_POST['email']) ? preg_replace("/[^\.\-\_\@a-zA-Z0-9]/", "", $_POST['email']) : "";
    $country_code = isset($_POST['countryCode']) ? preg_replace("/[^\s\S\.\-\_\@a-zA-Z0-9]/", "", $_POST['countryCode']) : "";
    $userPhone    = isset($_POST['phoneno']) ? preg_replace("/[^\s\S\.\-\_\@a-zA-Z0-9]/", "", $_POST['phoneno']) : "";
    $services     = isset($_POST['services']) ? preg_replace("/[^\s\S\.\-\_\@a-zA-Z0-9]/", "", $_POST['services']) : "";
    $message      = isset($_POST['message']) ? preg_replace("/(From:|To:|BCC:|CC:|Subject:|Content-Type:)/", "", $_POST['message']) : "";
    $doctors      = isset($_POST['doctors']) ? preg_replace("/[^\s\S\.\-\_\@a-zA-Z0-9]/", "", $_POST['doctors']) : "";
    $app_date     = isset($_POST['app_date']) ? preg_replace("/[^\s\S\.\-\_\@a-zA-Z0-9]/", "", $_POST['app_date']) : "";
    $app_time     = isset($_POST['app_time']) ? preg_replace("/[^\s\S\.\-\_\@a-zA-Z0-9]/", "", $_POST['app_time']) : "";
    $vpage_name   = isset($_POST['vpage_name']) ? preg_replace("/[^\s\S\.\-\_\@a-zA-Z0-9]/", "", $_POST['vpage_name']) : "";
    $vpage_url    = isset($_POST['vpage_url']) ? preg_replace("/[^\s\S\.\-\_\@a-zA-Z0-9]/", "", $_POST['vpage_url']) : "";

    $userEmailBody =
        "<p>Dear <b>{$userName}</b>,</p>
         <p>Thank you for Booking Appointment with <b>Arogya Healthcare Clinic</b>. We have received your appointment date and time on {$app_date} at {$app_time}. If you have any query feel free to contact us on our Email or Helpline number</p>
         <p><b>Your Doctor:</b><br>" . $doctors . "</p>
         <p><b>Your Service:</b><br>" . $services . "</p>
         <p><b>Your Message:</b><br>" . nl2br(htmlspecialchars($message)) . "</p>
         <br><p>Best regards,<br><b>Arogya Healthcare Clinic Team</b></p>";

    $AdminMessage =
        "<h3> New Appointment Booked at Arogya Healthcare Clinic </h3>
         <h3> {$userName} has a Query</h3>
         <p><b>Name:</b> {$userName}</p>
         <p><b>Phone no:</b> {$userPhone}</p>
         <p><b>Email:</b> {$senderEmail}</p>
         <p><b>Service:</b> {$services}</p>
         <p><b>Doctor:</b> {$doctors}</p>
         <p><b>Appointment Date:</b> {$app_date}</p>
         <p><b>Appointment Time:</b> {$app_time}</p>
         <p><b>Message from {$userName}:</b><br>" . nl2br(htmlspecialchars($message)) . "</p>
         <p> Check Arogya healthcare clinic Admin for full client information</p>";

    $isValidEmail     = !empty($senderEmail) && filter_var($senderEmail, FILTER_VALIDATE_EMAIL);
    $mailadminsubject = "New Appointment Booked";
    $mailusersubject  = "Your Appointment is Booked";

    // Save data to database
    $stmt = $conn->prepare("INSERT INTO req_query_table (full_name, email, countrycode, phone_number, services, message, doctors, appointment_date, appointment_time, vpage_name, vpage_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssssss", $userName, $senderEmail, $country_code, $userPhone, $services, $message, $doctors, $app_date, $app_time, $vpage_name, $vpage_url);
} else {
    $userName     = isset($_POST['name']) ? preg_replace("/[^\s\S\.\-\_\@a-zA-Z0-9]/", "", $_POST['name']) : "";
    $senderEmail  = isset($_POST['email']) ? preg_replace("/[^\.\-\_\@a-zA-Z0-9]/", "", $_POST['email']) : "";
    $country_code = isset($_POST['countryCode']) ? preg_replace("/[^\s\S\.\-\_\@a-zA-Z0-9]/", "", $_POST['countryCode']) : "";
    $userPhone    = isset($_POST['phone']) ? preg_replace("/[^\s\S\.\-\_\@a-zA-Z0-9]/", "", $_POST['phone']) : "";
    $subject      = isset($_POST['subject']) ? preg_replace("/[^\s\S\.\-\_\@a-zA-Z0-9]/", "", $_POST['subject']) : "";
    $message      = isset($_POST['message']) ? preg_replace("/(From:|To:|BCC:|CC:|Subject:|Content-Type:)/", "", $_POST['message']) : "";
    $vpage_name   = isset($_POST['vpage_name']) ? preg_replace("/[^\s\S\.\-\_\@a-zA-Z0-9]/", "", $_POST['vpage_name']) : "";
    $vpage_url    = isset($_POST['vpage_url']) ? preg_replace("/[^\s\S\.\-\_\@a-zA-Z0-9]/", "", $_POST['vpage_url']) : "";

    $userEmailBody =
        "<p>Dear <b>{$userName}</b>,</p>
         <p>Thank you for reaching out to <b>Arogya Healthcare Clinic</b>. We have received your message and will get back to you soon.</p>
         <p><b>Your Message:</b><br>" . nl2br(htmlspecialchars($message)) . "</p>
         <br><p>Best regards,<br><b>Arogya Healthcare Clinic Team</b></p>";

    $AdminMessage =
        "<h3> New Message from Arogya Healthcare clinic </h3>
         <h3> {$userName} has a Query</h3>
         <p><b>Name:</b> {$userName}</p>
         <p><b>Phone no:</b> {$userPhone}</p>
         <p><b>Email:</b> {$senderEmail}</p>
         <p><b>Message from {$userName}:</b><br>" . nl2br(htmlspecialchars($message)) . "</p>
         <p> Check Arogya healthcare clinic Admin for full client information</p>";

    $mailadminsubject = "New Client Contacted";
    $mailusersubject  = "Welcome to Arogya Healthcare Clinic";
    $isValidEmail     = !empty($senderEmail) && filter_var($senderEmail, FILTER_VALIDATE_EMAIL);

    // Save data to database
    $stmt = $conn->prepare("INSERT INTO contact_table (full_name, email, countryCode, phone_number, subject, message, pagename, pageurl) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $userName, $senderEmail, $country_code, $userPhone, $subject, $message, $vpage_name, $vpage_url);
}

if (!$stmt->execute()) {
    error_log("Database Error: " . $stmt->error);
}

$stmt->close();
$conn->close();

try {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = 'mail.arogyahealthcareclinic.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'emails@arogyahealthcareclinic.com';
    $mail->Password   = 'ahc.pwd@121';
    $mail->SMTPSecure = 'tls';
    $mail->Port       = 587;
    $mail->isHTML(true);
    $mail->SMTPOptions = [
        'ssl' => [
            'verify_peer'       => false,
            'verify_peer_name'  => false,
            'allow_self_signed' => true
        ]
    ];

    $mail->setFrom('emails@arogyahealthcareclinic.com', "Arogya Healthcare Clinic");
    if ($isValidEmail) {
        $mail->addReplyTo($senderEmail, $userName);
    }
    $mail->addAddress('emails@arogyahealthcareclinic.com', "Admin");
    $mail->Subject = $mailadminsubject;
    $mail->Body    = $AdminMessage;

    try {
        $mail->send();
    } catch (Exception $e) {
        error_log("Admin Mailer Error: " . $mail->ErrorInfo);
    }

    if ($isValidEmail) {
        $userMail = new PHPMailer(true);
        $userMail->isSMTP();
        $userMail->Host       = 'mail.arogyahealthcareclinic.com';
        $userMail->SMTPAuth   = true;
        $userMail->Username   = 'emails@arogyahealthcareclinic.com';
        $userMail->Password   = 'ahc.pwd@121';
        $userMail->SMTPSecure = 'tls';
        $userMail->Port       = 587;
        $userMail->isHTML(true);
        $userMail->SMTPOptions = [
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true
            ]
        ];

        $userMail->setFrom('emails@arogyahealthcareclinic.com', "Arogya Healthcare Clinic");
        $userMail->addAddress($senderEmail, $userName);
        $userMail->Subject = $mailusersubject;
        $userMail->Body    = $userEmailBody;

        try {
            $userMail->send();
        } catch (Exception $e) {
            error_log("User Mailer Error: " . $userMail->ErrorInfo);
        }
    }

    // Flowpilot WhatsApp Delivery
    $adminRecipientNumber = '917292001010';
    $userRecipientNumber  = ltrim(preg_replace('/\D+/', '', $country_code . $userPhone), '0');
    if (strlen($userRecipientNumber) === 10) {
        $userRecipientNumber = '91' . $userRecipientNumber;
    }

    if ($isContactPage) {
        $adminwhatsappText = "🚨 New Contact Inquiry:\n👤 Name: " . $userName . "\n📧 Email: " . $senderEmail . "\n📱 Phone: " . $country_code . " " . $userPhone . "\n📝 Subject: " . $subject . "\n💬 Message: " . $message;
        $userwhatsappText  = "Hi " . $userName . ", thank you for contacting Arogya Healthcare Clinic! We have received your inquiry and will get back to you soon.";
    } else {
        $adminwhatsappText = "🚨 New Appointment Booked:\n👤 Name: " . $userName . "\n📧 Email: " . $senderEmail . "\n📱 Phone: " . $country_code . " " . $userPhone . "\n🩺 Service: " . $services . "\n👨‍⚕️ Doctor: " . $doctors . "\n📅 Date: " . $app_date . "\n🕒 Time: " . $app_time . "\n💬 Message: " . $message;
        $userwhatsappText  = "Hi " . $userName . ", we have received your appointment request for " . $app_date . " at " . $app_time . " with ". $doctors .". Arogya Healthcare Clinic will contact you to confirm.";
    }

    $whatsappMessages = [
        ['recipient' => 'admin', 'to' => $adminRecipientNumber, 'text' => $adminwhatsappText],
        ['recipient' => 'user',  'to' => $userRecipientNumber,  'text' => $userwhatsappText]
    ];

    $apiKey = 'wsk_gwYsPspdthF4WmbECvnW0p8fdeC0YgGtnxQ93tpd';
    $whatsappDeliveryFailed = false;
    $url = 'https://crm.flowpilot.in.net/api/v1/messages';

    if (!function_exists('curl_init')) {
        error_log('Flowpilot WhatsApp delivery failed: PHP cURL extension is not available.');
        $whatsappDeliveryFailed = true;
    } else {
        foreach ($whatsappMessages as $whatsappMessage) {
            if ($whatsappMessage['to'] === '') {
                error_log('Flowpilot WhatsApp delivery failed: missing ' . $whatsappMessage['recipient'] . ' recipient number.');
                $whatsappDeliveryFailed = true;
                continue;
            }

            $payload = json_encode([
                'to'   => $whatsappMessage['to'],
                'type' => 'text',
                'text' => $whatsappMessage['text']
            ]);
            

            if ($payload === false) {
                error_log('Flowpilot WhatsApp delivery failed: could not encode the ' . $whatsappMessage['recipient'] . ' message.');
                $whatsappDeliveryFailed = true;
                continue;
            }

            $ch = curl_init($url);
            if ($ch === false) {
                error_log('Flowpilot WhatsApp delivery failed: could not initialize cURL for the ' . $whatsappMessage['recipient'] . ' message.');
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

            if ($response === false || $httpCode < 200 || $httpCode >= 300) {
                $errorDetail = $response === false ? $curlError : 'HTTP ' . $httpCode;
                error_log('Flowpilot WhatsApp delivery failed for ' . $whatsappMessage['recipient'] . ': ' . $errorDetail . ' | Response: ' . (string)$response);
                $whatsappDeliveryFailed = true;
            }
        }
    }

    $confirmationMessage = $whatsappDeliveryFailed
        ? 'Your request was received, but WhatsApp notifications could not be delivered. Please contact the clinic if needed.'
        : 'Thank you! Your message has been sent successfully.';

    echo '<script>alert(' . json_encode($confirmationMessage) . '); window.location="../thankyou";</script>';
} catch (Exception $e) {
    error_log('Mailer Exception: ' . $e->getMessage());
    echo '<script>alert("Thank you! Your request has been received."); window.location="../thankyou";</script>';
}
?>