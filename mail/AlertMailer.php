<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/mailer.php';
require_once __DIR__ . '/../pdf/report.php';

function sendCapacityAlert(int $eventId): bool
{
    $pdo = getPDO();
    $stmt = $pdo->prepare(
        'SELECT e.id, e.title, e.capacity, e.event_date, e.location,
                u.full_name AS organizer_name, u.email AS organizer_email,
                COUNT(r.id) AS registrations_count,
                ROUND((COUNT(r.id) / e.capacity) * 100) AS fill_rate
         FROM events e
         JOIN users u ON u.id = e.organizer_id
         LEFT JOIN registrations r ON r.event_id = e.id AND r.status = "active"
         WHERE e.id = :id
         GROUP BY e.id'
    );
    $stmt->execute([':id' => $eventId]);
    $event = $stmt->fetch();

    if (!$event) {
        return false;
    }

    $subject = 'Alerte capacite 80% - ' . $event['title'];

    try {
        $reportPath = generateReportPdf($eventId, 'F');
        $html = file_get_contents(__DIR__ . '/templates/alert.html');
        $registered = (int)$event['registrations_count'];
        $capacity = (int)$event['capacity'];
        $html = strtr($html, [
            '{{ORGANIZER_NAME}}' => htmlspecialchars((string)$event['organizer_name'], ENT_QUOTES, 'UTF-8'),
            '{{EVENT_TITLE}}' => htmlspecialchars((string)$event['title'], ENT_QUOTES, 'UTF-8'),
            '{{FILL_PCT}}' => (string)(int)$event['fill_rate'],
            '{{REGISTERED}}' => (string)$registered,
            '{{CAPACITY}}' => (string)$capacity,
            '{{AVAILABLE}}' => (string)max(0, $capacity - $registered),
            '{{DASHBOARD_LINK}}' => eventhubBaseUrl() . 'dashboard.php',
            '{{YEAR}}' => date('Y'),
        ]);

        $mail = createMailer();
        $mail->addAddress((string)$event['organizer_email'], (string)$event['organizer_name']);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $html));
        $mail->addAttachment($reportPath, 'rapport_eventhub_' . $eventId . '.pdf');
        $mail->send();

        logEmail($eventId, null, (string)$event['organizer_email'], $subject, 'sent');
        return true;
    } catch (Throwable $e) {
        logEmail($eventId, null, (string)$event['organizer_email'], $subject, 'failed', $e->getMessage());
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

class AlertMailer
{
    public static function sendCapacityAlert(int $eventId): bool
    {
        return sendCapacityAlert($eventId);
    }
}
