<?php
declare(strict_types=1);

class Achievement
{
    public static function all(): array
    {
        return Database::connection()->query('SELECT * FROM achievements ORDER BY id')->fetchAll();
    }

    public static function userUnlocked(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT achievement_id FROM user_achievements WHERE user_id = ?'
        );
        $stmt->execute([$userId]);
        return array_column($stmt->fetchAll(), 'achievement_id');
    }

    public static function checkUnlocks(int $userId): void
    {
        $pdo = Database::connection();
        $stats = UserStats::get($userId);
        $streak = Streak::get($userId);
        $unlocked = self::userUnlocked($userId);
        $achievements = self::all();

        foreach ($achievements as $a) {
            if (in_array($a['id'], $unlocked)) continue;

            $value = match ($a['condition_type']) {
                'tasks_completed'      => $stats['tasks_completed'],
                'total_xp'             => $stats['total_xp'],
                'level'                => $stats['level'],
                'focus_sessions'       => $stats['focus_sessions'],
                'challenges_completed' => $stats['challenges_completed'],
                'current_streak'       => $streak['current_streak'] ?? 0,
                default                => 0,
            };

            if ($value >= $a['condition_value']) {
                $pdo->prepare('INSERT IGNORE INTO user_achievements (user_id, achievement_id) VALUES (?,?)')->execute([$userId, $a['id']]);
                UserStats::incrementAchievements($userId);
                UserStats::addXp($userId, $a['xp_reward']);
                ActivityLog::add($userId, 'achievement', "Achievement unlocked: {$a['name']}!");
            }
        }
    }

    public static function withProgress(int $userId): array
    {
        $stats     = UserStats::get($userId);
        $streak    = Streak::get($userId);
        $unlocked  = self::userUnlocked($userId);
        $achievements = self::all();

        return array_map(function ($a) use ($stats, $streak, $unlocked) {
            $current = match ($a['condition_type']) {
                'tasks_completed'      => $stats['tasks_completed'] ?? 0,
                'total_xp'             => $stats['total_xp'] ?? 0,
                'level'                => $stats['level'] ?? 1,
                'focus_sessions'       => $stats['focus_sessions'] ?? 0,
                'challenges_completed' => $stats['challenges_completed'] ?? 0,
                'current_streak'       => $streak['current_streak'] ?? 0,
                default                => 0,
            };
            $a['is_unlocked'] = in_array($a['id'], $unlocked);
            $a['progress']    = min($current, $a['condition_value']);
            $a['percentage']  = $a['condition_value'] > 0 ? min(100, round(($current / $a['condition_value']) * 100)) : 0;
            return $a;
        }, $achievements);
    }
}
