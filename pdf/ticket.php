<?php
declare(strict_types=1);

/*
 * Choix de TCPDF car il permet de dessiner directement des formes, tableaux,
 * rectangles et graphiques cote PHP sans JavaScript.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../vendor/autoload.php';

function generateTicketPdf(int $registrationId, string $outputMode = 'F', ?string $filePath = null): string
{
    $pdo = getPDO();
    $stmt = $pdo->prepare(
        'SELECT r.id AS registration_id, r.event_id, r.user_id, r.participant_name, r.participant_email,
                r.token, r.registered_at,
                e.title, e.event_date, e.location,
                c.name AS category_name, c.slug AS category_slug, c.color AS category_color
         FROM registrations r
         JOIN events e ON e.id = r.event_id
         JOIN categories c ON c.id = e.category_id
         WHERE r.id = :id'
    );
    $stmt->execute([':id' => $registrationId]);
    $data = $stmt->fetch();

    if (!$data) {
        throw new RuntimeException('Inscription introuvable.');
    }

    $rgb = hexToRgb((string)$data['category_color']);
    $pdf = new TCPDF('L', 'mm', 'A5', true, 'UTF-8', false);
    $pdf->SetCreator('EventHub Pro');
    $pdf->SetAuthor('ENSA Marrakech');
    $pdf->SetTitle('Ticket - ' . $data['title']);
    $pdf->SetMargins(10, 10, 10);
    $pdf->SetAutoPageBreak(false);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->AddPage();

    $pdf->SetFillColor($rgb[0], $rgb[1], $rgb[2]);
    $pdf->Rect(0, 0, 210, 18, 'F');
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->SetXY(12, 5);
    $pdf->Cell(110, 8, 'EventHub Pro', 0, 0, 'L');
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetXY(148, 6);
    $pdf->Cell(50, 7, 'TICKET #' . str_pad((string)$registrationId, 5, '0', STR_PAD_LEFT), 0, 0, 'R');

    $logo = __DIR__ . '/../assets/img/logo.png';
    if (is_file($logo) && (extension_loaded('gd') || extension_loaded('imagick'))) {
        $pdf->Image($logo, 12, 22, 18, 18, '', '', '', false, 300);
    }

    $pdf->SetTextColor(15, 31, 61);
    $pdf->SetFont('helvetica', 'B', 22);
    $pdf->SetXY(12, 44);
    $pdf->Cell(125, 10, 'Ticket d inscription', 0, 1);

    $pdf->SetFont('helvetica', 'B', 15);
    $pdf->SetXY(12, 60);
    $pdf->MultiCell(126, 9, (string)$data['title'], 0, 'L');

    $pdf->SetFont('helvetica', '', 10);
    $pdf->SetTextColor(71, 85, 105);
    $pdf->SetXY(12, 78);
    $pdf->Cell(125, 6, 'Date : ' . formatDateFr((string)$data['event_date']), 0, 1);
    $pdf->SetX(12);
    $pdf->Cell(125, 6, 'Lieu : ' . $data['location'], 0, 1);
    $pdf->SetX(12);
    $pdf->Cell(125, 6, 'Categorie : ' . $data['category_name'], 0, 1);

    $pdf->SetFillColor(248, 250, 252);
    $pdf->SetDrawColor(226, 232, 240);
    $pdf->RoundedRect(12, 100, 126, 28, 4, '1111', 'DF');
    $pdf->SetXY(18, 105);
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->SetTextColor(15, 31, 61);
    $pdf->Cell(110, 6, 'Participant : ' . $data['participant_name'], 0, 1);
    $pdf->SetX(18);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(110, 6, 'Email : ' . $data['participant_email'], 0, 1);
    $pdf->SetX(18);
    $pdf->Cell(110, 6, 'Inscrit le : ' . formatDateFr((string)$data['registered_at']), 0, 1);

    $qrData = $data['event_id'] . '|' . $data['user_id'] . '|' . $data['token'];
    $pdf->SetDrawColor($rgb[0], $rgb[1], $rgb[2]);
    $pdf->RoundedRect(150, 34, 42, 42, 3, '1111', 'D');
    $pdf->write2DBarcode($qrData, 'QRCODE,M', 154, 38, 34, 34);
    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetTextColor(100, 116, 139);
    $pdf->SetXY(147, 78);
    $pdf->MultiCell(48, 5, 'QR Code unique de verification', 0, 'C');

    $pdf->SetAlpha(0.08);
    $pdf->SetFont('helvetica', 'B', 34);
    $pdf->SetTextColor($rgb[0], $rgb[1], $rgb[2]);
    $pdf->StartTransform();
    $pdf->Rotate(330, 95, 90);
    $pdf->Text(58, 88, 'EVENTHUB PRO');
    $pdf->StopTransform();
    $pdf->SetAlpha(1);

    $pdf->SetFillColor($rgb[0], $rgb[1], $rgb[2]);
    $pdf->Rect(0, 142, 210, 6, 'F');

    $safeTitle = preg_replace('/[^a-z0-9]+/i', '_', strtolower((string)$data['title']));
    if ($outputMode === 'D') {
        cleanOutputBuffer();
        $pdf->Output('ticket_' . $registrationId . '_' . $safeTitle . '.pdf', 'D');
        return '';
    }

    if ($outputMode === 'S') {
        return $pdf->Output('', 'S');
    }

    if ($filePath === null) {
        $dir = __DIR__ . '/generated';
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $filePath = $dir . '/ticket_' . $registrationId . '.pdf';
    } elseif (!preg_match('/^([A-Za-z]:)?[\\\\\\/]/', $filePath)) {
        $filePath = dirname(__DIR__) . '/' . $filePath;
    }

    $pdf->Output($filePath, 'F');
    return $filePath;
}

if (!function_exists('hexToRgb')) {
    function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return [37, 99, 235];
        }
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }
}

if (!function_exists('formatDateFr')) {
    function formatDateFr(string $date): string
    {
        return date('d/m/Y H:i', strtotime($date));
    }
}

if (!function_exists('cleanOutputBuffer')) {
    function cleanOutputBuffer(): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }
}

if (php_sapi_name() !== 'cli' && isset($_GET['registration_id'], $_GET['download'])) {
    try {
        generateTicketPdf((int)$_GET['registration_id'], 'D');
    } catch (Throwable $e) {
        http_response_code(404);
        echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    }
}
