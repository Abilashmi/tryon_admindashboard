<?php
declare(strict_types=1);

class ActivityLog
{
    public static function add(int $userId, string $type, string $message): void
    {
        Database::connection()->prepare(
            'INSERT INTO activity_logs (user_id, type, message) VALUES (?,?,?)'
        )->execute([$userId, $type, $message]);
    }

    public static function recent(int $userId, int $limit = 20): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM activity_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT ?'
        );
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll();
    }
}
