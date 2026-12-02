<?php
// Sends the extra email / text message for a notification row.
// The in-app message is created by the database trigger trg_booking_after_update.
// Nothing here may ever break the staff action that called it, so every failure is caught and logged.

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

require_once __DIR__ . '/../libs/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../libs/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../libs/PHPMailer/src/SMTP.php';

function notify_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/../config/mail.php';
        $cfg = is_file($file) ? (array)require $file : [];
    }
    return $cfg;
}

// Send one email through Gmail SMTP. Returns true when Gmail accepted it.
function send_email_notification(string $toEmail, string $toName, string $subject, string $body): bool
{
    $cfg = notify_config();
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $cfg['smtp_host'] ?? 'smtp.gmail.com';
        $mail->Port       = (int)($cfg['smtp_port'] ?? 587);
        $mail->SMTPAuth   = true;
        $mail->Username   = $cfg['smtp_user'] ?? '';
        $mail->Password   = $cfg['smtp_pass'] ?? '';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Timeout    = 10;                       // never keep staff waiting long
        $mail->CharSet    = 'UTF-8';
        if (!empty($cfg['smtp_skip_ssl_verify'])) {
            $mail->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];
        }
        $mail->setFrom($cfg['from_email'] ?? $cfg['smtp_user'] ?? '', $cfg['from_name'] ?? 'Kayearner Salon');
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->send();
        return true;
    } catch (MailException $ex) {
        error_log('Email notification failed: ' . $ex->getMessage());
        return false;
    } catch (Throwable $ex) {
        error_log('Email notification error: ' . $ex->getMessage());
        return false;
    }
}

// Send one text message through Semaphore. Returns true when the service accepted it.
function send_sms_notification(string $number, string $message): bool
{
    $cfg = notify_config();
    if (!function_exists('curl_init') || empty($cfg['sms_api_key'])) {
        return false;
    }
    try {
        $fields = ['apikey' => $cfg['sms_api_key'], 'number' => $number, 'message' => $message];
        if (!empty($cfg['sms_sender_name'])) {
            $fields['sendername'] = $cfg['sms_sender_name'];
        }
        $ch = curl_init('https://api.semaphore.co/api/v4/messages');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($fields),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
        ]);
        $response = curl_exec($ch);
        $status   = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($response === false || $status < 200 || $status >= 300) {
            error_log('SMS notification failed (HTTP ' . $status . '): ' . (string)$response);
            return false;
        }
        return true;
    } catch (Throwable $ex) {
        error_log('SMS notification error: ' . $ex->getMessage());
        return false;
    }
}

// Deliver the email and text message for the newest notification of a booking.
// Returns a short sentence for the staff member, such as "Client notified in the app and by email."
function deliver_booking_notification(PDO $pdo, int $bookingId): string
{
    try {
        $stmt = $pdo->prepare(
            "SELECT n.notification_id, n.message, n.email_status, n.sms_status,
                    u.full_name, u.email, c.contact_number
             FROM notification n
             JOIN users u ON u.user_id = n.user_id
             LEFT JOIN client c ON c.user_id = u.user_id
             WHERE n.booking_id = ?
             ORDER BY n.notification_id DESC
             LIMIT 1"
        );
        $stmt->execute([$bookingId]);
        $n = $stmt->fetch();
        if (!$n) {
            return 'The client could not be notified.';
        }

        $cfg   = notify_config();
        $parts = ['in the app'];

        if (!empty($cfg['email_enabled']) && $n['email_status'] === 'Not sent') {
            $ok = send_email_notification($n['email'], $n['full_name'], 'Your appointment is approved - Kayearner Salon',
                "Hello " . $n['full_name'] . ",\n\n" . $n['message'] . "\n\nPayment is made in cash at the salon.\n\nKayearner Salon");
            $pdo->prepare('UPDATE notification SET email_status = ? WHERE notification_id = ?')
                ->execute([$ok ? 'Sent' : 'Failed', $n['notification_id']]);
            $parts[] = $ok ? 'by email' : 'email FAILED (check the mail settings)';
        }

        if (!empty($cfg['sms_enabled']) && $n['sms_status'] === 'Not sent' && !empty($n['contact_number'])) {
            $ok = send_sms_notification($n['contact_number'], $n['message']);
            $pdo->prepare('UPDATE notification SET sms_status = ? WHERE notification_id = ?')
                ->execute([$ok ? 'Sent' : 'Failed', $n['notification_id']]);
            $parts[] = $ok ? 'by text message' : 'text message FAILED (check the SMS settings)';
        }

        return 'Client notified ' . implode(', ', $parts) . '.';
    } catch (Throwable $ex) {
        error_log('Notification delivery: ' . $ex->getMessage());
        return 'The client could not be notified.';
    }
}
