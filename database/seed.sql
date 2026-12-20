USE college_schedule;
SET NAMES utf8mb4;

-- Источник: https://eetk.ru/78-2/82-2/88-2/ (МТО, дневное отделение)


INSERT INTO bells (lesson_num, time_start, time_end) VALUES
  (1,'08:30:00','10:05:00'),(2,'10:15:00','11:50:00'),(3,'12:50:00','14:25:00'),
  (4,'14:35:00','16:10:00'),(5,'16:15:00','17:40:00'),
  (6,'17:45:00','19:10:00'),(7,'19:20:00','20:45:00')
ON DUPLICATE KEY UPDATE time_start=VALUES(time_start), time_end=VALUES(time_end);

INSERT INTO groups_tbl (name, course, building) VALUES
  ('190-ПОД(к)',1,'МТО'),('191-РПО РИС',1,'МТО'),('192-ПСО',1,'МТО'),
  ('193-РПО РБП',1,'МТО'),('194-РПО РБП',1,'МТО'),('195-ТВ',1,'МТО'),
  ('196-Б',1,'МТО'),('197-ПСО(к)',1,'МТО'),('198-ПСО(к)',1,'МТО'),('199-ХК',1,'МТО')
ON DUPLICATE KEY UPDATE course=VALUES(course);

INSERT INTO subjects (name) VALUES
  ('История'),('ОБиЗР'),('ВПР(матем)'),('Физика'),('Биология'),('Математика'),
  ('Вв.в спец.'),('Англ.язык'),('Литература'),('Обществознание'),('Рус.язык'),
  ('Информатика'),('Химия'),('География'),('кл.час'),('Физ.культура'),
  ('ИП(общ)'),('ИП(лит)')
ON DUPLICATE KEY UPDATE name=VALUES(name);

INSERT INTO rooms (name) VALUES ('Дек. к.3'),('Сп.зал'),('НПО к.26'),('301'),('302')
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Преподаватели (ID фиксированы, чтобы ссылки были стабильными)
INSERT INTO teachers (id, full_name, short_name) VALUES
  (1,'Иванова Мария Сергеевна','Иванова М.С.'),
  (2,'Петров Андрей Иванович','Петров А.И.'),
  (3,'Сидорова Елена Викторовна','Сидорова Е.В.'),
  (4,'Кузнецов Дмитрий Петрович','Кузнецов Д.П.')
ON DUPLICATE KEY UPDATE full_name=VALUES(full_name), short_name=VALUES(short_name);

