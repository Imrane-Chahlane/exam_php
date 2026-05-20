<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/mailer.php';
require_once __DIR__ . '/../pdf/ticket.php';

function sendConfirmationEmail(int $registrationId): bool
{
    $pdo = getPDO();
    $stmt = $pdo->prepare(
        'SELECT r.id AS registration_id, r.event_id, r.participant_name, r.participant_email,
                r.token, e.title, e.event_date, e.location
         FROM registrations r
         JOIN events e ON e.id = r.event_id
         WHERE r.id = :id'
    );
    $stmt->execute([':id' => $registrationId]);
    $data = $stmt->fetch();

    if (!$data) {
        return false;
    }

    $subject = 'Confirmation d inscription - ' . $data['title'];

    try {
        $ticketPath = generateTicketPdf($registrationId, 'F');
        $baseUrl = eventhubBaseUrl();
        $html = file_get_contents(__DIR__ . '/templates/confirmation.html');
        $html = strtr($html, [
            '{{PARTICIPANT_NAME}}' => htmlspecialchars((string)$data['participant_name'], ENT_QUOTES, 'UTF-8'),
            '{{EVENT_TITLE}}' => htmlspecialchars((string)$data['title'], ENT_QUOTES, 'UTF-8'),
            '{{EVENT_DATE}}' => htmlspecialchars(formatDateFr((string)$data['event_date']), ENT_QUOTES, 'UTF-8'),
            '{{EVENT_LOCATION}}' => htmlspecialchars((string)$data['location'], ENT_QUOTES, 'UTF-8'),
            '{{UNSUBSCRIBE_LINK}}' => $baseUrl . 'events/unsubscribe.php?token=' . urlencode((string)$data['token']),
            '{{TICKET_LINK}}' => $baseUrl . 'pdf/ticket.php?registration_id=' . $registrationId . '&download=1',
            '{{YEAR}}' => date('Y'),
        ]);

        $mail = createMailer();
        $mail->addAddress((string)$data['participant_email'], (string)$data['participant_name']);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $html));
        $mail->addAttachment($ticketPath, 'ticket_eventhub_' . $registrationId . '.pdf');
        $mail->send();

        logEmail((int)$data['event_id'], $registrationId, (string)$data['participant_email'], $subject, 'sent');
        return true;
    } catch (Throwable $e) {
        logEmail((int)$data['event_id'], $registrationId, (string)$data['participant_email'], $subject, 'failed', $e->getMessage());
        return false;
    }
}

if (!function_exists('eventhubBaseUrl')) {
    function eventhubBaseUrl(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/eventhub-pro/index.php'));
        $script = preg_replace('#/(events|api|mail|pdf)$#', '', $script);
        return rtrim($scheme . '://' . $host . '/' . trim($script, '/'), '/') . '/';
    }
}

class SendConfirmation
{
    public static function sendConfirmationEmail(int $registrationId): bool
    {
        return sendConfirmationEmail($registrationId);
    }
}
