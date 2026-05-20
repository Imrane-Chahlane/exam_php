<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../Models/EventModel.php';

class EventController extends Controller
{
    private EventModel $events;

    public function __construct()
    {
        $this->events = new EventModel();
    }

    public function index(): void
    {
        $this->view('events/index');
    }

    public function dashboard(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['role'] = $_SESSION['role'] ?? 'organizer';
        $this->view('dashboard/index');
    }

    public function apiEvents(): void
    {
        try {
            $filters = $_GET;
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $body = json_decode(file_get_contents('php://input'), true);
                if (is_array($body)) {
                    $filters = array_merge($filters, $body);
                }
            }

            $this->json(['success' => true, 'events' => $this->events->search($filters)]);
        } catch (Throwable $e) {
            error_log('[EventHub] EventController::apiEvents: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Erreur lors du chargement des evenements.'], 500);
        }
    }

    public function create(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Methode non autorisee.'], 405);
        }

        $data = $_POST;
        $json = json_decode(file_get_contents('php://input'), true);
        if (is_array($json)) {
            $data = $json;
        }

        $result = $this->events->create($data);
        $this->json($result, $result['success'] ? 200 : 400);
    }

    public function apiStats(): void
    {
        try {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['role'] = $_SESSION['role'] ?? 'organizer';
            $this->json($this->events->dashboardStats());
        } catch (Throwable $e) {
            error_log('[EventHub] EventController::apiStats: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Erreur dashboard.'], 500);
        }
    }
}
