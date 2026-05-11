<?php
declare(strict_types=1);

class Challenge
{
    public static function getActive(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM challenges WHERE user_id = ? AND expires_at > NOW() ORDER BY type, created_at DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function claim(int $challengeId, int $userId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM challenges WHERE id = ? AND user_id = ?');
        $stmt->execute([$challengeId, $userId]);
        $c = $stmt->fetch();

        if (!$c) return ['success' => false, 'message' => 'Challenge not found.'];
        if ($c['claimed']) return ['success' => false, 'message' => 'Already claimed.'];
        if ($c['progress'] < $c['goal']) return ['success' => false, 'message' => 'Challenge not yet completed.'];

        $pdo->prepare('UPDATE challenges SET claimed = 1 WHERE id = ?')->execute([$challengeId]);
        UserStats::incrementChallenges($userId);
        $xpResult = UserStats::addXp($userId, $c['xp_reward']);
        Achievement::checkUnlocks($userId);
        ActivityLog::add($userId, 'challenge', "Claimed reward for \"{$c['title']}\" (+{$c['xp_reward']} XP)");

        return ['success' => true, 'xp_earned' => $c['xp_reward'], 'leveled_up' => $xpResult['leveled_up']];
    }

    public static function updateProgress(int $userId, string $type): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT * FROM challenges WHERE user_id = ? AND expires_at > NOW() AND claimed = 0'
        );
        $stmt->execute([$userId]);
        $challenges = $stmt->fetchAll();

        foreach ($challenges as $c) {
            $shouldUpdate = false;
            if ($type === 'task' && str_contains(strtolower($c['title']), 'task')) $shouldUpdate = true;
            if ($type === 'task' && str_contains(strtolower($c['description'] ?? ''), 'task')) $shouldUpdate = true;
            if ($type === 'focus' && str_contains(strtolower($c['title']), 'focus')) $shouldUpdate = true;
            if ($type === 'task' && $c['progress'] < $c['goal'] && str_contains(strtolower($c['title']), 'complete')) $shouldUpdate = true;

            if ($shouldUpdate && $c['progress'] < $c['goal']) {
                $pdo->prepare('UPDATE challenges SET progress = progress + 1 WHERE id = ?')->execute([$c['id']]);
            }
        }
    }

    public static function refreshExpired(int $userId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM challenges WHERE user_id = ? AND expires_at > NOW()');
        $stmt->execute([$userId]);
        if ((int)$stmt->fetchColumn() > 0) return;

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
