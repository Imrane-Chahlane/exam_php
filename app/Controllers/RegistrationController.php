<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../Models/RegistrationModel.php';
require_once __DIR__ . '/MailController.php';

final class RegistrationController extends Controller
{
    private RegistrationModel $registrations;

    public function __construct()
    {
        $this->registrations = new RegistrationModel();
    }

    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Methode non autorisee.'], 405);
        }

        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            $data = $_POST;
        }

        $result = $this->registrations->createRegistration(
            (int)($data['event_id'] ?? 0),
            trim((string)($data['name'] ?? '')),
            trim((string)($data['email'] ?? ''))
        );

        if (!$result['success']) {
            $this->json($result, (int)($result['status'] ?? 400));
        }

        $mail = new MailController();
        $result['email_sent'] = $mail->sendConfirmation((int)$result['registration_id']);
        $result['alert_sent'] = !empty($result['send_alert'])
            ? $mail->sendCapacityAlert((int)$result['event_id'])
            : false;

        unset($result['send_alert'], $result['status']);
        $this->json($result);
    }

    public function unsubscribe(): void
    {
        $token = trim((string)($_GET['token'] ?? ''));
        $result = ['success' => false, 'message' => 'Lien de desinscription invalide.'];

        if ($token !== '') {
            try {
                $result = $this->registrations->unsubscribe($token);
            } catch (Throwable $e) {
                error_log('[EventHub] RegistrationController::unsubscribe: ' . $e->getMessage());
                $result = ['success' => false, 'message' => 'Erreur serveur pendant la desinscription.'];
            }
        }

        $this->view('events/unsubscribe', $result);
    }
}
