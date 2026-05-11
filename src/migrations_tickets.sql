USE gamified_dashboard;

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
) ENGINE=InnoDB;

INSERT IGNORE INTO achievements (slug, name, description, tier, condition_type, condition_value, xp_reward) VALUES
('first_responder',  'First Responder',  'Resolve your first support ticket',    'bronze', 'tickets_resolved', 1,   75),
('queue_cleaner',    'Queue Cleaner',    'Resolve 10 tickets',                   'silver', 'tickets_resolved', 10,  200),
('speed_demon',      'Speed Demon',      'Earn 5 speed bonuses on tickets',      'gold',   'speed_bonuses',    5,   350),
('critical_handler', 'Critical Handler', 'Resolve 3 critical-priority tickets',  'gold',   'critical_resolved',3,   300);