-- Базовое расписание на 1–2 группы (пн–ср). Связи берутся по именам — сид не зависят от автоинкремента.
INSERT INTO lessons (group_id, weekday, lesson_num, subject_id, teacher_id, room_id)
SELECT g.id, d.weekday, d.lesson_num, s.id, t.id, r.id
FROM (
  SELECT '190-ПОД(к)' AS grp, 1 AS weekday, 1 AS lesson_num, 'Математика' AS subject, 'Иванова М.С.' AS teacher, '301' AS room
  UNION ALL SELECT '190-ПОД(к)',1,2,'Рус.язык','Петров А.И.','302'
  UNION ALL SELECT '190-ПОД(к)',1,3,'Физика','Сидорова Е.В.','НПО к.26'
  UNION ALL SELECT '190-ПОД(к)',1,4,'Литература','Кузнецов Д.П.','Сп.зал'
  UNION ALL SELECT '190-ПОД(к)',1,5,'Физ.культура','Иванова М.С.','Дек. к.3'
  UNION ALL SELECT '190-ПОД(к)',2,1,'Информатика','Кузнецов Д.П.','301'
  UNION ALL SELECT '190-ПОД(к)',2,2,'История','Петров А.И.','302'
  UNION ALL SELECT '190-ПОД(к)',2,3,'Англ.язык','Сидорова Е.В.','Сп.зал'
  UNION ALL SELECT '190-ПОД(к)',2,4,'Обществознание','Иванова М.С.','НПО к.26'
  UNION ALL SELECT '190-ПОД(к)',2,5,'кл.час','Петров А.И.','Дек. к.3'
  UNION ALL SELECT '190-ПОД(к)',3,1,'Математика','Иванова М.С.','301'
  UNION ALL SELECT '190-ПОД(к)',3,2,'Биология','Сидорова Е.В.','НПО к.26'
  UNION ALL SELECT '190-ПОД(к)',3,3,'Рус.язык','Петров А.И.','302'
  UNION ALL SELECT '190-ПОД(к)',3,4,'Вв.в спец.','Кузнецов Д.П.','Сп.зал'
  UNION ALL SELECT '190-ПОД(к)',3,5,'Физ.культура','Иванова М.С.','Дек. к.3'
  UNION ALL SELECT '191-РПО РИС',1,1,'Рус.язык','Петров А.И.','302'
  UNION ALL SELECT '191-РПО РИС',1,2,'Математика','Иванова М.С.','301'
  UNION ALL SELECT '191-РПО РИС',1,3,'Англ.язык','Сидорова Е.В.','Сп.зал'
  UNION ALL SELECT '191-РПО РИС',1,4,'Информатика','Кузнецов Д.П.','301'
  UNION ALL SELECT '191-РПО РИС',1,5,'Физ.культура','Иванова М.С.','Дек. к.3'
  UNION ALL SELECT '191-РПО РИС',2,1,'История','Петров А.И.','302'
  UNION ALL SELECT '191-РПО РИС',2,2,'Физика','Сидорова Е.В.','НПО к.26'
  UNION ALL SELECT '191-РПО РИС',2,3,'Литература','Кузнецов Д.П.','Сп.зал'
  UNION ALL SELECT '191-РПО РИС',2,4,'Обществознание','Иванова М.С.','Дек. к.3'
  UNION ALL SELECT '191-РПО РИС',2,5,'кл.час','Петров А.И.','302'
  UNION ALL SELECT '191-РПО РИС',3,1,'Математика','Иванова М.С.','301'
  UNION ALL SELECT '191-РПО РИС',3,2,'Биология','Сидорова Е.В.','НПО к.26'
  UNION ALL SELECT '191-РПО РИС',3,3,'Рус.язык','Петров А.И.','302'
  UNION ALL SELECT '191-РПО РИС',3,4,'Вв.в спец.','Кузнецов Д.П.','Сп.зал'
  UNION ALL SELECT '191-РПО РИС',3,5,'Физ.культура','Иванова М.С.','Дек. к.3'
) d
JOIN groups_tbl g ON g.name = d.grp
JOIN subjects s ON s.name = d.subject
JOIN teachers t ON t.short_name = d.teacher
JOIN rooms r ON r.name = d.room
ON DUPLICATE KEY UPDATE subject_id=VALUES(subject_id), teacher_id=VALUES(teacher_id), room_id=VALUES(room_id);

-- PDF-оригиналы с сайта ЕЭТК
INSERT INTO schedule_files (week_start, week_end, course, url) VALUES
  ('2026-09-21','2026-09-26',1,'https://disk.360.yandex.ru/i/Yjj4U3im3T85xw'),
  ('2026-09-14','2026-09-19',1,'https://disk.360.yandex.ru/i/xb4oIxEbEeYMXQ')
ON DUPLICATE KEY UPDATE url=VALUES(url);
-- 2 курс: 21-26.09 https://disk.360.yandex.ru/i/z-lC3cCNKAHPKQ , 14-19.09 https://disk.360.yandex.ru/i/GOP2MFZumSCMQQ
-- 3 курс: 21-26.09 https://disk.360.yandex.ru/i/CflM2yqjoEc97Q , 14-19.09 https://disk.360.yandex.ru/i/Ysu8HEjwzi6fpg
-- 4 курс: 21-26.09 https://disk.360.yandex.ru/i/CXmfI_cKJP8pvQ , 14-19.09 https://disk.360.yandex.ru/i/E-Sfyo45VRTDiQ
-- Замены МТО: https://disk.yandex.ru/d/qUI8d6iwSaKLYg (источник https://eetk.ru/78-2/2953-2/3115-2/)

-- Админ создаётся один раз через web/public/setup.php (пароль генерируется или берётся из INIT_ADMIN_PASSWORD).

