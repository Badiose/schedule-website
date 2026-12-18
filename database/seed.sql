USE college_schedule;
SET NAMES utf8mb4;

-- Источник: https://eetk.ru/78-2/82-2/88-2/ (МТО, дневное отделение)


INSERT INTO bells (lesson_num, time_start, time_end) VALUES
  (1,'08:30:00','10:05:00'),(2,'10:15:00','11:50:00'),(3,'12:50:00','14:25:00'),
  (4,'14:35:00','16:10:00'),(5,'16:15:00','17:40:00')
ON DUPLICATE KEY UPDATE time_start=VALUES(time_start);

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

-- PDF-оригиналы с сайта ЕЭТК
INSERT INTO schedule_files (week_start, week_end, course, url) VALUES
  ('2026-09-21','2026-09-26',1,'https://disk.360.yandex.ru/i/Yjj4U3im3T85xw'),
  ('2026-09-14','2026-09-19',1,'https://disk.360.yandex.ru/i/xb4oIxEbEeYMXQ')
ON DUPLICATE KEY UPDATE url=VALUES(url);
-- 2 курс: 21-26.09 https://disk.360.yandex.ru/i/z-lC3cCNKAHPKQ , 14-19.09 https://disk.360.yandex.ru/i/GOP2MFZumSCMQQ
-- 3 курс: 21-26.09 https://disk.360.yandex.ru/i/CflM2yqjoEc97Q , 14-19.09 https://disk.360.yandex.ru/i/Ysu8HEjwzi6fpg
-- 4 курс: 21-26.09 https://disk.360.yandex.ru/i/CXmfI_cKJP8pvQ , 14-19.09 https://disk.360.yandex.ru/i/E-Sfyo45VRTDiQ
-- Замены МТО: https://disk.yandex.ru/d/qUI8d6iwSaKLYg (источник https://eetk.ru/78-2/2953-2/3115-2/)

-- Админ создается через web/public/setup.php (admin / admin123).

