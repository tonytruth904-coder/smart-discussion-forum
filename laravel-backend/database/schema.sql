-- ============================================================================
-- Smart_Discussion_Forum
-- A combined Student Management System + Intelligent Academic Discussion Forum
-- Target: MySQL 8.0+
-- Engine: InnoDB | Charset: utf8mb4 / utf8mb4_unicode_ci
-- ============================================================================

DROP DATABASE IF EXISTS Smart_Discussion_Forum;
CREATE DATABASE Smart_Discussion_Forum
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE Smart_Discussion_Forum;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================================
-- 1. USERS
-- ============================================================================
CREATE TABLE users (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name                 VARCHAR(100)    NOT NULL,
    username             VARCHAR(50)     NOT NULL,
    email                VARCHAR(150)    NOT NULL,
    password_hash        VARCHAR(255)    NOT NULL,
    role                 ENUM('student','lecturer','admin') NOT NULL DEFAULT 'student',
    account_status       ENUM('PENDING','ACTIVE','DECLINED','BLACKLISTED') NOT NULL DEFAULT 'PENDING',
    warnings_issued      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    participation_score  DECIMAL(6,2)    NOT NULL DEFAULT 0.00,
    last_active_at       DATETIME        NULL,
    last_synced_at       DATETIME        NULL,
    created_at           TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_users_username UNIQUE (username),
    CONSTRAINT uq_users_email UNIQUE (email),
    INDEX idx_users_role (role),
    INDEX idx_users_account_status (account_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. COURSES
-- ============================================================================
CREATE TABLE courses (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_code    VARCHAR(20)   NOT NULL,
    course_name    VARCHAR(150)  NOT NULL,
    description    TEXT          NULL,
    lecturer_id    INT UNSIGNED  NULL,
    credit_hours   TINYINT UNSIGNED NOT NULL DEFAULT 3,
    semester       VARCHAR(20)   NOT NULL,
    academic_year  VARCHAR(9)    NOT NULL,
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_courses_code UNIQUE (course_code),
    CONSTRAINT fk_courses_lecturer FOREIGN KEY (lecturer_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_courses_lecturer (lecturer_id),
    INDEX idx_courses_semester_year (semester, academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. ENROLLMENTS
-- ============================================================================
CREATE TABLE enrollments (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id       INT UNSIGNED NOT NULL,
    course_id        INT UNSIGNED NOT NULL,
    enrollment_date  DATE NOT NULL,
    status           ENUM('enrolled','dropped','completed') NOT NULL DEFAULT 'enrolled',
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_enrollment_student_course UNIQUE (student_id, course_id),
    CONSTRAINT fk_enrollments_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_enrollments_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_enrollments_course (course_id),
    INDEX idx_enrollments_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. ATTENDANCE
-- ============================================================================
CREATE TABLE attendance (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id    INT UNSIGNED NOT NULL,
    course_id     INT UNSIGNED NOT NULL,
    session_date  DATE NOT NULL,
    status        ENUM('present','absent','excused') NOT NULL DEFAULT 'present',
    recorded_by   INT UNSIGNED NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_attendance_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_attendance_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT fk_attendance_recorder FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_attendance_course (course_id),
    INDEX idx_attendance_recorder (recorded_by),
    INDEX idx_attendance_session_date (session_date),
    INDEX idx_attendance_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. GRADES
-- ============================================================================
CREATE TABLE grades (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id       INT UNSIGNED NOT NULL,
    course_id        INT UNSIGNED NOT NULL,
    assessment_type  ENUM('quiz','assignment','participation','exam') NOT NULL,
    score            DECIMAL(6,2) NOT NULL,
    max_score        DECIMAL(6,2) NOT NULL,
    recorded_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_grades_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_grades_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_grades_course (course_id),
    INDEX idx_grades_type (assessment_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. GROUPS
-- ============================================================================
CREATE TABLE `groups` (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    group_name  VARCHAR(150) NOT NULL,
    course_id   INT UNSIGNED NULL,
    creator_id  INT UNSIGNED NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_groups_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL,
    CONSTRAINT fk_groups_creator FOREIGN KEY (creator_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_groups_course (course_id),
    INDEX idx_groups_creator (creator_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. GROUP_MEMBERS
-- ============================================================================
CREATE TABLE group_members (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    group_id    INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    group_role  ENUM('admin','lecturer','member') NOT NULL DEFAULT 'member',
    join_date   DATE NOT NULL,
    CONSTRAINT uq_group_member UNIQUE (group_id, user_id),
    CONSTRAINT fk_group_members_group FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
    CONSTRAINT fk_group_members_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_group_members_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 8. TOPICS
-- ============================================================================
CREATE TABLE topics (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title            VARCHAR(200) NOT NULL,
    description      TEXT NULL,
    group_id         INT UNSIGNED NOT NULL,
    original_poster  INT UNSIGNED NOT NULL,
    category         VARCHAR(100) NULL,
    post_count       INT UNSIGNED NOT NULL DEFAULT 0,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_topics_group FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
    CONSTRAINT fk_topics_poster FOREIGN KEY (original_poster) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_topics_group (group_id),
    INDEX idx_topics_poster (original_poster),
    INDEX idx_topics_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 9. TOPIC_EXCLUSIONS
-- ============================================================================
CREATE TABLE topic_exclusions (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    topic_id  INT UNSIGNED NOT NULL,
    user_id   INT UNSIGNED NOT NULL,
    CONSTRAINT uq_topic_exclusion UNIQUE (topic_id, user_id),
    CONSTRAINT fk_exclusions_topic FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE CASCADE,
    CONSTRAINT fk_exclusions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_exclusions_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 10. POSTS
-- ============================================================================
CREATE TABLE posts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    topic_id     INT UNSIGNED NOT NULL,
    author_id    INT UNSIGNED NOT NULL,
    receiver_id  INT UNSIGNED NULL,
    group_id     INT UNSIGNED NOT NULL,
    content      TEXT NOT NULL,
    sync_status  ENUM('SYNCED','PENDING') NOT NULL DEFAULT 'SYNCED',
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_posts_topic FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE CASCADE,
    CONSTRAINT fk_posts_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_posts_receiver FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_posts_group FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
    INDEX idx_posts_topic (topic_id),
    INDEX idx_posts_author (author_id),
    INDEX idx_posts_receiver (receiver_id),
    INDEX idx_posts_group (group_id),
    INDEX idx_posts_sync_status (sync_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 11. QUIZZES
-- ============================================================================
CREATE TABLE quizzes (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title               VARCHAR(200) NOT NULL,
    description         TEXT NULL,
    creator_id          INT UNSIGNED NOT NULL,
    group_id            INT UNSIGNED NOT NULL,
    course_id           INT UNSIGNED NULL,
    time_limit_minutes  SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    total_marks         DECIMAL(6,2) NOT NULL DEFAULT 100.00,
    scheduled_start     DATETIME NOT NULL,
    status              ENUM('DRAFT','ANNOUNCED','ACTIVE','CLOSED') NOT NULL DEFAULT 'DRAFT',
    questions           JSON NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_quizzes_creator FOREIGN KEY (creator_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_quizzes_group FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
    CONSTRAINT fk_quizzes_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL,
    INDEX idx_quizzes_creator (creator_id),
    INDEX idx_quizzes_group (group_id),
    INDEX idx_quizzes_course (course_id),
    INDEX idx_quizzes_scheduled_start (scheduled_start),
    INDEX idx_quizzes_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 12. QUIZ_ATTEMPTS
-- ============================================================================
CREATE TABLE quiz_attempts (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    quiz_id          INT UNSIGNED NOT NULL,
    user_id          INT UNSIGNED NOT NULL,
    start_time       DATETIME NOT NULL,
    allowed_seconds  INT UNSIGNED NOT NULL,
    submitted_at     DATETIME NULL,
    answers          JSON NULL,
    auto_submitted   BOOLEAN NOT NULL DEFAULT FALSE,
    score            DECIMAL(6,2) NULL,
    CONSTRAINT uq_quiz_attempt UNIQUE (quiz_id, user_id),
    CONSTRAINT fk_attempts_quiz FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
    CONSTRAINT fk_attempts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_attempts_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 13. MARKS
-- ============================================================================
CREATE TABLE marks (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    quiz_id          INT UNSIGNED NOT NULL,
    score            DECIMAL(6,2) NOT NULL,
    completion_date  DATETIME NOT NULL,
    CONSTRAINT fk_marks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_marks_quiz FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
    INDEX idx_marks_quiz (quiz_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 14. BLACKLISTS
-- ============================================================================
CREATE TABLE blacklists (
    id                     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id                INT UNSIGNED NOT NULL,
    reason                 TEXT NOT NULL,
    banned_by              INT UNSIGNED NULL,
    warning_count          SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    blacklist_status       ENUM('Active','Expired','Suspended') NOT NULL DEFAULT 'Active',
    blacklist_timer_days   SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    expiry_date            DATE NULL,
    created_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_blacklists_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_blacklists_banner FOREIGN KEY (banned_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_blacklists_user (user_id),
    INDEX idx_blacklists_status (blacklist_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 15. NOTIFICATIONS
-- ============================================================================
CREATE TABLE notifications (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    message          VARCHAR(500) NOT NULL,
    is_read          BOOLEAN NOT NULL DEFAULT FALSE,
    delivery_status  ENUM('DELIVERED','PENDING') NOT NULL DEFAULT 'PENDING',
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_notifications_user (user_id),
    INDEX idx_notifications_read (is_read),
    INDEX idx_notifications_delivery (delivery_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- SAMPLE DATA
-- ============================================================================

-- ---------- USERS (1 admin, 2 lecturers, 7 students) ----------
INSERT INTO users (id, name, username, email, password_hash, role, account_status, warnings_issued, participation_score, last_active_at, last_synced_at) VALUES
(1, 'Olivia Grant',    'oadmin',   'olivia.grant@forum.edu',   '$2y$10$hashadmin0000000000000000000000000000000000000000',  'admin',    'ACTIVE', 0, 0.00,   '2026-07-12 09:15:00', '2026-07-12 09:15:00'),
(2, 'Dr. Sarah Chen',  'schen',    'sarah.chen@forum.edu',     '$2y$10$hashlect0000000000000000000000000000000000000000', 'lecturer', 'ACTIVE', 0, 0.00,   '2026-07-12 08:40:00', '2026-07-12 08:40:00'),
(3, 'Dr. Ahmed Khan',  'akhan',    'ahmed.khan@forum.edu',     '$2y$10$hashlect1111111111111111111111111111111111111111', 'lecturer', 'ACTIVE', 0, 0.00,   '2026-07-11 14:20:00', '2026-07-11 14:20:00'),
(4, 'Alice Wong',      'awong',    'alice.wong@student.edu',   '$2y$10$hashstu0000000000000000000000000000000000000000',  'student',  'ACTIVE', 0, 87.50,  '2026-07-12 21:05:00', '2026-07-12 21:05:00'),
(5, 'Bob Martinez',    'bmartinez','bob.martinez@student.edu', '$2y$10$hashstu1111111111111111111111111111111111111111', 'student',  'ACTIVE', 1, 62.00,  '2026-07-10 11:30:00', '2026-07-10 11:30:00'),
(6, 'Carol Idris',     'cidris',   'carol.idris@student.edu',  '$2y$10$hashstu2222222222222222222222222222222222222222', 'student',  'ACTIVE', 0, 91.25,  '2026-07-12 19:45:00', '2026-07-12 19:45:00'),
(7, 'David Okafor',    'dokafor',  'david.okafor@student.edu', '$2y$10$hashstu3333333333333333333333333333333333333333', 'student',  'ACTIVE', 0, 74.00,  '2026-07-09 16:10:00', '2026-07-09 16:10:00'),
(8, 'Emma Dubois',     'edubois',  'emma.dubois@student.edu',  '$2y$10$hashstu4444444444444444444444444444444444444444', 'student',  'PENDING',0, 0.00,   NULL,                  NULL),
(9, 'Frank Osei',      'fosei',    'frank.osei@student.edu',   '$2y$10$hashstu5555555555555555555555555555555555555555', 'student',  'BLACKLISTED', 3, 12.00, '2026-06-20 10:00:00', '2026-06-20 10:00:00'),
(10,'Grace Lindqvist', 'glindqvist','grace.lindqvist@student.edu','$2y$10$hashstu6666666666666666666666666666666666666666','student','ACTIVE', 0, 55.75,  '2026-07-08 13:25:00', '2026-07-08 13:25:00');

-- ---------- COURSES ----------
INSERT INTO courses (id, course_code, course_name, description, lecturer_id, credit_hours, semester, academic_year) VALUES
(1, 'CS101',   'Introduction to Programming', 'Foundations of programming using Python.',         2, 3, 'Spring', '2025/2026'),
(2, 'CS202',   'Data Structures & Algorithms', 'Core data structures, complexity analysis.',       2, 4, 'Spring', '2025/2026'),
(3, 'CS301',   'Database Systems',             'Relational modelling, SQL, transactions.',         2, 3, 'Spring', '2025/2026'),
(4, 'MATH101', 'Calculus I',                   'Limits, derivatives, integrals.',                  3, 3, 'Spring', '2025/2026'),
(5, 'MATH210', 'Linear Algebra',               'Vector spaces, matrices, eigenvalues.',            3, 3, 'Spring', '2025/2026');

-- ---------- ENROLLMENTS ----------
INSERT INTO enrollments (id, student_id, course_id, enrollment_date, status) VALUES
(1, 4, 1, '2026-01-12', 'enrolled'),
(2, 4, 2, '2026-01-12', 'enrolled'),
(3, 5, 1, '2026-01-13', 'enrolled'),
(4, 6, 3, '2026-01-13', 'enrolled'),
(5, 6, 4, '2026-01-14', 'enrolled'),
(6, 7, 2, '2026-01-14', 'dropped'),
(7, 7, 4, '2026-01-15', 'enrolled'),
(8, 9, 1, '2026-01-15', 'completed'),
(9, 10, 5, '2026-01-16', 'enrolled'),
(10, 10, 4, '2026-01-16', 'enrolled');

-- ---------- ATTENDANCE ----------
INSERT INTO attendance (id, student_id, course_id, session_date, status, recorded_by) VALUES
(1, 4, 1, '2026-06-01', 'present', 2),
(2, 4, 2, '2026-06-01', 'present', 2),
(3, 5, 1, '2026-06-01', 'absent',  2),
(4, 6, 3, '2026-06-02', 'present', 2),
(5, 6, 4, '2026-06-02', 'excused', 3),
(6, 7, 4, '2026-06-02', 'present', 3),
(7, 9, 1, '2026-06-03', 'absent',  2),
(8, 10,5, '2026-06-03', 'present', 3),
(9, 10,4, '2026-06-04', 'present', 3),
(10,5, 1, '2026-06-04', 'present', 2);

-- ---------- GRADES ----------
INSERT INTO grades (id, student_id, course_id, assessment_type, score, max_score, recorded_at) VALUES
(1, 4, 1, 'quiz',          18.00, 20.00, '2026-06-05 10:00:00'),
(2, 4, 2, 'assignment',    45.00, 50.00, '2026-06-06 10:00:00'),
(3, 5, 1, 'exam',          62.00, 100.00,'2026-06-07 10:00:00'),
(4, 6, 3, 'participation', 9.50,  10.00, '2026-06-08 10:00:00'),
(5, 6, 4, 'quiz',          16.00, 20.00, '2026-06-08 11:00:00'),
(6, 7, 4, 'assignment',    38.00, 50.00, '2026-06-09 10:00:00'),
(7, 9, 1, 'exam',          20.00, 100.00,'2026-06-10 10:00:00'),
(8, 10,5, 'quiz',          14.00, 20.00, '2026-06-10 11:00:00'),
(9, 10,4, 'participation', 8.00,  10.00, '2026-06-11 10:00:00'),
(10,5, 1, 'assignment',    30.00, 50.00, '2026-06-11 12:00:00');

-- ---------- GROUPS ----------
INSERT INTO `groups` (id, group_name, course_id, creator_id) VALUES
(1, 'CS101 Study Circle',        1, 2),
(2, 'Data Structures Squad',     2, 4),
(3, 'Database Systems Cohort',   3, 2),
(4, 'Calculus Crunchers',        4, 3),
(5, 'General Campus Chat',       NULL, 1);

-- ---------- GROUP_MEMBERS ----------
INSERT INTO group_members (id, group_id, user_id, group_role, join_date) VALUES
(1, 1, 2, 'lecturer', '2026-01-15'),
(2, 1, 4, 'admin',    '2026-01-15'),
(3, 1, 5, 'member',   '2026-01-16'),
(4, 2, 4, 'admin',    '2026-01-17'),
(5, 2, 7, 'member',   '2026-01-17'),
(6, 3, 2, 'lecturer', '2026-01-18'),
(7, 3, 6, 'member',   '2026-01-18'),
(8, 4, 3, 'lecturer', '2026-01-19'),
(9, 4, 6, 'admin',    '2026-01-19'),
(10,5, 10,'member',   '2026-01-20');

-- ---------- TOPICS ----------
INSERT INTO topics (id, title, description, group_id, original_poster, category, post_count) VALUES
(1, 'Help with recursion',           'Struggling with base cases in recursive functions.', 1, 4, 'Programming Concepts', 3),
(2, 'Best practices for Big-O',      'How do we compare algorithm efficiency?',            2, 7, 'Algorithms', 2),
(3, 'Normalization vs denormalization', 'When should we denormalize a schema?',            3, 6, 'Database Design', 2),
(4, 'Integration by parts examples', 'Looking for worked examples.',                       4, 6, 'Calculus', 2),
(5, 'Welcome thread',                'Introduce yourself to the community.',               5, 1, NULL, 1),
(6, 'Quiz 1 feedback',               'General thoughts on the first CS101 quiz.',          1, 5, 'Course Feedback', 1),
(7, 'Group project pairing',         'Looking for a partner for the DB project.',          3, 2, 'Logistics', 1);

-- ---------- TOPIC_EXCLUSIONS ----------
INSERT INTO topic_exclusions (id, topic_id, user_id) VALUES
(1, 6, 9),
(2, 1, 9),
(3, 4, 7),
(4, 3, 5),
(5, 7, 9);

-- ---------- POSTS ----------
INSERT INTO posts (id, topic_id, author_id, receiver_id, group_id, content, sync_status) VALUES
(1, 1, 4, NULL, 1, 'Can someone explain how the call stack unwinds for factorial(5)?', 'SYNCED'),
(2, 1, 2, NULL, 1, 'Think of each call as pausing until the next one returns a value.', 'SYNCED'),
(3, 1, 5, NULL, 1, 'That analogy helped, thanks!', 'SYNCED'),
(4, 2, 7, NULL, 2, 'Is O(n log n) always better than O(n^2) in practice?', 'SYNCED'),
(5, 2, 4, NULL, 2, 'Not always - constant factors matter for small n.', 'PENDING'),
(6, 3, 6, NULL, 3, 'Our ERD has a lot of repeated data across tables, is that bad?', 'SYNCED'),
(7, 3, 2, NULL, 3, 'Depends on your read/write ratio - some denormalization is fine.', 'SYNCED'),
(8, 4, 6, NULL, 4, 'Does anyone have the worked solution for x*e^x integration?', 'SYNCED'),
(9, 5, 10, NULL, 5, 'Hi everyone, excited to be part of this forum!', 'SYNCED'),
(10, 7, 2, 6, 3, 'Carol, would you like to pair up for the DB project?', 'SYNCED');

-- ---------- QUIZZES ----------
INSERT INTO quizzes (id, title, description, creator_id, group_id, course_id, time_limit_minutes, total_marks, scheduled_start, status, questions) VALUES
(1, 'CS101 Quiz 1 - Variables & Loops', 'Covers chapters 1-3.', 2, 1, 1, 20, 20.00, '2026-06-05 09:00:00', 'CLOSED',
   JSON_ARRAY(JSON_OBJECT('q','What keyword defines a function in Python?','options',JSON_ARRAY('def','func','lambda','method'),'answer','def'))),
(2, 'CS202 Quiz 1 - Big-O Basics', 'Complexity analysis fundamentals.', 2, 2, 2, 25, 25.00, '2026-06-12 09:00:00', 'CLOSED',
   JSON_ARRAY(JSON_OBJECT('q','What is the time complexity of binary search?','options',JSON_ARRAY('O(n)','O(log n)','O(n^2)','O(1)'),'answer','O(log n)'))),
(3, 'CS301 Quiz 1 - Normalization', 'Normal forms up to BCNF.', 2, 3, 3, 30, 30.00, '2026-06-15 09:00:00', 'CLOSED',
   JSON_ARRAY(JSON_OBJECT('q','Which normal form removes transitive dependencies?','options',JSON_ARRAY('1NF','2NF','3NF','BCNF'),'answer','3NF'))),
(4, 'MATH101 Quiz 1 - Derivatives', 'Basic differentiation rules.', 3, 4, 4, 20, 20.00, '2026-06-08 09:00:00', 'CLOSED',
   JSON_ARRAY(JSON_OBJECT('q','Derivative of x^2 is?','options',JSON_ARRAY('x','2x','x^2','2'),'answer','2x'))),
(5, 'CS101 Quiz 2 - Functions', 'Covers chapters 4-6.', 2, 1, 1, 20, 20.00, '2026-07-20 09:00:00', 'ANNOUNCED', NULL),
(6, 'MATH210 Quiz 1 - Matrices', 'Matrix operations and determinants.', 3, 4, 5, 25, 25.00, '2026-07-18 09:00:00', 'DRAFT', NULL);

-- ---------- QUIZ_ATTEMPTS ----------
INSERT INTO quiz_attempts (id, quiz_id, user_id, start_time, allowed_seconds, submitted_at, answers, auto_submitted, score) VALUES
(1, 1, 4, '2026-06-05 09:02:00', 1200, '2026-06-05 09:15:00', JSON_OBJECT('q1','def'), FALSE, 18.00),
(2, 1, 5, '2026-06-05 09:05:00', 1200, '2026-06-05 09:25:00', JSON_OBJECT('q1','func'), TRUE, 10.00),
(3, 1, 9, '2026-06-05 09:10:00', 1200, '2026-06-05 09:30:00', JSON_OBJECT('q1','def'), FALSE, 20.00),
(4, 2, 4, '2026-06-12 09:01:00', 1500, '2026-06-12 09:20:00', JSON_OBJECT('q1','O(log n)'), FALSE, 25.00),
(5, 2, 7, '2026-06-12 09:03:00', 1500, '2026-06-12 09:28:00', JSON_OBJECT('q1','O(n)'), FALSE, 15.00),
(6, 3, 6, '2026-06-15 09:00:00', 1800, '2026-06-15 09:26:00', JSON_OBJECT('q1','3NF'), FALSE, 30.00),
(7, 4, 6, '2026-06-08 09:04:00', 1200, '2026-06-08 09:19:00', JSON_OBJECT('q1','2x'), FALSE, 20.00),
(8, 4, 7, '2026-06-08 09:06:00', 1200, NULL, JSON_OBJECT('q1','x'), TRUE, 5.00);

-- ---------- MARKS ----------
INSERT INTO marks (id, user_id, quiz_id, score, completion_date) VALUES
(1, 4, 1, 18.00, '2026-06-05 09:15:00'),
(2, 5, 1, 10.00, '2026-06-05 09:25:00'),
(3, 9, 1, 20.00, '2026-06-05 09:30:00'),
(4, 4, 2, 25.00, '2026-06-12 09:20:00'),
(5, 7, 2, 15.00, '2026-06-12 09:28:00'),
(6, 6, 3, 30.00, '2026-06-15 09:26:00'),
(7, 6, 4, 20.00, '2026-06-08 09:19:00'),
(8, 7, 4, 5.00,  '2026-06-08 09:24:00');

-- ---------- BLACKLISTS ----------
INSERT INTO blacklists (id, user_id, reason, banned_by, warning_count, blacklist_status, blacklist_timer_days, expiry_date) VALUES
(1, 9, 'Repeated inactivity beyond 90 days and 3 unresolved warnings.', 1, 3, 'Active',   90, '2026-09-18'),
(2, 5, 'Late submission and one prior warning for spam posting.',       1, 1, 'Expired',  14, '2026-05-01'),
(3, 7, 'Suspicious quiz auto-submission pattern flagged by system.',    1, 1, 'Suspended',30, '2026-08-01'),
(4, 9, 'Initial warning for missed attendance threshold.',              2, 1, 'Expired',  7,  '2026-05-15'),
(5, 10,'Minor warning for late group project submission.',             2, 1, 'Expired',  7,  '2026-06-01');

-- ---------- NOTIFICATIONS ----------
INSERT INTO notifications (id, user_id, message, is_read, delivery_status) VALUES
(1, 4, 'Your CS101 Quiz 1 has been graded: 18/20.',            TRUE,  'DELIVERED'),
(2, 5, 'Warning: your account has 1 warning for late submission.', TRUE, 'DELIVERED'),
(3, 6, 'New reply posted in "Normalization vs denormalization".',  FALSE, 'DELIVERED'),
(4, 7, 'Your MATH101 quiz was auto-submitted due to timeout.',  FALSE, 'DELIVERED'),
(5, 9, 'Your account has been blacklisted due to inactivity.',  TRUE,  'DELIVERED'),
(6, 10,'You have been added to group "General Campus Chat".',   FALSE, 'PENDING'),
(7, 8, 'Your registration is pending administrator approval.',  FALSE, 'PENDING'),
(8, 6, 'Reminder: MATH210 Quiz 1 is scheduled for 2026-07-18.', FALSE, 'DELIVERED');

-- ============================================================================
-- VIEWS
-- ============================================================================

-- Per-student engagement: post count, average quiz score, attendance percentage
CREATE OR REPLACE VIEW v_student_engagement AS
SELECT
    u.id                                                    AS student_id,
    u.name                                                  AS student_name,
    COALESCE(post_stats.post_count, 0)                      AS post_count,
    COALESCE(quiz_stats.avg_quiz_score, 0.00)                AS quiz_average,
    COALESCE(att_stats.attendance_pct, 0.00)                 AS attendance_percentage
FROM users u
LEFT JOIN (
    SELECT author_id, COUNT(*) AS post_count
    FROM posts
    GROUP BY author_id
) AS post_stats ON post_stats.author_id = u.id
LEFT JOIN (
    SELECT user_id, AVG(score) AS avg_quiz_score
    FROM quiz_attempts
    WHERE score IS NOT NULL
    GROUP BY user_id
) AS quiz_stats ON quiz_stats.user_id = u.id
LEFT JOIN (
    SELECT
        student_id,
        ROUND(100 * SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) / COUNT(*), 2) AS attendance_pct
    FROM attendance
    GROUP BY student_id
) AS att_stats ON att_stats.student_id = u.id
WHERE u.role = 'student';

-- Per-group statistics: post count, member count, quiz count
CREATE OR REPLACE VIEW v_group_statistics AS
SELECT
    g.id                                     AS group_id,
    g.group_name                             AS group_name,
    COALESCE(member_stats.member_count, 0)   AS member_count,
    COALESCE(post_stats.post_count, 0)       AS post_count,
    COALESCE(quiz_stats.quiz_count, 0)       AS quiz_count
FROM `groups` g
LEFT JOIN (
    SELECT group_id, COUNT(*) AS member_count
    FROM group_members
    GROUP BY group_id
) AS member_stats ON member_stats.group_id = g.id
LEFT JOIN (
    SELECT group_id, COUNT(*) AS post_count
    FROM posts
    GROUP BY group_id
) AS post_stats ON post_stats.group_id = g.id
LEFT JOIN (
    SELECT group_id, COUNT(*) AS quiz_count
    FROM quizzes
    GROUP BY group_id
) AS quiz_stats ON quiz_stats.group_id = g.id;

-- ============================================================================
-- END OF SCRIPT
-- ============================================================================
