<?php
declare(strict_types=1);

class UserStats
{
    private const XP_PER_LEVEL = 1000;

    public static function get(int $userId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM user_stats WHERE user_id = ?');
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: [];
    }

    public static function addXp(int $userId, int $xp): array
    {
        $pdo = Database::connection();
        $stats = self::get($userId);

        $newTotalXp  = $stats['total_xp'] + $xp;
        $newCurrentXp = $stats['current_xp'] + $xp;
        $newLevel    = $stats['level'];
        $leveledUp   = false;

        while ($newCurrentXp >= self::XP_PER_LEVEL) {
            $newCurrentXp -= self::XP_PER_LEVEL;
            $newLevel++;
            $leveledUp = true;
        }

        $pdo->prepare('UPDATE user_stats SET total_xp=?, current_xp=?, level=? WHERE user_id=?')
            ->execute([$newTotalXp, $newCurrentXp, $newLevel, $userId]);

        if ($leveledUp) {
            ActivityLog::add($userId, 'level_up', "You reached Level {$newLevel}!");
        }

        return ['leveled_up' => $leveledUp, 'new_level' => $newLevel, 'total_xp' => $newTotalXp];
    }

    public static function incrementTasks(int $userId): void
    {
        Database::connection()->prepare('UPDATE user_stats SET tasks_completed = tasks_completed + 1 WHERE user_id=?')->execute([$userId]);
    }

    public static function incrementFocusSessions(int $userId, float $hours): void
    {
        Database::connection()->prepare('UPDATE user_stats SET focus_sessions = focus_sessions + 1, focus_hours = focus_hours + ? WHERE user_id=?')->execute([$hours, $userId]);
    }

    public static function incrementChallenges(int $userId): void
    {
        Database::connection()->prepare('UPDATE user_stats SET challenges_completed = challenges_completed + 1 WHERE user_id=?')->execute([$userId]);
    }

    public static function incrementAchievements(int $userId): void
    {
        Database::connection()->prepare('UPDATE user_stats SET achievements_unlocked = achievements_unlocked + 1 WHERE user_id=?')->execute([$userId]);
    }
}
