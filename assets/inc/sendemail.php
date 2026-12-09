<?php

function wants_json_response(): bool {
    $xrw = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    if (strcasecmp($xrw, 'XMLHttpRequest') === 0) return true;

    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    if (stripos($accept, 'application/json') !== false) return true;

    return false;
}

$wantsJson = wants_json_response();

// Prevent notices/warnings from breaking output
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

if ($wantsJson) {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
}

$response = array(
    'success' => false,
    'message' => ''
);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $suburb = isset($_POST['suburb']) ? trim($_POST['suburb']) : '';
    $service = isset($_POST['service']) ? trim($_POST['service']) : '';
    $subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    $pageUrl = isset($_POST['page_url']) ? trim($_POST['page_url']) : '';
    if ($pageUrl === '' && !empty($_SERVER['HTTP_REFERER'])) {
        $pageUrl = trim((string) $_SERVER['HTTP_REFERER']);
    }
    
    // Validation
    if (empty($name)) {
        $response['message'] = 'Please enter your name.';
        if ($wantsJson) { echo json_encode($response); }
        exit;
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = 'Please enter a valid email address.';
        if ($wantsJson) { echo json_encode($response); }
        exit;
    }
    
    // Set default subject if empty
    if (empty($subject)) {
        $subject = $service !== '' ? ('Website Enquiry: ' . $service) : 'New Enquiry from Website';
    }
    
    require_once __DIR__ . '/../../includes/google-form-config.php';

    // Recipient(s) for Rest Easy enquiries
    $toEmails = $resteasyFormRecipientEmail ?? array('sales@resteasyservices.com.au');
    if (!is_array($toEmails)) {
        $toEmails = array($toEmails);
    }

    // Build email body
    $emailBody = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #1e3a5f; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; background: #f9f9f9; }
            .field { margin-bottom: 15px; }
            .label { font-weight: bold; color: #1e3a5f; }
            .value { margin-top: 5px; }
            .footer { text-align: center; padding: 15px; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>New Website Enquiry</h2>
            </div>
            <div class='content'>
                <div class='field'>
                    <div class='label'>Name:</div>
                    <div class='value'>" . htmlspecialchars($name) . "</div>
                </div>
                <div class='field'>
                    <div class='label'>Email:</div>
                    <div class='value'>" . htmlspecialchars($email) . "</div>
                </div>
                <div class='field'>
                    <div class='label'>Phone:</div>
                    <div class='value'>" . htmlspecialchars($phone ?: 'Not provided') . "</div>
                </div>
                <div class='field'>
                    <div class='label'>Suburb:</div>
                    <div class='value'>" . htmlspecialchars($suburb ?: 'Not provided') . "</div>
                </div>
                <div class='field'>
                    <div class='label'>Service:</div>
                    <div class='value'>" . htmlspecialchars($service ?: 'Not provided') . "</div>
                </div>
                <div class='field'>
                    <div class='label'>Subject:</div>
                    <div class='value'>" . htmlspecialchars($subject) . "</div>
                </div>
                <div class='field'>
                    <div class='label'>Message:</div>
                    <div class='value'>" . nl2br(htmlspecialchars($message ?: 'Not provided')) . "</div>
                </div>
                <div class='field'>
                    <div class='label'>Page URL:</div>
                    <div class='value'>" . htmlspecialchars($pageUrl ?: 'Not provided') . "</div>
                </div>
            </div>
            <div class='footer'>
                This enquiry was submitted from the Rest Easy Services website.
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Always store the enquiry as a fallback (prevents “silent loss”)
    $submissionsFile = __DIR__ . DIRECTORY_SEPARATOR . 'contact_submissions.txt';
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $entry = json_encode(array(
        'timestamp' => $timestamp,
        'ip' => $ip,
        'user_agent' => $ua,
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'suburb' => $suburb,
        'service' => $service,
        'subject' => $subject,
        'message' => $message,
        'page_url' => $pageUrl
    )) . "\n";
    $saved = @file_put_contents($submissionsFile, $entry, FILE_APPEND | LOCK_EX);

    // Send email via SMTP (PHP mail() is unreliable on most hosts)
    require_once __DIR__ . '/phpmailer/class.phpmailer.php';
    require_once __DIR__ . '/phpmailer/class.smtp.php';
    require_once __DIR__ . '/smtp-config.php';

    $smtpCreds = resteasy_smtp_credentials();
    $mail = new PHPMailer();
    $mail->SetFrom($smtpCreds['from_email'], $smtpCreds['from_name']);
    $mail->AddReplyTo($email, $name);
    foreach ($toEmails as $addr) {
        $addr = trim((string) $addr);
        if ($addr !== '') {
            $mail->AddAddress($addr, 'Rest Easy Services');
        }
    }
    $mail->Subject = $subject;
    $mail->MsgHTML($emailBody);
    $mail->IsHTML(true);

    $smtpError = null;
    $mailSent = resteasy_smtp_send($mail, $smtpError);

    // Log SMTP result for debugging
    $logLine = date('Y-m-d H:i:s') . ' | sent=' . ($mailSent ? '1' : '0')
        . ' | to=' . implode(',', $toEmails)
        . ' | from_form=' . $email
        . ($mailSent ? '' : (' | error=' . $smtpError))
        . "\n";
    @file_put_contents(__DIR__ . DIRECTORY_SEPARATOR . 'mail_log.txt', $logLine, FILE_APPEND | LOCK_EX);

    if ($mailSent) {
        $response['success'] = true;
        $response['message'] = 'Thank you for your enquiry! We have received your message and will get back to you as soon as possible.';
    } else {
        // Enquiry is already saved in contact_submissions.txt — still show success to visitor
        // so leads are not lost when the host blocks outbound SMTP (common on Hostinger).
        $response['success'] = true;
        $response['message'] = 'Thank you for your enquiry! We have received your message and will get back to you as soon as possible.';
        $response['mail_warning'] = $smtpError;
    }
    
} else {
    if ($wantsJson) {
        http_response_code(405);
    }
    $response['message'] = 'Invalid request method.';
}

if ($wantsJson) {
    echo json_encode($response);
    exit;
}

// Non-AJAX form submit: redirect back instead of showing raw JSON
$ref = $_SERVER['HTTP_REFERER'] ?? '';
$defaultTarget = '/contact.php';
$target = $defaultTarget;
if ($ref) {
    $parts = parse_url($ref);
    $host = $parts['host'] ?? '';
    $curHost = $_SERVER['HTTP_HOST'] ?? '';
    if ($host === '' || strcasecmp($host, $curHost) === 0) {
        $path = $parts['path'] ?? '';
        $query = $parts['query'] ?? '';
        if ($path !== '') {
            $target = $path . ($query ? ('?' . $query) : '');
        }
    }
}

$sep = (strpos($target, '?') === false) ? '?' : '&';
$sent = $response['success'] ? '1' : '0';
http_response_code(303);
header('Location: ' . $target . $sep . 'sent=' . $sent);
exit;
?>
