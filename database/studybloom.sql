-- StudyBloom database structure
-- Import this file in phpMyAdmin to create the database and its tables.
-- It is safe to import twice: IF NOT EXISTS skips anything already there.

CREATE DATABASE IF NOT EXISTS studybloom_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE studybloom_db;

-- ---------------------------------------------------------------
-- users: one row per account.
-- Created first, because the other tables point to it.
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    user_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username   VARCHAR(50)  NOT NULL,
    email      VARCHAR(255) NOT NULL,
    password   VARCHAR(255) NOT NULL COMMENT 'A hash, never the real password',
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------
-- study_sessions: one row per study session.
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS study_sessions (
    session_id       INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    user_id          INT UNSIGNED      NOT NULL,
    session_type     ENUM('pomodoro', 'long_study', 'deep_work', 'custom') NOT NULL,
    subject          VARCHAR(100)      NULL,
    start_time       DATETIME          NOT NULL,
    end_time         DATETIME          NOT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL COMMENT 'Study time only, without pauses or breaks',
    session_status   ENUM('completed', 'cancelled') NOT NULL DEFAULT 'completed',
    client_token     CHAR(36)          NOT NULL COMMENT 'Random ID from the browser, blocks duplicates',
    created_at       TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (session_id),
    UNIQUE KEY uq_sessions_user_token (user_id, client_token),
    KEY idx_sessions_user_start (user_id, start_time),

    CONSTRAINT fk_sessions_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE CASCADE,
    CONSTRAINT chk_sessions_times CHECK (end_time >= start_time)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------
-- daily_goals: one row each time a user changes their goal.
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS daily_goals (
    goal_id    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED  NOT NULL,
    goal_hours DECIMAL(4, 2) NOT NULL,
    goal_date  DATE          NOT NULL COMMENT 'The day this goal starts to apply',
    created_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (goal_id),
    UNIQUE KEY uq_goals_user_date (user_id, goal_date),

    CONSTRAINT fk_goals_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE CASCADE,
    CONSTRAINT chk_goals_hours CHECK (goal_hours > 0 AND goal_hours <= 24)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------
-- login_attempts: one row per wrong login, used to slow down password guessing.
-- It has no foreign key, because people also try emails that have no account.
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_attempts (
    attempt_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email        VARCHAR(255) NOT NULL,
    ip_address   VARCHAR(45)  NOT NULL COMMENT 'Long enough for IPv6',
    attempted_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (attempt_id),
    KEY idx_attempts_address_time (ip_address, attempted_at)
) ENGINE = InnoDB;
