<?php
declare(strict_types=1);

/*
 * Choix de TCPDF car il permet de dessiner directement des formes, tableaux,
 * rectangles et graphiques cote PHP sans JavaScript.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../vendor/autoload.php';

class EventHubReportPdf extends TCPDF
{
    public function Footer(): void
    {
        $this->SetY(-14);
        $this->SetFont('helvetica', '', 8);
        $this->SetTextColor(100, 116, 139);
        $this->Cell(0, 8, 'Genere le ' . date('d/m/Y H:i') . ' - Page ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, 0, 'C');
    }
}

function generateReportPdf(int $eventId, string $outputMode = 'F', ?string $filePath = null): string
{
    $pdo = getPDO();
    $stmt = $pdo->prepare(
        'SELECT e.*, c.name AS category_name, c.color AS category_color,
                u.full_name AS organizer_name, u.email AS organizer_email,
                COUNT(r.id) AS registrations_count,
                ROUND((COUNT(r.id) / e.capacity) * 100) AS fill_rate
         FROM events e
         JOIN categories c ON c.id = e.category_id
         JOIN users u ON u.id = e.organizer_id
         LEFT JOIN registrations r ON r.event_id = e.id AND r.status = "active"
         WHERE e.id = :id
         GROUP BY e.id'
    );
    $stmt->execute([':id' => $eventId]);
    $event = $stmt->fetch();

    if (!$event) {
        throw new RuntimeException('Evenement introuvable.');
    }

    $stmt = $pdo->prepare(
        'SELECT participant_name, participant_email, registered_at, status
         FROM registrations
         WHERE event_id = :id
         ORDER BY participant_name ASC'
    );
    $stmt->execute([':id' => $eventId]);
    $registrations = $stmt->fetchAll();

    $stmt = $pdo->prepare(
        'SELECT DATE(registered_at) AS day, COUNT(*) AS total
         FROM registrations
         WHERE event_id = :id AND status = "active"
           AND registered_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
         GROUP BY DATE(registered_at)
         ORDER BY day ASC'
    );
    $stmt->execute([':id' => $eventId]);
    $stats = normalizeLastSevenDays($stmt->fetchAll());

    $rgb = hexToRgb((string)$event['category_color']);
    $pdf = new EventHubReportPdf('P', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('EventHub Pro');
    $pdf->SetAuthor('ENSA Marrakech');
    $pdf->SetTitle('Rapport - ' . $event['title']);
    $pdf->SetMargins(14, 14, 14);
    $pdf->SetAutoPageBreak(true, 18);
    $pdf->setPrintHeader(false);

    $registered = (int)$event['registrations_count'];
    $capacity = (int)$event['capacity'];
    $fillRate = (int)$event['fill_rate'];
    $revenue = $registered * (float)$event['price'];

    $pdf->AddPage();
    drawReportHeader($pdf, $event, $rgb, 'Resume executif');
    $pdf->Ln(12);
    drawKpi($pdf, 'Capacite', (string)$capacity, 18, 56, $rgb);
    drawKpi($pdf, 'Inscrits', (string)$registered, 75, 56, $rgb);
    drawKpi($pdf, 'Remplissage', $fillRate . '%', 132, 56, $rgb);
    $pdf->SetXY(18, 98);
    $pdf->SetFont('helvetica', '', 11);
    $pdf->MultiCell(170, 7,
        "Evenement : {$event['title']}\n" .
        'Date : ' . formatDateFr((string)$event['event_date']) . "\n" .
        "Lieu : {$event['location']}\n" .
        "Organisateur : {$event['organizer_name']} ({$event['organizer_email']})\n" .
        'Revenus estimes : ' . number_format($revenue, 2, ',', ' ') . ' MAD',
        0,
        'L'
    );

    $pdf->AddPage();
    drawReportHeader($pdf, $event, $rgb, 'Liste des inscrits');
    $pdf->Ln(8);
    drawRegistrationsTable($pdf, $registrations, $rgb);

    $pdf->AddPage();
    drawReportHeader($pdf, $event, $rgb, 'Statistiques visuelles');
    drawBarChart($pdf, $stats, $rgb);

    $safeTitle = preg_replace('/[^a-z0-9]+/i', '_', strtolower((string)$event['title']));
    if ($outputMode === 'D') {
        cleanOutputBuffer();
        $pdf->Output('rapport_' . $eventId . '_' . $safeTitle . '.pdf', 'D');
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
        $filePath = $dir . '/report_event_' . $eventId . '.pdf';
    } elseif (!preg_match('/^([A-Za-z]:)?[\\\\\\/]/', $filePath)) {
        $filePath = dirname(__DIR__) . '/' . $filePath;
    }

    $pdf->Output($filePath, 'F');
    return $filePath;
}

function drawReportHeader(TCPDF $pdf, array $event, array $rgb, string $subtitle): void
{
    $pdf->SetFillColor($rgb[0], $rgb[1], $rgb[2]);
    $pdf->Rect(0, 0, 210, 24, 'F');
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->SetXY(14, 7);
    $pdf->Cell(100, 8, 'EventHub Pro', 0, 0, 'L');
    $pdf->SetFont('helvetica', '', 10);
    $pdf->SetXY(120, 8);
    $pdf->Cell(76, 6, $subtitle, 0, 0, 'R');
    $pdf->SetTextColor(15, 31, 61);
    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->SetXY(14, 34);
    $pdf->MultiCell(180, 9, (string)$event['title'], 0, 'L');
}

function drawKpi(TCPDF $pdf, string $label, string $value, int $x, int $y, array $rgb): void
{
    $pdf->SetFillColor(248, 250, 252);
    $pdf->SetDrawColor(226, 232, 240);
    $pdf->RoundedRect($x, $y, 48, 30, 4, '1111', 'DF');
    $pdf->SetXY($x, $y + 6);
    $pdf->SetFont('helvetica', 'B', 17);
    $pdf->SetTextColor($rgb[0], $rgb[1], $rgb[2]);
    $pdf->Cell(48, 8, $value, 0, 2, 'C');
    $pdf->SetFont('helvetica', '', 9);
    $pdf->SetTextColor(100, 116, 139);
    $pdf->Cell(48, 6, $label, 0, 0, 'C');
}

function drawRegistrationsTable(TCPDF $pdf, array $registrations, array $rgb): void
{
    $pdf->SetFillColor($rgb[0], $rgb[1], $rgb[2]);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 9);
    $headers = ['Nom', 'Email', 'Date inscription', 'Statut'];
    $widths = [48, 64, 42, 28];
    foreach ($headers as $i => $header) {
        $pdf->Cell($widths[$i], 8, $header, 1, 0, 'L', true);
    }
    $pdf->Ln();

    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetTextColor(30, 41, 59);
    foreach ($registrations as $row) {
        if ($pdf->GetY() > 260) {
            $pdf->AddPage();
            $pdf->SetFillColor($rgb[0], $rgb[1], $rgb[2]);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('helvetica', 'B', 9);
            foreach ($headers as $i => $header) {
                $pdf->Cell($widths[$i], 8, $header, 1, 0, 'L', true);
            }
            $pdf->Ln();
            $pdf->SetFont('helvetica', '', 8);
            $pdf->SetTextColor(30, 41, 59);
        }
        $pdf->Cell($widths[0], 7, (string)$row['participant_name'], 1);
        $pdf->Cell($widths[1], 7, (string)$row['participant_email'], 1);
        $pdf->Cell($widths[2], 7, formatDateFr((string)$row['registered_at']), 1);
        $pdf->Cell($widths[3], 7, (string)$row['status'], 1);
        $pdf->Ln();
    }
}

function drawBarChart(TCPDF $pdf, array $stats, array $rgb): void
{
    $originX = 24;
    $originY = 205;
    $chartW = 160;
    $chartH = 90;
    $max = max(1, max(array_column($stats, 'total')));
    $barGap = 6;
    $barW = ($chartW - (count($stats) - 1) * $barGap) / count($stats);

    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetTextColor(15, 31, 61);
    $pdf->SetXY(20, 58);
    $pdf->Cell(170, 8, 'Inscriptions actives par jour', 0, 1);
    $pdf->SetDrawColor(100, 116, 139);
    $pdf->Line($originX, $originY, $originX + $chartW, $originY);
    $pdf->Line($originX, $originY, $originX, $originY - $chartH);

    $pdf->SetFillColor($rgb[0], $rgb[1], $rgb[2]);
    $pdf->SetTextColor(30, 41, 59);
    $pdf->SetFont('helvetica', '', 8);

    foreach ($stats as $i => $row) {
        $barH = ((int)$row['total'] / $max) * $chartH;
        $x = $originX + ($i * ($barW + $barGap));
        $y = $originY - $barH;
        $pdf->Rect($x, $y, $barW, $barH, 'F');
        $pdf->SetXY($x, $y - 6);
        $pdf->Cell($barW, 5, (string)$row['total'], 0, 0, 'C');
        $pdf->SetXY($x, $originY + 3);
        $pdf->Cell($barW, 5, date('d/m', strtotime((string)$row['day'])), 0, 0, 'C');
    }
}

function normalizeLastSevenDays(array $rows): array
{
    $indexed = [];
    foreach ($rows as $row) {
        $indexed[$row['day']] = (int)$row['total'];
    }

    $days = [];
    for ($i = 6; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime('-' . $i . ' day'));
        $days[] = ['day' => $day, 'total' => $indexed[$day] ?? 0];
    }
    return $days;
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

if (php_sapi_name() !== 'cli' && isset($_GET['event_id'], $_GET['download'])) {
    try {
        generateReportPdf((int)$_GET['event_id'], 'D');
    } catch (Throwable $e) {
        http_response_code(404);
        echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    }
}
