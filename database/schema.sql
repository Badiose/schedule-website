
CREATE DATABASE IF NOT EXISTS college_schedule
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE college_schedule;

CREATE TABLE IF NOT EXISTS groups_tbl (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(30) NOT NULL UNIQUE,
  course TINYINT NULL,
  building VARCHAR(30) DEFAULT 'МТО'
);

CREATE TABLE IF NOT EXISTS teachers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  short_name VARCHAR(20) NOT NULL
);

CREATE TABLE IF NOT EXISTS subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(20) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  login VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','dispatcher') NOT NULL DEFAULT 'dispatcher'
);

-- Звонки ЕЭТК МТО  
CREATE TABLE IF NOT EXISTS bells (
  lesson_num TINYINT PRIMARY KEY,
  time_start TIME NOT NULL,
  time_end TIME NOT NULL
);

-- Ссылки на PDF-оригиналы
CREATE TABLE IF NOT EXISTS schedule_files (
  id INT AUTO_INCREMENT PRIMARY KEY,
  week_start DATE NOT NULL,
  week_end DATE NOT NULL,
  course TINYINT NOT NULL,
  url VARCHAR(255) NOT NULL,
  UNIQUE KEY uq_week_course (week_start, course)
);

CREATE TABLE IF NOT EXISTS lessons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  group_id INT NOT NULL,
  weekday TINYINT NOT NULL CHECK (weekday BETWEEN 1 AND 6),
  lesson_num TINYINT NOT NULL CHECK (lesson_num BETWEEN 1 AND 7),
  subject_id INT NOT NULL,
  teacher_id INT NOT NULL,
  room_id INT NOT NULL,
  FOREIGN KEY (group_id) REFERENCES groups_tbl(id) ON DELETE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects(id),
  FOREIGN KEY (teacher_id) REFERENCES teachers(id),
  FOREIGN KEY (room_id) REFERENCES rooms(id),
  UNIQUE KEY uq_lesson (group_id, weekday, lesson_num),
  INDEX idx_lessons_weekday_group (weekday, group_id)
);

-- Замены на конкретную дату (перекрывают lessons)
CREATE TABLE IF NOT EXISTS replacements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  date DATE NOT NULL,
  group_id INT NOT NULL,
  lesson_num TINYINT NOT NULL CHECK (lesson_num BETWEEN 1 AND 7),
  subject_id INT NOT NULL,
  teacher_id INT NOT NULL,
  room_id INT NOT NULL,
  comment VARCHAR(500) DEFAULT '',
  FOREIGN KEY (group_id) REFERENCES groups_tbl(id) ON DELETE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects(id),
  FOREIGN KEY (teacher_id) REFERENCES teachers(id),
  FOREIGN KEY (room_id) REFERENCES rooms(id),
  UNIQUE KEY uq_repl (date, group_id, lesson_num),
  INDEX idx_replacements_date_group (date, group_id)
);
