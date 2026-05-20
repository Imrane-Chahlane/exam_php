<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/UserModel.php';

final class EventModel
{
    public function search(array $filters = []): array
    {
        $pdo = Database::getInstance();
        $where = [];
        $having = [];
        $params = [];

        if (!empty($filters['keyword'])) {
            $where[] = '(e.title LIKE :keyword OR e.description LIKE :keyword OR e.location LIKE :keyword)';
            $params[':keyword'] = '%' . trim((string)$filters['keyword']) . '%';
        }

        if (!empty($filters['category'])) {
            $where[] = 'c.slug = :category';
            $params[':category'] = trim((string)$filters['category']);
        }

        if (!empty($filters['date_from'])) {
            $where[] = 'e.event_date >= :date_from';
            $params[':date_from'] = trim((string)$filters['date_from']) . ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $where[] = 'e.event_date <= :date_to';
            $params[':date_to'] = trim((string)$filters['date_to']) . ' 23:59:59';
        }

        if (!empty($filters['available_only']) || !empty($filters['has_places'])) {
            $having[] = 'remaining_places > 0';
        }

        $tab = $filters['tab'] ?? 'all';
        if ($tab === 'upcoming') {
            $where[] = 'e.event_date >= NOW()';
        } elseif ($tab === 'full') {
            $having[] = 'remaining_places <= 0';
        }

        $sql = "
            SELECT e.id, e.title, e.description,
                   DATE_FORMAT(e.event_date, '%Y-%m-%dT%H:%i:%s') AS event_date,
                   e.location, e.capacity, e.price,
                   c.slug AS category, c.name AS category_name, c.color AS category_color,
                   COUNT(r.id) AS registrations_count,
                   GREATEST(e.capacity - COUNT(r.id), 0) AS remaining_places,
                   CASE WHEN COUNT(r.id) >= e.capacity THEN 1 ELSE 0 END AS is_full,
                   ROUND((COUNT(r.id) / e.capacity) * 100) AS fill_rate
            FROM events e
            JOIN categories c ON c.id = e.category_id
            LEFT JOIN registrations r ON r.event_id = e.id AND r.status = 'active'
        ";

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' GROUP BY e.id, c.id';

        if ($having) {
            $sql .= ' HAVING ' . implode(' AND ', $having);
        }

        $sql .= ' ORDER BY e.event_date ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return array_map([$this, 'normalizeEvent'], $stmt->fetchAll());
    }

    public function create(array $data): array
    {
        $pdo = Database::getInstance();
        $users = new UserModel();

        $title = trim((string)($data['title'] ?? ''));
        $description = trim((string)($data['description'] ?? $data['desc'] ?? ''));
        $eventDate = trim((string)($data['event_date'] ?? $data['date'] ?? ''));
        $location = trim((string)($data['location'] ?? $data['lieu'] ?? ''));
        $capacity = (int)($data['capacity'] ?? 0);
        $categorySlug = trim((string)($data['category'] ?? ''));
        $organizerEmail = trim((string)($data['organizer_email'] ?? $data['email'] ?? 'orga@ensa.ma'));
        $price = isset($data['price']) && $data['price'] !== '' ? (float)$data['price'] : 0.0;

        if ($title === '' || $description === '' || $eventDate === '' || $location === '' || $capacity <= 0 || $categorySlug === '') {
            return ['success' => false, 'message' => 'Veuillez remplir tous les champs obligatoires.'];
        }

        if (!filter_var($organizerEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Email organisateur invalide.'];
        }

        $timestamp = strtotime($eventDate);
        if ($timestamp === false) {
            return ['success' => false, 'message' => 'Date invalide.'];
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT id FROM categories WHERE slug = :slug');
            $stmt->execute([':slug' => $categorySlug]);
            $categoryId = $stmt->fetchColumn();
            if (!$categoryId) {
                throw new RuntimeException('Categorie introuvable.');
            }

            $organizerId = $users->findOrCreateOrganizer($organizerEmail);

            $stmt = $pdo->prepare(
                'INSERT INTO events
                 (title, description, event_date, location, capacity, price, category_id, organizer_id, capacity_alert_sent, created_at, updated_at)
                 VALUES
                 (:title, :description, :event_date, :location, :capacity, :price, :category_id, :organizer_id, 0, NOW(), NOW())'
            );
            $stmt->execute([
                ':title' => $title,
                ':description' => $description,
                ':event_date' => date('Y-m-d H:i:s', $timestamp),
                ':location' => $location,
                ':capacity' => $capacity,
                ':price' => $price,
                ':category_id' => (int)$categoryId,
                ':organizer_id' => $organizerId,
            ]);

            $eventId = (int)$pdo->lastInsertId();
            $pdo->commit();

            return ['success' => true, 'message' => 'Evenement cree avec succes', 'event_id' => $eventId];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[EventHub] EventModel::create: ' . $e->getMessage());
            return ['success' => false, 'message' => $e instanceof RuntimeException ? $e->getMessage() : 'Impossible de creer cet evenement.'];
        }
    }

    public function dashboardStats(): array
    {
        $pdo = Database::getInstance();
        $events = $pdo->query(
            'SELECT e.id, e.title, e.capacity, e.capacity_alert_sent,
                    COUNT(r.id) AS registrations_count,
                    ROUND((COUNT(r.id) / e.capacity) * 100) AS fill_rate,
                    CASE WHEN COUNT(r.id) >= e.capacity THEN 1 ELSE 0 END AS is_full
             FROM events e
             LEFT JOIN registrations r ON r.event_id = e.id AND r.status = "active"
             GROUP BY e.id
             ORDER BY fill_rate DESC, registrations_count DESC'
        )->fetchAll();

        $total = (int)$pdo->query('SELECT COUNT(*) FROM registrations WHERE status = "active"')->fetchColumn();
        $new24 = (int)$pdo->query(
            'SELECT COUNT(*) FROM registrations
             WHERE status = "active" AND registered_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)'
        )->fetchColumn();
        $alerts = (int)$pdo->query('SELECT COUNT(*) FROM events WHERE capacity_alert_sent = 1')->fetchColumn();
        $average = $events ? (int)round(array_sum(array_map(static fn($e) => (int)$e['fill_rate'], $events)) / count($events)) : 0;

        return [
            'success' => true,
            'total_registrations' => $total,
            'new_registrations_24h' => $new24,
            'average_fill_rate' => $average,
            'alerts_80' => $alerts,
            'top_events' => array_slice(array_map(static fn($event) => [
                'id' => (int)$event['id'],
                'title' => $event['title'],
                'capacity' => (int)$event['capacity'],
                'registrations_count' => (int)$event['registrations_count'],
                'fill_rate' => (int)$event['fill_rate'],
                'is_full' => (bool)$event['is_full'],
            ], $events), 0, 3),
            'generated_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function normalizeEvent(array $event): array
    {
        $event['id'] = (int)$event['id'];
        $event['capacity'] = (int)$event['capacity'];
        $event['registrations_count'] = (int)$event['registrations_count'];
        $event['remaining_places'] = (int)$event['remaining_places'];
        $event['is_full'] = (bool)$event['is_full'];
        $event['fill_rate'] = (int)$event['fill_rate'];
        $event['price'] = (float)$event['price'];
        return $event;
    }
}
