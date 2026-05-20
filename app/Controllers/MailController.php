<?php
declare(strict_types=1);

require_once __DIR__ . '/../../mail/SendConfirmation.php';
require_once __DIR__ . '/../../mail/AlertMailer.php';

final class MailController
{
    public function sendConfirmation(int $registrationId): bool
    {
        return sendConfirmationEmail($registrationId);
    }

    public function sendCapacityAlert(int $eventId): bool
    {
        return sendCapacityAlert($eventId);
    }
}
