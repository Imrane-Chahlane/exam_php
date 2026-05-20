<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/UserModel.php';

final class RegistrationModel
{
    public function createRegistration(int $eventId, string $name, string $email): array
    {
        $pdo = Database::getInstance();
        $users = new UserModel();

        if ($eventId <= 0 || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Donnees d inscription invalides.', 'status' => 400];
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'SELECT e.*, c.slug AS category, c.color AS category_color, u.email AS organizer_email,
                        (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = "active") AS registrations_count
                 FROM events e
                 JOIN categories c ON c.id = e.category_id
                 JOIN users u ON u.id = e.organizer_id
                 WHERE e.id = :id
                 FOR UPDATE'
            );
            $stmt->execute([':id' => $eventId]);
            $event = $stmt->fetch();

            if (!$event) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Evenement introuvable.', 'status' => 404];
            }

            $currentCount = (int)$event['registrations_count'];
            $capacity = (int)$event['capacity'];
            if ($currentCount >= $capacity) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Evenement complet.', 'is_full' => true, 'status' => 409];
            }

            $stmt = $pdo->prepare(
                'SELECT id FROM registrations
                 WHERE event_id = :event_id AND participant_email = :email AND status = "active"'
            );
            $stmt->execute([':event_id' => $eventId, ':email' => $email]);
            if ($stmt->fetch()) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Vous etes deja inscrit a cet evenement.', 'status' => 409];
            }

            $userId = $users->findOrCreateParticipant($name, $email);
            $token = bin2hex(random_bytes(32));
            $stmt = $pdo->prepare(
                'INSERT INTO registrations
                 (event_id, user_id, participant_name, participant_email, token, registered_at, status)
                 VALUES (:event_id, :user_id, :name, :email, :token, NOW(), "active")'
            );
            $stmt->execute([
                ':event_id' => $eventId,
                ':user_id' => $userId,
                ':name' => $name,
                ':email' => $email,
                ':token' => $token,
            ]);

            $registrationId = (int)$pdo->lastInsertId();
            $newCount = $currentCount + 1;
            $fillRate = (int)round(($newCount / $capacity) * 100);
            $sendAlert = false;

            if ($fillRate >= 80 && (int)$event['capacity_alert_sent'] === 0) {
                $stmt = $pdo->prepare(
                    'UPDATE events SET capacity_alert_sent = 1, updated_at = NOW()
                     WHERE id = :id AND capacity_alert_sent = 0'
                );
                $stmt->execute([':id' => $eventId]);
                $sendAlert = $stmt->rowCount() === 1;
            }

            $pdo->commit();

            return [
                'success' => true,
                'message' => 'Inscription reussie',
                'event_id' => $eventId,
                'registration_id' => $registrationId,
                'registrations_count' => $newCount,
                'capacity' => $capacity,
                'fill_rate' => $fillRate,
                'is_full' => $newCount >= $capacity,
                'send_alert' => $sendAlert,
                'status' => 200,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[EventHub] RegistrationModel::createRegistration: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur serveur pendant l inscription.', 'status' => 500];
        }
    }

    public function unsubscribe(string $token): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, status FROM registrations WHERE token = :token LIMIT 1');
        $stmt->execute([':token' => $token]);
        $registration = $stmt->fetch();

        if (!$registration) {
            return ['success' => false, 'message' => 'Lien de desinscription invalide.'];
        }

        if ($registration['status'] !== 'active') {
            return ['success' => true, 'message' => 'Cette inscription est deja annulee.'];
        }

        $stmt = $pdo->prepare(
            'UPDATE registrations
             SET status = "cancelled", cancelled_at = NOW()
             WHERE token = :token AND status = "active"'
        );
        $stmt->execute([':token' => $token]);

        return ['success' => true, 'message' => 'Desinscription reussie. Votre place est maintenant liberee.'];
    }
}
