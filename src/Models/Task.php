<?php
declare(strict_types=1);

class Task
{
    private const XP_MAP = ['easy' => 10, 'medium' => 25, 'hard' => 50, 'epic' => 100];

    public static function create(int $userId, string $title, string $difficulty): array
    {
        $difficulty = in_array($difficulty, ['easy','medium','hard','epic']) ? $difficulty : 'easy';
        $xp = self::XP_MAP[$difficulty];
        $pdo = Database::connection();
        $pdo->prepare('INSERT INTO tasks (user_id, title, difficulty, xp_reward) VALUES (?,?,?,?)')->execute([$userId, $title, $difficulty, $xp]);
        return ['id' => (int)$pdo->lastInsertId(), 'title' => $title, 'difficulty' => $difficulty, 'xp_reward' => $xp];
    }

    public static function complete(int $taskId, int $userId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ? AND user_id = ? AND completed = 0');
        $stmt->execute([$taskId, $userId]);
        $task = $stmt->fetch();

        if (!$task) return ['success' => false, 'message' => 'Task not found or already completed.'];

        $pdo->prepare('UPDATE tasks SET completed = 1, completed_at = NOW() WHERE id = ?')->execute([$taskId]);
        UserStats::incrementTasks($userId);
        $xpResult = UserStats::addXp($userId, $task['xp_reward']);
        Streak::update($userId);
        Challenge::updateProgress($userId, 'task');
        Achievement::checkUnlocks($userId);

        ActivityLog::add($userId, 'task', "Completed task \"{$task['title']}\" (+{$task['xp_reward']} XP)");

        return ['success' => true, 'xp_earned' => $task['xp_reward'], 'leveled_up' => $xpResult['leveled_up'], 'new_level' => $xpResult['new_level']];
    }

    public static function recent(int $userId, int $limit = 5): array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM tasks WHERE user_id = ? AND completed = 1 ORDER BY completed_at DESC LIMIT ?');
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll();
    }

    public static function pending(int $userId): array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM tasks WHERE user_id = ? AND completed = 0 ORDER BY created_at DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
}
