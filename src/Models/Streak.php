<?php
declare(strict_types=1);

class Streak
{
    public static function get(int $userId): array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM streaks WHERE user_id = ?');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if ($row) {
            $row['week_days'] = json_decode($row['week_days'] ?? '[]', true) ?: [];
        }
        return $row ?: ['current_streak' => 0, 'best_streak' => 0, 'week_days' => []];
    }

    public static function update(int $userId): void
    {
        $pdo   = Database::connection();
        $today = date('Y-m-d');
        $data  = self::get($userId);

        $last = $data['last_activity_date'];
        $current = (int)$data['current_streak'];
        $best    = (int)$data['best_streak'];

        if ($last === $today) {
            // already counted today
        } elseif ($last === date('Y-m-d', strtotime('-1 day'))) {
            $current++;
        } else {
            $current = 1;
        }

        $best = max($best, $current);

        $weekDays = $data['week_days'];
        $dayName  = strtolower(date('D'));
        if (!in_array($dayName, $weekDays)) {
            $weekDays[] = $dayName;
        }

        $pdo->prepare(
            'UPDATE streaks SET current_streak=?, best_streak=?, last_activity_date=?, week_days=? WHERE user_id=?'
        )->execute([$current, $best, $today, json_encode($weekDays), $userId]);
    }
}
