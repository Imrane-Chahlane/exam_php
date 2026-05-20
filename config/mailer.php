<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/db.php';

use PHPMailer\PHPMailer\PHPMailer;

// Configuration SMTP a completer pour envoyer de vrais emails.
// Exemple Gmail:
// SMTP_HOST_VALUE = 'smtp.gmail.com'
// SMTP_USERNAME_VALUE = 'votre.email@gmail.com'
// SMTP_PASSWORD_VALUE = 'mot de passe d application Google'
// SMTP_FROM_EMAIL_VALUE = 'votre.email@gmail.com'
define('SMTP_HOST_VALUE', 'smtp.gmail.com');
define('SMTP_USERNAME_VALUE', 'pcyaso11@gmail.com');
define('SMTP_PASSWORD_VALUE', 'prsk xygc pixd muqd');
define('SMTP_PORT_VALUE', 587);
define('SMTP_FROM_EMAIL_VALUE', 'pcyaso11@gmail.com');
define('SMTP_FROM_NAME_VALUE', 'EventHub Pro');
define('SMTP_SECURE_VALUE', PHPMailer::ENCRYPTION_STARTTLS);

define('SMTP_HOST', getenv('EVENTHUB_SMTP_HOST') ?: SMTP_HOST_VALUE);
define('SMTP_USERNAME', getenv('EVENTHUB_SMTP_USERNAME') ?: SMTP_USERNAME_VALUE);
define('SMTP_PASSWORD', getenv('EVENTHUB_SMTP_PASSWORD') ?: SMTP_PASSWORD_VALUE);
define('SMTP_PORT', (int)(getenv('EVENTHUB_SMTP_PORT') ?: SMTP_PORT_VALUE));
define('SMTP_FROM_EMAIL', getenv('EVENTHUB_SMTP_FROM_EMAIL') ?: SMTP_FROM_EMAIL_VALUE);
define('SMTP_FROM_NAME', getenv('EVENTHUB_SMTP_FROM_NAME') ?: SMTP_FROM_NAME_VALUE);
define('SMTP_SECURE', getenv('EVENTHUB_SMTP_SECURE') ?: SMTP_SECURE_VALUE);

function createMailer(): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->CharSet = 'UTF-8';
    $mail->isHTML(true);

    if (SMTP_HOST !== '') {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = SMTP_USERNAME !== '';
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->Port = SMTP_PORT;
        $mail->SMTPSecure = SMTP_SECURE;
    } else {
        $mail->isMail();
    }

    $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
    return $mail;
}

function logEmail(
    ?int $eventId,
    ?int $registrationId,
    string $recipientEmail,
    string $subject,
    string $status,
    ?string $errorMessage = null
): void {
    try {
        $pdo = getPDO();
        $stmt = $pdo->prepare(
            'INSERT INTO email_logs
             (event_id, registration_id, recipient_email, subject, status, error_message, created_at)
             VALUES (:event_id, :registration_id, :recipient_email, :subject, :status, :error_message, NOW())'
        );
        $stmt->execute([
            ':event_id' => $eventId,
            ':registration_id' => $registrationId,
            ':recipient_email' => $recipientEmail,
            ':subject' => $subject,
            ':status' => $status,
            ':error_message' => $errorMessage,
        ]);
    } catch (Throwable $e) {
        error_log('[EventHub] email log failed: ' . $e->getMessage());
    }
}
