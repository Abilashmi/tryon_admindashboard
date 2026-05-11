<?php
declare(strict_types=1);

class FocusSession
{
    public static function create(int $userId, int $minutes): int
    {
        $pdo = Database::connection();
        $pdo->prepare('INSERT INTO focus_sessions (user_id, duration_minutes) VALUES (?,?)')->execute([$userId, $minutes]);
        return (int)$pdo->lastInsertId();
    }

    public static function complete(int $sessionId, int $userId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM focus_sessions WHERE id = ? AND user_id = ? AND completed = 0');
        $stmt->execute([$sessionId, $userId]);
        $session = $stmt->fetch();

        if (!$session) return ['success' => false, 'message' => 'Session not found.'];

        $pdo->prepare('UPDATE focus_sessions SET completed = 1, completed_at = NOW() WHERE id = ?')->execute([$sessionId]);

        $hours = round($session['duration_minutes'] / 60, 2);
        UserStats::incrementFocusSessions($userId, $hours);
        UserStats::addXp($userId, 30);
        Challenge::updateProgress($userId, 'focus');
        Achievement::checkUnlocks($userId);
        ActivityLog::add($userId, 'task', "Completed {$session['duration_minutes']}-min focus session (+30 XP)");

        return ['success' => true, 'xp_earned' => 30];
    }
}
