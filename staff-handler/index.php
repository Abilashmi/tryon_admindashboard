<?php
declare(strict_types=1);
session_start();

define('SH_BASE', dirname(__DIR__));
define('SH_WEB', '/tryon-dashboard/staff-handler');
define('SH_ASSETS', SH_WEB . '/assets');

require_once SH_BASE . '/config/database.php';
require_once SH_BASE . '/src/Database.php';
require_once SH_BASE . '/src/Models/User.php';
require_once SH_BASE . '/src/Models/UserStats.php';
require_once SH_BASE . '/src/Models/Ticket.php';

function sh_uid(): ?int
{
    return isset($_SESSION['SH_uid']) ? (int)$_SESSION['SH_uid'] : null;
}

function sh_check(): bool
{
    return sh_uid() !== null;
}

function sh_user(): array
{
    if (!sh_check()) return [];
    $stmt = Database::connection()->prepare('SELECT id, username, email FROM users WHERE id = ?');
    $stmt->execute([sh_uid()]);
    return $stmt->fetch() ?: [];
}

function sh_login(string $email, string $password): array
{
    $identifier = trim($email);
    $stmt = Database::connection()->prepare('SELECT id, username, email, password FROM users WHERE email = ? OR username = ?');
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    $_SESSION['SH_uid'] = (int)$user['id'];
    $_SESSION['SH_name'] = $user['username'];

    return ['success' => true, 'user' => ['id' => (int)$user['id'], 'username' => $user['username'], 'email' => $user['email']]];
}

function sh_logout(): void
{
    unset($_SESSION['SH_uid'], $_SESSION['SH_name']);
}

function sh_dashboard_data(array $user, array $stats): array
{
    $assignedTickets = Ticket::list((int)$user['id'], 'all');
    $ticketStats = Ticket::stats((int)$user['id']);
    $openTickets = array_values(array_filter($assignedTickets, fn(array $ticket) => in_array($ticket['status'], ['open', 'in_progress'], true)));
    $resolvedToday = (int)($ticketStats['resolved_today'] ?? 0);
    $totalAssigned = max(1, (int)($ticketStats['total'] ?? count($assignedTickets)));
    $completionRate = (int)round(((int)($ticketStats['resolved'] ?? 0) / $totalAssigned) * 100);

    return [
        'user' => $user,
        'stats' => $stats,
        'ticket_stats' => $ticketStats,
        'assigned_tickets' => $assignedTickets,
        'overview' => [
            'completion_rate' => $completionRate,
            'assigned_total' => $totalAssigned,
            'open_count' => (int)($ticketStats['open'] ?? 0),
            'in_progress' => (int)($ticketStats['in_progress'] ?? 0),
            'resolved_today' => $resolvedToday,
            'avg_resolution_min' => (int)($ticketStats['avg_resolution_min'] ?? 0),
            'speed_bonuses' => (int)($ticketStats['speed_bonuses'] ?? 0),
            'heatmap' => [
                0.24, 0.38, 0.52, 0.42, 0.18, 0.12,
                0.33, 0.55, 0.71, 0.59, 0.47, 0.24,
                0.18, 0.29, 0.61, 0.77, 0.66, 0.35,
                0.11, 0.21, 0.43, 0.58, 0.52, 0.19,
                0.09, 0.16, 0.34, 0.51, 0.47, 0.15,
                0.08, 0.13, 0.28, 0.45, 0.49, 0.22,
            ],
        ],
        'workload' => [
            ['label' => 'Open tickets', 'value' => (int)($ticketStats['open'] ?? 0)],
            ['label' => 'In progress', 'value' => (int)($ticketStats['in_progress'] ?? 0)],
            ['label' => 'Resolved', 'value' => (int)($ticketStats['resolved'] ?? 0)],
        ],
        'shifts' => [
            ['title' => 'Security Perimeter Alpha', 'time' => '05:00 AM - 09:00 AM', 'status' => 'In Progress', 'badge' => 'yellow', 'avatars' => ['SJ', 'MC']],
            ['title' => 'Logistics Loading Bay 4', 'time' => '10:00 AM - 02:00 PM', 'status' => 'Scheduled', 'badge' => 'gray', 'avatars' => ['ER', 'DH']],
            ['title' => 'First Aid Post B', 'time' => '03:30 PM - 06:00 PM', 'status' => 'Scheduled', 'badge' => 'gray', 'avatars' => ['PS']],
        ],
        'actions' => [
            ['title' => 'Assigned queue refreshed', 'time' => '2 minutes ago'],
            ['title' => 'One ticket moved to in progress', 'time' => '18 minutes ago'],
            ['title' => 'Completion summary updated', 'time' => '1 hour ago'],
        ],
    ];
}

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$uri = preg_replace('#^' . preg_quote(SH_WEB, '#') . '#', '', $uri) ?: '/';

if (str_starts_with($uri, '/api/')) {
    header('Content-Type: application/json');
    $json = fn() => (array)(json_decode(file_get_contents('php://input'), true) ?? []);

    match (true) {
        $uri === '/api/auth/login' && $method === 'POST' => (function () use ($json) {
            $data = $json();
            echo json_encode(sh_login(trim($data['email'] ?? ''), $data['password'] ?? ''));
        })(),
        $uri === '/api/auth/logout' && $method === 'POST' => (function () {
            sh_logout();
            echo json_encode(['success' => true]);
        })(),
        $uri === '/api/me' => (function () {
            if (!sh_check()) { http_response_code(401); echo json_encode(['error' => 'Unauthenticated']); return; }
            $user = sh_user();
            echo json_encode(['user' => $user, 'stats' => UserStats::get(sh_uid())]);
        })(),
        $uri === '/api/dashboard' => (function () {
            if (!sh_check()) { http_response_code(401); echo json_encode(['error' => 'Unauthenticated']); return; }
            $user = sh_user();
            $stats = UserStats::get(sh_uid());
            echo json_encode(sh_dashboard_data($user, $stats));
        })(),
        $uri === '/api/tickets/claim' && $method === 'POST' => (function () use ($json) {
            if (!sh_check()) { http_response_code(401); echo json_encode(['error' => 'Unauthenticated']); return; }
            $data = $json();
            echo json_encode(Ticket::claim((int)($data['ticket_id'] ?? 0), sh_uid()));
        })(),
        $uri === '/api/tickets/resolve' && $method === 'POST' => (function () use ($json) {
            if (!sh_check()) { http_response_code(401); echo json_encode(['error' => 'Unauthenticated']); return; }
            $data = $json();
            echo json_encode(Ticket::resolve((int)($data['ticket_id'] ?? 0), sh_uid()));
        })(),
        default => (function () {
            http_response_code(404);
            echo json_encode(['error' => 'Not found']);
        })(),
    };
    exit;
}

if ($uri === '/logout') {
    sh_logout();
    header('Location: ' . SH_WEB . '/');
    exit;
}

if (!sh_check()) {
    require __DIR__ . '/views/login.php';
    exit;
}

$user = sh_user();
$stats = UserStats::get(sh_uid());
$staffData = sh_dashboard_data($user, $stats);
require __DIR__ . '/views/dashboard.php';
