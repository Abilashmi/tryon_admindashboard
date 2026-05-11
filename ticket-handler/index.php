<?php
declare(strict_types=1);
session_start();

define('TH_BASE',   dirname(__DIR__));
define('TH_WEB',    '/tryon-dashboard/ticket-handler');
define('TH_ASSETS', TH_WEB . '/assets');

require_once TH_BASE . '/config/database.php';
require_once TH_BASE . '/src/Database.php';
require_once TH_BASE . '/src/Models/UserStats.php';
require_once TH_BASE . '/src/Models/ActivityLog.php';
require_once TH_BASE . '/src/Models/Achievement.php';
require_once TH_BASE . '/src/Models/Ticket.php';

// ── Auth helpers ────────────────────────────────────────────
function th_uid(): ?int  { return isset($_SESSION['TH_uid']) ? (int)$_SESSION['TH_uid'] : null; }
function th_check(): bool { return th_uid() !== null; }

function th_user(): array
{
    if (!th_check()) return [];
    $s = Database::connection()->prepare('SELECT id,username,email FROM users WHERE id=?');
    $s->execute([th_uid()]);
    return $s->fetch() ?: [];
}

function th_login(string $email, string $pw): array
{
    $s = Database::connection()->prepare('SELECT * FROM users WHERE email=?');
    $s->execute([trim($email)]);
    $u = $s->fetch();
    if (!$u || !password_verify($pw, $u['password'])) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }
    $_SESSION['TH_uid']  = $u['id'];
    $_SESSION['TH_name'] = $u['username'];
    return ['success' => true, 'user' => ['id' => $u['id'], 'username' => $u['username']]];
}

function th_logout(): void { unset($_SESSION['TH_uid'], $_SESSION['TH_name']); }

// ── Router ──────────────────────────────────────────────────
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$uri    = preg_replace('#^' . preg_quote(TH_WEB, '#') . '#', '', $uri) ?: '/';

// ── JSON API ────────────────────────────────────────────────
if (str_starts_with($uri, '/api/')) {
    header('Content-Type: application/json');
    $json = fn() => (array)(json_decode(file_get_contents('php://input'), true) ?? []);
    $auth = function () {
        if (!th_check()) { http_response_code(401); echo json_encode(['error' => 'Unauthenticated']); exit; }
    };

    match (true) {

        $uri === '/api/auth/login' && $method === 'POST' => (function () use ($json) {
            $d = $json();
            echo json_encode(th_login(trim($d['email'] ?? ''), $d['password'] ?? ''));
        })(),

        $uri === '/api/auth/logout' && $method === 'POST' => (function () {
            th_logout();
            echo json_encode(['success' => true]);
        })(),

        $uri === '/api/me' => (function () use ($auth) {
            $auth();
            $uid  = th_uid();
            $user = th_user();
            echo json_encode(['user' => $user, 'stats' => UserStats::get($uid)]);
        })(),

        $uri === '/api/dashboard' => (function () use ($auth) {
            $auth();
            $uid = th_uid();
            echo json_encode([
                'user'         => th_user(),
                'stats'        => UserStats::get($uid),
                'ticket_stats' => Ticket::stats($uid),
                'open_tickets' => Ticket::list($uid, 'open'),
                'activity'     => ActivityLog::recent($uid, 8),
            ]);
        })(),

        $uri === '/api/tickets' && $method === 'GET' => (function () use ($auth) {
            $auth();
            $status = $_GET['status'] ?? 'all';
            $q      = trim($_GET['q'] ?? '');
            echo json_encode(['tickets' => Ticket::list(th_uid(), $status, $q)]);
        })(),

        $uri === '/api/tickets/stats' => (function () use ($auth) {
            $auth();
            echo json_encode(Ticket::stats(th_uid()));
        })(),

        $uri === '/api/tickets/create' && $method === 'POST' => (function () use ($auth, $json) {
            $auth();
            $d = $json();
            if (empty(trim($d['title'] ?? ''))) {
                echo json_encode(['success' => false, 'message' => 'Title required.']);
                return;
            }
            echo json_encode(['success' => true, 'ticket' => Ticket::create(th_uid(), $d)]);
        })(),

        $uri === '/api/tickets/claim' && $method === 'POST' => (function () use ($auth, $json) {
            $auth();
            $d = $json();
            echo json_encode(Ticket::claim((int)($d['ticket_id'] ?? 0), th_uid()));
        })(),

        $uri === '/api/tickets/resolve' && $method === 'POST' => (function () use ($auth, $json) {
            $auth();
            $d = $json();
            echo json_encode(Ticket::resolve((int)($d['ticket_id'] ?? 0), th_uid()));
        })(),

        default => (function () { http_response_code(404); echo json_encode(['error' => 'Not found']); })(),
    };
    exit;
}

// ── HTML pages ──────────────────────────────────────────────
if ($uri === '/logout') { th_logout(); header('Location: ' . TH_WEB . '/'); exit; }

if (!th_check()) {
    require __DIR__ . '/views/login.php';
    exit;
}

require __DIR__ . '/views/dashboard.php';
