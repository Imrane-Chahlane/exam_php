<?php
declare(strict_types=1);

require_once __DIR__ . '/../../pdf/ticket.php';
require_once __DIR__ . '/../../pdf/report.php';

final class PdfController
{
    public function ticket(int $registrationId, string $mode = 'D'): string
    {
        return generateTicketPdf($registrationId, $mode);
    }

    public function report(int $eventId, string $mode = 'D'): string
    {
        return generateReportPdf($eventId, $mode);
    }
}
