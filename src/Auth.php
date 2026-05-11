<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function check(): bool
    {
        self::start();
        return isset($_SESSION['user_id']);
    }

    public static function userId(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    public static function user(): ?array
    {
        if (!self::check()) return null;
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id, username, email, created_at FROM users WHERE id = ?');
        $stmt->execute([self::userId()]);
        return $stmt->fetch() ?: null;
    }

    public static function register(string $username, string $email, string $password): array
    {
        $pdo = Database::connection();

        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
        $check->execute([$email, $username]);
        if ($check->fetch()) {
            return ['success' => false, 'message' => 'Username or email already exists.'];
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $pdo->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)')->execute([$username, $email, $hash]);
        $userId = (int)$pdo->lastInsertId();

        $pdo->prepare('INSERT INTO user_stats (user_id) VALUES (?)')->execute([$userId]);
        $pdo->prepare('INSERT INTO streaks (user_id, week_days) VALUES (?, ?)')->execute([$userId, json_encode([])]);

        self::createDefaultChallenges($userId);

        self::start();
        $_SESSION['user_id'] = $userId;
        return ['success' => true];
    }

    public static function login(string $email, string $password): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id, password FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Invalid email or password.'];
        }

        self::start();
        $_SESSION['user_id'] = (int)$user['id'];
        return ['success' => true];
    }

    public static function logout(): void
    {
        self::start();
        session_destroy();
    }

    private static function createDefaultChallenges(int $userId): void
    {
        $pdo = Database::connection();
        $now = new DateTime();
        $dailyExpiry = (clone $now)->modify('+1 day')->format('Y-m-d H:i:s');
        $weeklyExpiry = (clone $now)->modify('+7 days')->format('Y-m-d H:i:s');

        $challenges = [
            ['Complete 3 tasks today', 'Finish any 3 tasks', 'daily', 3, 75, $dailyExpiry],
            ['2-Hour Focus Sprint', 'Complete 2 hours of focused work', 'daily', 2, 100, $dailyExpiry],
            ['Weekly Warrior', 'Complete 10 tasks this week', 'weekly', 10, 200, $weeklyExpiry],
            ['Focus Champion', 'Complete 5 focus sessions this week', 'weekly', 5, 150, $weeklyExpiry],
        ];

        $stmt = $pdo->prepare('INSERT INTO challenges (user_id, title, description, type, goal, xp_reward, expires_at) VALUES (?,?,?,?,?,?,?)');
        foreach ($challenges as $c) {
            $stmt->execute(array_merge([$userId], $c));
        }
    }
}
