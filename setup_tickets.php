<?php
/**
 * Ticket Handler Setup
 * Run once: http://localhost/tryon-dashboard/setup_tickets.php
 * Creates the tickets table, adds ticket achievements, and seeds sample tickets.
 */

$host    = 'localhost';
$dbName  = 'gamified_dashboard';
$dbUser  = 'root';
$dbPass  = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    // 1. Tickets table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tickets (
            id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id       INT UNSIGNED NOT NULL,
            raised_by     VARCHAR(100)  DEFAULT 'Customer',
            store_name    VARCHAR(100)  DEFAULT '',
            title         VARCHAR(200)  NOT NULL,
            description   TEXT,
            category      ENUM('bug','feature','billing','account','delivery','other') DEFAULT 'other',
            priority      ENUM('low','medium','high','critical') DEFAULT 'medium',
            status        ENUM('open','in_progress','resolved','closed') DEFAULT 'open',
            xp_reward     INT UNSIGNED  DEFAULT 25,
            speed_bonus_claimed TINYINT(1) DEFAULT 0,
            assigned_at   TIMESTAMP NULL,
            resolved_at   TIMESTAMP NULL,
            created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_status   (user_id, status),
            INDEX idx_user_priority (user_id, priority)
        ) ENGINE=InnoDB
    ");
    echo "<p style='color:lime'>✅ tickets table ready.</p>";

    // 2. Ticket achievements
    $pdo->exec("
        INSERT IGNORE INTO achievements (slug, name, description, tier, condition_type, condition_value, xp_reward) VALUES
        ('first_responder',  'First Responder',  'Resolve your first support ticket',   'bronze', 'tickets_resolved',  1,   75),
        ('queue_cleaner',    'Queue Cleaner',    'Resolve 10 tickets',                  'silver', 'tickets_resolved',  10,  200),
        ('speed_demon',      'Speed Demon',      'Earn 5 speed bonuses on tickets',     'gold',   'speed_bonuses',     5,   350),
        ('critical_handler', 'Critical Handler', 'Resolve 3 critical-priority tickets', 'gold',   'critical_resolved', 3,   300)
    ");
    echo "<p style='color:lime'>✅ Ticket achievements inserted.</p>";

    // 3. Seed sample tickets for the tryon user
    $u = $pdo->prepare('SELECT id FROM users WHERE username = "tryon"');
    $u->execute();
    $userId = $u->fetchColumn();

    if ($userId) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM tickets WHERE user_id = ?');
        $check->execute([$userId]);
        if ((int)$check->fetchColumn() === 0) {
            // [store_name, raised_by, title, description, category, priority]
            $samples = [
                ['Nisha Boutique',   'Alisha Kumar', 'Try-On mirror not loading product images',       'Product images fail to render after selecting a garment in the virtual try-on screen.',  'bug',      'critical'],
                ['Urban Threads',    'Rajan Mehta',  'Size recommendation shows wrong measurements',   'AI size guide is suggesting XL for M-frame customers on the kurta category.',            'bug',      'high'],
                ['Silk Route Store', 'Priya Iyer',   'Add dark mode to the try-on interface',          'Customers are requesting a dark mode toggle in the AR try-on screen for better UX.',    'feature',  'medium'],
                ['StyleHub',         'Kiran Das',    'Payment failed but amount was deducted',         'INR 1,299 was debited from customer account but order shows Payment Pending status.',   'billing',  'critical'],
                ['Trendy Wears',     'Ananya Singh', 'Cannot login after password reset',              'Customer attempted password reset and now receives invalid credentials error on login.','account',  'high'],
                ['Fashion Forward',  'Dev Pillai',   'Delivery tracking link returns 404',             'The tracking link sent via SMS returns a 404 error when clicked on mobile browsers.',   'delivery', 'medium'],
                ['The Wardrobe Co.', 'Meena Rao',    'Add more fabric texture options',                'Request to add linen, silk, and velvet texture previews in the fabric selector panel.', 'feature',  'low'],
                ['Nova Looks',       'Suresh Babu',  'Avatar rendering glitch on mobile devices',     '3D avatar body shape appears distorted on iPhone 14 and Pixel 7 devices.',              'bug',      'high'],
            ];
            $stmt  = $pdo->prepare('INSERT INTO tickets (user_id,store_name,raised_by,title,description,category,priority,status,xp_reward) VALUES (?,?,?,?,?,?,?,?,?)');
            $xpMap = ['low' => 10, 'medium' => 25, 'high' => 50, 'critical' => 100];
            foreach ($samples as $s) {
                $stmt->execute([$userId, $s[0], $s[1], $s[2], $s[3], $s[4], $s[5], 'open', $xpMap[$s[5]]]);
            }
            echo "<p style='color:lime'>✅ " . count($samples) . " sample tickets seeded.</p>";
        } else {
            echo "<p style='color:yellow'>⚠️ Tickets already exist — skipping seed.</p>";
        }
    } else {
        echo "<p style='color:orange'>⚠️ User 'tryon' not found. Run setup.php first.</p>";
    }

    echo "<hr><h3 style='color:#facc15'>Ticket Handler Ready!</h3>";
    echo "<a href='/tryon-dashboard/public/' style='color:#facc15;font-size:18px'>➜ Go to Dashboard → Tickets</a>";

} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
