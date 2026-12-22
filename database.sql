-- ============================================================
-- Online Examination System - database script
-- Import this file in phpMyAdmin (Import tab).
-- WARNING: importing it again deletes the old tables and data.
-- ============================================================

CREATE DATABASE IF NOT EXISTS online_exam_system
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE online_exam_system;

-- Remove old tables (children first, because of the foreign keys)
DROP TABLE IF EXISTS attempt_answers;
DROP TABLE IF EXISTS attempts;
DROP TABLE IF EXISTS questions;
DROP TABLE IF EXISTS exams;
DROP TABLE IF EXISTS users;

-- 1) Users: admins and students
CREATE TABLE users (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL,
    password   VARCHAR(255) NOT NULL,                 -- hash created by password_hash()
    role       ENUM('admin', 'student') NOT NULL DEFAULT 'student',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY unique_email (email)
) ENGINE=InnoDB;

-- 2) Exams
CREATE TABLE exams (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title            VARCHAR(150) NOT NULL,
    description      TEXT NULL,
    duration_minutes INT UNSIGNED NOT NULL,
    is_published     TINYINT(1) NOT NULL DEFAULT 0,   -- 0 = draft, 1 = published
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

-- 3) Questions: each question belongs to one exam
CREATE TABLE questions (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    exam_id        INT UNSIGNED NOT NULL,
    question_text  TEXT NOT NULL,
    option_a       VARCHAR(255) NOT NULL,
    option_b       VARCHAR(255) NOT NULL,
    option_c       VARCHAR(255) NOT NULL,
    option_d       VARCHAR(255) NOT NULL,
    correct_option ENUM('A', 'B', 'C', 'D') NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_questions_exam FOREIGN KEY (exam_id)
        REFERENCES exams (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4) Attempts: one row each time a student takes an exam.
--    The UNIQUE key allows only ONE attempt per student per exam.
CREATE TABLE attempts (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id      INT UNSIGNED NOT NULL,
    exam_id         INT UNSIGNED NOT NULL,
    score           INT UNSIGNED NOT NULL DEFAULT 0,
    total_questions INT UNSIGNED NOT NULL DEFAULT 0,
    started_at      DATETIME NOT NULL,
    submitted_at    DATETIME NULL,
    status          ENUM('in_progress', 'submitted', 'auto_submitted') NOT NULL DEFAULT 'in_progress',
    PRIMARY KEY (id),
    UNIQUE KEY one_attempt_per_exam (student_id, exam_id),
    CONSTRAINT fk_attempts_student FOREIGN KEY (student_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_attempts_exam FOREIGN KEY (exam_id)
        REFERENCES exams (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5) Attempt answers: the option a student selected for each question
CREATE TABLE attempt_answers (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    attempt_id      INT UNSIGNED NOT NULL,
    question_id     INT UNSIGNED NOT NULL,
    selected_option ENUM('A', 'B', 'C', 'D') NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY one_answer_per_question (attempt_id, question_id),
    CONSTRAINT fk_answers_attempt FOREIGN KEY (attempt_id)
        REFERENCES attempts (id) ON DELETE CASCADE,
    CONSTRAINT fk_answers_question FOREIGN KEY (question_id)
        REFERENCES questions (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- Sample data (no users are created here: students register
-- on the website and the admin is created with create_admin.php)
-- ============================================================

INSERT INTO exams (id, title, description, duration_minutes, is_published) VALUES
(1, 'Web Development Basics',      'HTML, CSS, JavaScript and Bootstrap fundamentals.', 10, 1),
(2, 'PHP and MySQL Fundamentals',  'Sessions, forms, security and basic SQL.',          15, 1),
(3, 'Timer Test (1 minute)',       'A very short exam for testing the countdown timer and automatic submission.', 1, 1);

INSERT INTO questions (exam_id, question_text, option_a, option_b, option_c, option_d, correct_option) VALUES
(1, 'Which HTML tag is used to create a hyperlink?', '<link>', '<a>', '<href>', '<url>', 'B'),
(1, 'Which CSS property changes the text color of an element?', 'font-color', 'text-style', 'color', 'background', 'C'),
(1, 'Which keyword declares a variable that can be reassigned in modern JavaScript?', 'let', 'const', 'static', 'final', 'A'),
(1, 'Which method attaches an event handler to an element in JavaScript?', 'onClickAdd()', 'listen()', 'addEventListener()', 'bindEvent()', 'C'),
(1, 'Which Bootstrap class creates a responsive fixed-width layout container?', '.wrapper', '.box', '.frame', '.container', 'D'),
(1, 'What does HTML stand for?', 'HyperText Markup Language', 'High Text Machine Language', 'HyperTool Multi Language', 'Home Text Markup Language', 'A'),

(2, 'Which PHP function creates a secure password hash?', 'md5()', 'password_hash()', 'base64_encode()', 'crypt_plain()', 'B'),
(2, 'Which superglobal contains data sent by a form that uses the POST method?', '$_GET', '$_SESSION', '$_POST', '$_COOKIE', 'C'),
(2, 'Which function must be called to start using sessions in PHP?', 'session_open()', 'start_session()', 'session_begin()', 'session_start()', 'D'),
(2, 'Which SQL statement reads data from a table?', 'GET', 'SELECT', 'FETCH', 'OPEN', 'B'),
(2, 'Why do we use prepared statements?', 'To make pages look better', 'To compress the database', 'To protect queries from SQL injection', 'To create backups', 'C'),

(3, 'What is 2 + 2?', '3', '4', '5', '22', 'B'),
(3, 'Which of these is a web browser?', 'Apache', 'MySQL', 'Firefox', 'phpMyAdmin', 'C'),
(3, 'Which port does Apache use for HTTP by default?', '80', '3306', '21', '25', 'A');
