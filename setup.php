<?php
/**
 * One-time setup script:
 *   1. Creates the gamified_dashboard database & tables
 *   2. Inserts a default user  (username: tryon / password: tryon2026)
 *
 * Run this once via: http://localhost/tryon-dashboard/setup.php
 * Delete this file afterwards for security.
 */

$host     = 'localhost';
$port     = 3306;
$dbName   = 'gamified_dashboard';
$dbUser   = 'root';
$dbPass   = '';
$charset  = 'utf8mb4';

// ---------- credentials to create ----------
$username = 'tryon';
$email    = 'tryon@tryon.com';
$password = 'tryon2026';

try {
    // Connect WITHOUT selecting a database first (the DB may not exist yet)
    $pdo = new PDO(
        "mysql:host=$host;port=$port;charset=$charset",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // 1. Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbName`");
    echo "<p style='color:lime'>✅ Database <b>$dbName</b> ready.</p>";

    // 2. Run migrations (table creation)
    $sql = file_get_contents(__DIR__ . '/src/migrations.sql');
    // Split by semicolons but keep INSERT ... VALUES (...); intact
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    foreach ($statements as $stmt) {
        if ($stmt !== '') {
            $pdo->exec($stmt);
        }
    }
    echo "<p style='color:lime'>✅ All tables created successfully.</p>";

    // 3. Check if user already exists
    $check = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
    $check->execute([$username, $email]);

    if ($check->fetch()) {
        // Update existing user's password
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $pdo->prepare('UPDATE users SET password = ? WHERE username = ? OR email = ?')
            ->execute([$hash, $username, $email]);
        echo "<p style='color:yellow'>⚠️ User <b>$username</b> already existed — password has been reset to <b>$password</b>.</p>";
    } else {
        // Insert new user
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $pdo->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)')
            ->execute([$username, $email, $hash]);
        $userId = (int) $pdo->lastInsertId();

        // Create related rows
        $pdo->prepare('INSERT INTO user_stats (user_id) VALUES (?)')->execute([$userId]);
        $pdo->prepare('INSERT INTO streaks (user_id, week_days) VALUES (?, ?)')->execute([$userId, json_encode([])]);

        // Default challenges
        $now          = new DateTime();
        $dailyExpiry  = (clone $now)->modify('+1 day')->format('Y-m-d H:i:s');
        $weeklyExpiry = (clone $now)->modify('+7 days')->format('Y-m-d H:i:s');
        $challenges   = [
            ['Complete 3 tasks today',  'Finish any 3 tasks',                'daily',  3, 75,  $dailyExpiry],
            ['2-Hour Focus Sprint',     'Complete 2 hours of focused work',  'daily',  2, 100, $dailyExpiry],
            ['Weekly Warrior',          'Complete 10 tasks this week',       'weekly', 10, 200, $weeklyExpiry],
            ['Focus Champion',          'Complete 5 focus sessions this week','weekly', 5, 150, $weeklyExpiry],
        ];
        $stmt = $pdo->prepare('INSERT INTO challenges (user_id, title, description, type, goal, xp_reward, expires_at) VALUES (?,?,?,?,?,?,?)');
        foreach ($challenges as $c) {
            $stmt->execute(array_merge([$userId], $c));
        }

        echo "<p style='color:lime'>✅ User <b>$username</b> created successfully.</p>";
    }

    echo "<hr>";
    echo "<h3 style='color:white'>Login Credentials</h3>";
    echo "<table border='1' cellpadding='8' style='color:white; border-color:#555'>";
    echo "<tr><td><b>Email</b></td><td>$email</td></tr>";
    echo "<tr><td><b>Password</b></td><td>$password</td></tr>";
    echo "</table>";
    echo "<br><a href='/tryon-dashboard/public/index.php' style='color:#a78bfa; font-size:18px'>➜ Go to Login Page</a>";

} catch (PDOException $e) {
    echo "<p style='color:red'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
