<?php
/**
 * Sends email for Expense Tracker. Uses PHPMailer + Gmail SMTP if configured and available.
 * Run: composer install (in project folder) and set MAIL_FROM_EMAIL + MAIL_SMTP_PASS in config.php.
 */
function sendExpenseTrackerMail($toEmail, $subject, $htmlBody) {
    if (!defined('MAIL_ENABLED') || !MAIL_ENABLED) {
        return false;
    }
    $toEmail = trim($toEmail);
    if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $fromEmail = defined('MAIL_FROM_EMAIL') ? trim(MAIL_FROM_EMAIL) : '';
    $fromName  = defined('MAIL_FROM_NAME')  ? MAIL_FROM_NAME : 'Expense Tracker';
    $smtpUser  = defined('MAIL_SMTP_USER')   ? trim(MAIL_SMTP_USER) : '';
    $smtpPass  = defined('MAIL_SMTP_PASS')   ? MAIL_SMTP_PASS : '';

    $useSmtp = ($fromEmail !== '' && $smtpUser !== '' && $smtpPass !== '');
    $vendor  = __DIR__ . '/vendor/autoload.php';

    if ($useSmtp && file_exists($vendor)) {
        try {
            require_once $vendor;
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = defined('MAIL_SMTP_HOST') ? MAIL_SMTP_HOST : 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = $smtpUser;
            $mail->Password   = $smtpPass;
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = defined('MAIL_SMTP_PORT') ? (int) MAIL_SMTP_PORT : 587;
            $mail->CharSet    = 'UTF-8';
            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($toEmail);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->send();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    // Fallback: PHP mail() (works if server has sendmail/SMTP configured)
    $headers = "MIME-Version: 1.0\r\nContent-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . ($fromName ? "\"$fromName\" " : "") . "<" . ($fromEmail ?: "noreply@localhost") . ">\r\n";
    return @mail($toEmail, $subject, $htmlBody, $headers);
}
