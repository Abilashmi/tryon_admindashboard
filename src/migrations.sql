CREATE DATABASE IF NOT EXISTS gamified_dashboard CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gamified_dashboard;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_stats (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    level INT UNSIGNED DEFAULT 1,
    total_xp INT UNSIGNED DEFAULT 0,
    current_xp INT UNSIGNED DEFAULT 0,
    tasks_completed INT UNSIGNED DEFAULT 0,
    focus_sessions INT UNSIGNED DEFAULT 0,
    focus_hours DECIMAL(6,2) DEFAULT 0.00,
    challenges_completed INT UNSIGNED DEFAULT 0,
    achievements_unlocked INT UNSIGNED DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tasks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    difficulty ENUM('easy','medium','hard','epic') DEFAULT 'easy',
    xp_reward INT UNSIGNED DEFAULT 10,
    completed TINYINT(1) DEFAULT 0,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_completed (user_id, completed)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS challenges (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    type ENUM('daily','weekly') DEFAULT 'daily',
    goal INT UNSIGNED DEFAULT 1,
    progress INT UNSIGNED DEFAULT 0,
    xp_reward INT UNSIGNED DEFAULT 50,
    claimed TINYINT(1) DEFAULT 0,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_expires (user_id, expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS achievements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    tier ENUM('bronze','silver','gold') DEFAULT 'bronze',
    condition_type VARCHAR(50) NOT NULL,
    condition_value INT UNSIGNED DEFAULT 1,
    xp_reward INT UNSIGNED DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_achievements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    achievement_id INT UNSIGNED NOT NULL,
    unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_achievement (user_id, achievement_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (achievement_id) REFERENCES achievements(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS streaks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    current_streak INT UNSIGNED DEFAULT 0,
    best_streak INT UNSIGNED DEFAULT 0,
    last_activity_date DATE NULL,
    week_days JSON,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    type ENUM('achievement','level_up','challenge','task') DEFAULT 'task',
    message VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_created (user_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS focus_sessions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    duration_minutes INT UNSIGNED NOT NULL,
    completed TINYINT(1) DEFAULT 0,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO achievements (slug, name, description, tier, condition_type, condition_value, xp_reward) VALUES
('first_steps',         'First Steps',          'Complete your first task',          'bronze', 'tasks_completed',      1,  50),
('task_master',         'Task Master',           'Complete 10 tasks',                 'silver', 'tasks_completed',      10, 150),
('streak_legend',       'Streak Legend',         'Maintain a 7-day streak',           'gold',   'current_streak',       7,  300),
('xp_collector',        'XP Collector',          'Earn 1000 total XP',                'silver', 'total_xp',             1000,200),
('rising_star',         'Rising Star',           'Reach Level 5',                     'silver', 'level',                5,  200),
('focus_master',        'Focus Master',          'Complete 10 focus sessions',        'silver', 'focus_sessions',       10, 200),
('challenge_conqueror', 'Challenge Conqueror',   'Complete 5 challenges',             'gold',   'challenges_completed', 5,  400),
('legend',              'Legend',                'Reach Level 20',                    'gold',   'level',                20, 1000);
