<?php
declare(strict_types=1);

class Ticket
{
    private const XP_MAP   = ['low' => 10, 'medium' => 25, 'high' => 50, 'critical' => 100];
    private const SPD_BONUS = 25;

    /* ── Create ─────────────────────────────────────────── */
    public static function create(int $uid, array $d): array
    {
        $priority = in_array($d['priority'] ?? '', ['low','medium','high','critical']) ? $d['priority'] : 'medium';
        $category = in_array($d['category'] ?? '', ['bug','feature','billing','account','delivery','other']) ? $d['category'] : 'other';
        $xp  = self::XP_MAP[$priority];
        $pdo = Database::connection();
        $pdo->prepare(
            'INSERT INTO tickets (user_id,title,description,priority,category,raised_by,store_name,xp_reward)
             VALUES (?,?,?,?,?,?,?,?)'
        )->execute([
            $uid,
            trim($d['title']       ?? ''),
            trim($d['description'] ?? ''),
            $priority,
            $category,
            trim($d['raised_by']   ?? 'Customer'),
            trim($d['store_name']  ?? ''),
            $xp,
        ]);
        return self::byId((int)$pdo->lastInsertId());
    }

    /* ── List ───────────────────────────────────────────── */
    public static function list(int $uid, string $status = 'all', string $q = ''): array
    {
        $sql    = 'SELECT * FROM tickets WHERE user_id = ?';
        $params = [$uid];

        if ($status !== 'all') {
            $sql   .= ' AND status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $sql   .= ' AND (title LIKE ? OR store_name LIKE ? OR raised_by LIKE ?)';
            $like   = '%' . $q . '%';
            $params = array_merge($params, [$like, $like, $like]);
        }
        $sql .= ' ORDER BY FIELD(priority,"critical","high","medium","low"), created_at DESC';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /* ── Claim (open → in_progress) ─────────────────────── */
    public static function claim(int $id, int $uid): array
    {
        $pdo  = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM tickets WHERE id=? AND user_id=? AND status="open"');
        $stmt->execute([$id, $uid]);
        $t    = $stmt->fetch();
        if (!$t) return ['success' => false, 'message' => 'Ticket not found or not open.'];

        $pdo->prepare('UPDATE tickets SET status="in_progress", assigned_at=NOW() WHERE id=?')->execute([$id]);
        ActivityLog::add($uid, 'task', "Claimed ticket #" . str_pad((string)$id, 4, '0', STR_PAD_LEFT) . ": \"{$t['title']}\"");

        return ['success' => true];
    }

    /* ── Resolve (in_progress → resolved) + XP ──────────── */
    public static function resolve(int $id, int $uid): array
    {
        $pdo  = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM tickets WHERE id=? AND user_id=? AND status="in_progress"');
        $stmt->execute([$id, $uid]);
        $t    = $stmt->fetch();
        if (!$t) return ['success' => false, 'message' => 'Ticket not found or not in progress.'];

        $pdo->prepare('UPDATE tickets SET status="resolved", resolved_at=NOW() WHERE id=?')->execute([$id]);

        $xp  = (int)$t['xp_reward'];
        $spd = 0;
        if (!empty($t['assigned_at'])) {
            $diffMin = (time() - strtotime($t['assigned_at'])) / 60;
            if ($diffMin <= 60) {
                $spd = self::SPD_BONUS;
                $pdo->prepare('UPDATE tickets SET speed_bonus_claimed=1 WHERE id=?')->execute([$id]);
            }
        }
        $total  = $xp + $spd;
        $xpRes  = UserStats::addXp($uid, $total);
        Achievement::checkUnlocks($uid);

        $pad = str_pad((string)$id, 4, '0', STR_PAD_LEFT);
        $msg = "Resolved ticket #{$pad}: \"{$t['title']}\" (+{$total} XP)";
        if ($spd) $msg .= ' ⚡ Speed Bonus!';
        ActivityLog::add($uid, 'task', $msg);

        return [
            'success'     => true,
            'xp_earned'   => $total,
            'speed_bonus' => $spd,
            'leveled_up'  => $xpRes['leveled_up'],
            'new_level'   => $xpRes['new_level'],
        ];
    }

    /* ── Stats ──────────────────────────────────────────── */
    public static function stats(int $uid): array
    {
        $pdo = Database::connection();

        $c = $pdo->prepare('SELECT status, COUNT(*) n FROM tickets WHERE user_id=? GROUP BY status');
        $c->execute([$uid]);
        $sc = [];
        foreach ($c->fetchAll() as $r) $sc[$r['status']] = (int)$r['n'];

        $rt = $pdo->prepare('SELECT COUNT(*) FROM tickets WHERE user_id=? AND status="resolved" AND DATE(resolved_at)=CURDATE()');
        $rt->execute([$uid]);

        $av = $pdo->prepare('SELECT AVG(TIMESTAMPDIFF(MINUTE,assigned_at,resolved_at)) FROM tickets WHERE user_id=? AND status="resolved" AND assigned_at IS NOT NULL');
        $av->execute([$uid]);

        $xp = $pdo->prepare('SELECT SUM(xp_reward + IF(speed_bonus_claimed=1,25,0)) FROM tickets WHERE user_id=? AND status="resolved"');
        $xp->execute([$uid]);

        $sb = $pdo->prepare('SELECT COUNT(*) FROM tickets WHERE user_id=? AND speed_bonus_claimed=1');
        $sb->execute([$uid]);

        $total = array_sum(array_values($sc));

        return [
            'open'               => $sc['open']        ?? 0,
            'in_progress'        => $sc['in_progress']  ?? 0,
            'resolved'           => $sc['resolved']     ?? 0,
            'closed'             => $sc['closed']       ?? 0,
            'total'              => $total,
            'resolved_today'     => (int)$rt->fetchColumn(),
            'avg_resolution_min' => (int)round((float)($av->fetchColumn() ?: 0)),
            'xp_from_tickets'    => (int)($xp->fetchColumn() ?: 0),
            'speed_bonuses'      => (int)$sb->fetchColumn(),
        ];
    }

    /* ── By ID ──────────────────────────────────────────── */
    public static function byId(int $id): array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM tickets WHERE id=?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: [];
    }
}
