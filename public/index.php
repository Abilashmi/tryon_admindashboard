<?php
declare(strict_types=1);

define('BASE', dirname(__DIR__));

require_once BASE . '/src/Database.php';
require_once BASE . '/src/Auth.php';
require_once BASE . '/src/Models/User.php';
require_once BASE . '/src/Models/UserStats.php';
require_once BASE . '/src/Models/Task.php';
require_once BASE . '/src/Models/Challenge.php';
require_once BASE . '/src/Models/Achievement.php';
require_once BASE . '/src/Models/Streak.php';
require_once BASE . '/src/Models/ActivityLog.php';
require_once BASE . '/src/Models/FocusSession.php';
require_once BASE . '/src/Models/Ticket.php';

Auth::start();

$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// Strip subdirectory prefix if running inside /tryon-dashboard/public
$uri = preg_replace('#^/tryon-dashboard/public#', '', $uri);
$uri = $uri ?: '/';

// ---------- JSON API ----------
if (str_starts_with($uri, '/api/')) {
    header('Content-Type: application/json');

    $requireAuth = function () {
        if (!Auth::check()) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthenticated']);
            exit;
        }
    };

    $json = fn() => (array)(json_decode(file_get_contents('php://input'), true) ?? []);

    match (true) {
        // Auth
        $uri === '/api/auth/register' && $method === 'POST' => (function () use ($json) {
            $d = $json();
            echo json_encode(Auth::register(
                trim($d['username'] ?? ''),
                trim($d['email'] ?? ''),
                $d['password'] ?? ''
            ));
        })(),

        $uri === '/api/auth/login' && $method === 'POST' => (function () use ($json) {
            $d = $json();
            echo json_encode(Auth::login(trim($d['email'] ?? ''), $d['password'] ?? ''));
        })(),

        $uri === '/api/auth/logout' && $method === 'POST' => (function () {
            Auth::logout();
            echo json_encode(['success' => true]);
        })(),

        $uri === '/api/auth/me' => (function () use ($requireAuth) {
            $requireAuth();
            echo json_encode(Auth::user());
        })(),

        // Dashboard
        $uri === '/api/dashboard' => (function () use ($requireAuth) {
            $requireAuth();
            $uid = Auth::userId();
            Challenge::refreshExpired($uid);
            echo json_encode([
                'user'         => Auth::user(),
                'stats'        => UserStats::get($uid),
                'tasks'        => Task::pending($uid),
                'recent_tasks' => Task::recent($uid),
                'challenges'   => Challenge::getActive($uid),
                'achievements' => Achievement::withProgress($uid),
                'streak'       => Streak::get($uid),
                'activity'     => ActivityLog::recent($uid),
            ]);
        })(),

        // Tasks
        $uri === '/api/tasks/create' && $method === 'POST' => (function () use ($requireAuth, $json) {
            $requireAuth();
            $d = $json();
            $title = trim($d['title'] ?? '');
            if ($title === '') { echo json_encode(['success' => false, 'message' => 'Title required.']); return; }
            $task = Task::create(Auth::userId(), $title, $d['difficulty'] ?? 'easy');
            echo json_encode(['success' => true, 'task' => $task]);
        })(),

        $uri === '/api/tasks/complete' && $method === 'POST' => (function () use ($requireAuth, $json) {
            $requireAuth();
            $d = $json();
            echo json_encode(Task::complete((int)($d['task_id'] ?? 0), Auth::userId()));
        })(),

        // Challenges
        $uri === '/api/challenges/claim' && $method === 'POST' => (function () use ($requireAuth, $json) {
            $requireAuth();
            $d = $json();
            echo json_encode(Challenge::claim((int)($d['challenge_id'] ?? 0), Auth::userId()));
        })(),

        // Focus sessions
        $uri === '/api/focus-sessions/create' && $method === 'POST' => (function () use ($requireAuth, $json) {
            $requireAuth();
            $d = $json();
            $id = FocusSession::create(Auth::userId(), (int)($d['duration_minutes'] ?? 25));
            echo json_encode(['success' => true, 'session_id' => $id]);
        })(),

        $uri === '/api/focus-sessions/complete' && $method === 'POST' => (function () use ($requireAuth, $json) {
            $requireAuth();
            $d = $json();
            echo json_encode(FocusSession::complete((int)($d['session_id'] ?? 0), Auth::userId()));
        })(),

        // Tickets
        $uri === '/api/tickets' && $method === 'GET' => (function () use ($requireAuth) {
            $requireAuth();
            $status = $_GET['status'] ?? 'all';
            $q      = trim($_GET['q'] ?? '');
            echo json_encode(['tickets' => Ticket::list(Auth::userId(), $status, $q)]);
        })(),

        $uri === '/api/tickets/stats' => (function () use ($requireAuth) {
            $requireAuth();
            echo json_encode(Ticket::stats(Auth::userId()));
        })(),

        $uri === '/api/tickets/create' && $method === 'POST' => (function () use ($requireAuth, $json) {
            $requireAuth();
            $d = $json();
            if (empty(trim($d['title'] ?? ''))) {
                echo json_encode(['success' => false, 'message' => 'Title required.']);
                return;
            }
            $ticket = Ticket::create(Auth::userId(), $d);
            echo json_encode(['success' => true, 'ticket' => $ticket]);
        })(),

        $uri === '/api/tickets/claim' && $method === 'POST' => (function () use ($requireAuth, $json) {
            $requireAuth();
            $d = $json();
            echo json_encode(Ticket::claim((int)($d['ticket_id'] ?? 0), Auth::userId()));
        })(),

        $uri === '/api/tickets/resolve' && $method === 'POST' => (function () use ($requireAuth, $json) {
            $requireAuth();
            $d = $json();
            echo json_encode(Ticket::resolve((int)($d['ticket_id'] ?? 0), Auth::userId()));
        })(),

        default => (function () {
            http_response_code(404);
            echo json_encode(['error' => 'Not found']);
        })(),
    };
    exit;
}

// ---------- HTML pages ----------
if (!Auth::check()) {
    if ($uri === '/register') { require BASE . '/views/register.php'; exit; }
    require BASE . '/views/login.php';
    exit;
}

if ($uri === '/logout') { Auth::logout(); header('Location: /tryon-dashboard/public/'); exit; }

require BASE . '/views/dashboard.php';
