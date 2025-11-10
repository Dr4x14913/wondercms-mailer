<?php
/**
 * Mailer plugin with SMTP support.
 * @author
 * Compatible with WonderCMS
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Use Composer's autoloader
require_once __DIR__ . '/../../vendor/autoload.php';


global $Wcms;

// Initialize plugin
if (defined('VERSION')) {
    $Wcms->addListener('page', 'renderMailer');
    $Wcms->addListener('js', 'mailerJs');
    $Wcms->addListener('css', 'mailerCss');
}

/**
 * Render mailer on pages and handle mail sending
 */
function renderMailer($args) {
    global $Wcms;

    // Handle mail sending if POST data exists
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mailer-send'])) {

        $name = trim($_POST['mailer-name'] ?? '');
        $email = trim($_POST['mailer-email'] ?? '');
        $subject = trim($_POST['mailer-subject'] ?? '');
        $message = trim($_POST['mailer-message-body'] ?? '');

        if ($name && $email && $subject && $message) {
            $result = sendSmtpEmail($email, $name, $subject, $message);

            if ($result === true) {
                $_SESSION['mailer_success'] = 'Your message has been sent successfully!';
            } else {
                $_SESSION['mailer_error'] = 'There was an error sending your message: ' . htmlspecialchars($result);
            }
        } else {
            $_SESSION['mailer_error'] = 'Please fill in all required fields.';
        }

        /* // Redirect to prevent resubmission */
        /* header("Location: " . $_SERVER['REQUEST_URI']); */
        /* exit; */
    }

    // Get current page content
    $content = $args[0];

    // Replace all divs with class "wondercms-mailer" with the mailer
    $content = preg_replace_callback('/<div class="wondercms-mailer">.*?<\/div>/s', function($matches) {
        return getMailerForm();
    }, $content);

    $args[0] = $content;
    return $args;
}

/**
 * Get the mailer form HTML
 */
function getMailerForm() {
    $message_html = '';
    if (isset($_SESSION['mailer_success'])) {
        $message_html = '<div class="mailer-success">' . $_SESSION['mailer_success'] . '</div>';
        unset($_SESSION['mailer_success']);
    } elseif (isset($_SESSION['mailer_error'])) {
        $message_html = '<div class="mailer-error">' . $_SESSION['mailer_error'] . '</div>';
        unset($_SESSION['mailer_error']);
    }

    $form = '
    <div class="mailer-container">
        <form method="POST" class="mailer-form">
            ' . $message_html . '
            <input type="hidden" name="mailer-send" value="1">
            <div class="mailer-field">
                <label for="mailer-name">Name:</label>
                <input type="text" id="mailer-name" name="mailer-name" required>
            </div>
            <div class="mailer-field">
                <label for="mailer-email">Email:</label>
                <input type="email" id="mailer-email" name="mailer-email" required>
            </div>
            <div class="mailer-field">
                <label for="mailer-subject">Subject:</label>
                <input type="text" id="mailer-subject" name="mailer-subject" required>
            </div>
            <div class="mailer-field">
                <label for="mailer-message-body">Message:</label>
                <textarea id="mailer-message-body" name="mailer-message-body" rows="5" required></textarea>
            </div>
            <button type="submit" class="mailer-submit-btn">Send Message</button>
        </form>
    </div>';

    return $form;
}

/**
 * Send email using SMTP (via PHPMailer)
 */
function sendSmtpEmail($fromEmail, $fromName, $subject, $message) {
    // SMTP Configuration (Change these!)
    $smtpHost = getenv('SMTP_HOST') ?: 'smtp.example.com';
    $smtpUsername = getenv('SMTP_USER') ?: 'your_email@example.com';
    $smtpPassword = getenv('SMTP_PASS') ?: 'your_password';
    $smtpPort = getenv('SMTP_PORT') ?: 587; // or 465 for SSL
    $smtpSecure = getenv('SMTP_SECURE') ?: 'tls'; // 'ssl' or 'tls'
    $toEmail = getenv('TO_EMAIL') ?: 'recipient@example.com'; // Where messages will be sent

    $mail = new PHPMailer(true);

    try {
        // SMTP settings
        $mail->isSMTP();
        $mail->Host = $smtpHost;
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUsername;
        $mail->Password = $smtpPassword;
        $mail->SMTPSecure = $smtpSecure;
        $mail->Port = $smtpPort;

        // Email content
        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($toEmail);
        $mail->addReplyTo($fromEmail, $fromName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = nl2br(htmlspecialchars($message));
        $mail->AltBody = $message;

        $mail->send();
        return true;
    } catch (Exception $e) {
        return $mail->ErrorInfo;
    }
}

/**
 * Add JavaScript for mailer functionality
 */
function mailerJs($args) {
    // Optional: You could add some form validation JS here
    return $args;
}

/**
 * Add CSS for mailer styling
 */
function mailerCss($args) {
    global $Wcms;
    $file = "css/style.css";
    $fullPath = realpath(__DIR__ . '/' . $file);
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT']);
    $relative = str_replace('\\', '/', str_replace($docRoot, '', $fullPath));
    $args[0] .= "<link rel='stylesheet' href='{$Wcms->url($relative)}'>";
    return $args;
}

