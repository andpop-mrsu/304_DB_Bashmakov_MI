PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- Направления подготовки
CREATE TABLE directions (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL
);

-- Учебные группы
CREATE TABLE study_groups (
    id INTEGER PRIMARY KEY,
    direction_id INTEGER NOT NULL,
    admission_year INTEGER NOT NULL,
    group_suffix INTEGER NOT NULL,
    FOREIGN KEY (direction_id) REFERENCES directions(id),
    UNIQUE (admission_year, group_suffix)
);

-- Студенты
CREATE TABLE students (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    group_id INTEGER NOT NULL,
    last_name TEXT NOT NULL,
    first_name TEXT NOT NULL,
    middle_name TEXT,
    birth_date DATE NOT NULL,
    gender TEXT NOT NULL CHECK (gender IN ('м', 'ж')),
    FOREIGN KEY (group_id) REFERENCES study_groups(id)
);

-- Дисциплины
CREATE TABLE disciplines (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL
);

-- Учебный план
CREATE TABLE curriculum (
    id INTEGER PRIMARY KEY,
    direction_id INTEGER NOT NULL,
    discipline_id INTEGER NOT NULL,
    course INTEGER NOT NULL CHECK (course BETWEEN 1 AND 4),
    assessment TEXT NOT NULL
        CHECK (assessment IN ('экзамен', 'зачет')),
    FOREIGN KEY (direction_id) REFERENCES directions(id),
    FOREIGN KEY (discipline_id) REFERENCES disciplines(id),
    UNIQUE (direction_id, discipline_id, course)
);

-- Результаты экзаменов
CREATE TABLE exam_results (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id INTEGER NOT NULL,
    curriculum_id INTEGER NOT NULL,
    exam_date DATE NOT NULL,
    grade INTEGER NOT NULL CHECK (grade IN (2, 3, 4, 5)),
    FOREIGN KEY (student_id) REFERENCES students(id)
        ON DELETE CASCADE,
    FOREIGN KEY (curriculum_id) REFERENCES curriculum(id),
    UNIQUE (student_id, curriculum_id, exam_date)
);

-- Текущий учебный год
CREATE VIEW current_year AS
SELECT CAST(
    strftime('%Y', 'now', 'localtime', 'start of month', '-8 months')
    AS INTEGER
) AS year;

-- Представление с номерами групп
CREATE VIEW group_list AS
SELECT
    g.id,
    g.direction_id,
    g.admission_year,
    g.group_suffix,
    d.name AS direction,
    (y.year - g.admission_year + 1) AS course,
    (y.year - g.admission_year + 1) * 100
        + g.group_suffix AS group_number
FROM study_groups g
JOIN directions d ON g.direction_id = d.id
CROSS JOIN current_year y;

-- Направления подготовки
INSERT INTO directions VALUES
(1, 'Прикладная математика и информатика'),
(2, 'Фундаментальная информатика и информационные технологии'),
(3, 'Прикладная информатика');

-- Группы первого курса
INSERT INTO study_groups
SELECT 1, 1, year, 3 FROM current_year;

INSERT INTO study_groups
SELECT 2, 2, year, 4 FROM current_year;

INSERT INTO study_groups
SELECT 3, 3, year, 5 FROM current_year;

-- Группы второго курса
INSERT INTO study_groups
SELECT 4, 1, year - 1, 3 FROM current_year;

INSERT INTO study_groups
SELECT 5, 2, year - 1, 4 FROM current_year;

INSERT INTO study_groups
SELECT 6, 3, year - 1, 5 FROM current_year;

-- Группы третьего курса
INSERT INTO study_groups
SELECT 7, 1, year - 2, 3 FROM current_year;

INSERT INTO study_groups
SELECT 8, 2, year - 2, 4 FROM current_year;

INSERT INTO study_groups
SELECT 9, 3, year - 2, 5 FROM current_year;

-- Группы четвертого курса
INSERT INTO study_groups
SELECT 10, 1, year - 3, 3 FROM current_year;

INSERT INTO study_groups
SELECT 11, 2, year - 3, 4 FROM current_year;

INSERT INTO study_groups
SELECT 12, 3, year - 3, 5 FROM current_year;

-- Студенты
INSERT INTO students
(group_id, last_name, first_name, middle_name, birth_date, gender)
VALUES
(8, 'Башмаков', 'Максим', 'Иванович', '2005-01-15', 'м'),
(8, 'Иванов', 'Иван', 'Иванович', '2005-03-12', 'м'),
(8, 'Петрова', 'Анна', 'Сергеевна', '2005-07-25', 'ж'),
(7, 'Сидоров', 'Петр', 'Алексеевич', '2005-11-02', 'м'),
(7, 'Козлова', 'Мария', 'Дмитриевна', '2005-05-30', 'ж'),
(9, 'Смирнов', 'Алексей', 'Андреевич', '2005-09-14', 'м'),
(4, 'Кузнецова', 'Ольга', 'Павловна', '2006-02-08', 'ж'),
(5, 'Попов', 'Дмитрий', 'Николаевич', '2006-12-01', 'м'),
(6, 'Васильева', 'Екатерина', 'Игоревна', '2006-04-19', 'ж'),
(1, 'Морозов', 'Никита', 'Владимирович', '2007-06-21', 'м'),
(2, 'Новикова', 'Дарья', 'Романовна', '2007-10-05', 'ж'),
(3, 'Федоров', 'Артем', 'Сергеевич', '2007-08-17', 'м'),
(10, 'Алексеева', 'София', 'Максимовна', '2004-03-23', 'ж'),
(11, 'Волков', 'Андрей', 'Олегович', '2004-04-11', 'м'),
(12, 'Орлова', 'Полина', 'Ивановна', '2004-08-19', 'ж');

-- Дисциплины
INSERT INTO disciplines VALUES
(1, 'Математический анализ'),
(2, 'Линейная алгебра'),
(3, 'Дискретная математика'),
(4, 'Программирование'),
(5, 'Базы данных'),
(6, 'Физика'),
(7, 'Философия'),
(8, 'Английский язык'),
(9, 'Теория вероятностей'),
(10, 'Алгоритмы и структуры данных'),
(11, 'Операционные системы'),
(12, 'Компьютерные сети'),
(13, 'Численные методы'),
(14, 'Математическое моделирование'),
(15, 'Машинное обучение'),
(16, 'Информационные системы'),
(17, 'Экономика'),
(18, 'Веб-программирование'),
(19, 'Информационная безопасность'),
(20, 'Разработка программного обеспечения');

-- Учебный план
-- Прикладная математика и информатика

INSERT INTO curriculum VALUES
(1, 1, 1, 1, 'экзамен'),
(2, 1, 2, 1, 'экзамен'),
(3, 1, 8, 1, 'зачет'),
(4, 1, 3, 2, 'экзамен'),
(5, 1, 9, 2, 'экзамен'),
(6, 1, 5, 3, 'экзамен'),
(7, 1, 13, 3, 'экзамен'),
(8, 1, 14, 4, 'экзамен'),
(9, 1, 15, 4, 'экзамен');

-- Фундаментальная информатика
-- и информационные технологии

INSERT INTO curriculum VALUES
(10, 2, 4, 1, 'экзамен'),
(11, 2, 1, 1, 'экзамен'),
(12, 2, 3, 1, 'экзамен'),
(13, 2, 8, 1, 'зачет'),
(14, 2, 10, 2, 'экзамен'),
(15, 2, 11, 2, 'экзамен'),
(16, 2, 9, 2, 'экзамен'),
(17, 2, 5, 3, 'экзамен'),
(18, 2, 12, 3, 'экзамен'),
(19, 2, 18, 3, 'экзамен'),
(20, 2, 15, 4, 'экзамен'),
(21, 2, 19, 4, 'экзамен'),
(22, 2, 20, 4, 'экзамен');

-- Прикладная информатика

INSERT INTO curriculum VALUES
(23, 3, 4, 1, 'экзамен'),
(24, 3, 17, 1, 'экзамен'),
(25, 3, 8, 1, 'зачет'),
(26, 3, 16, 2, 'экзамен'),
(27, 3, 10, 2, 'экзамен'),
(28, 3, 5, 3, 'экзамен'),
(29, 3, 18, 3, 'экзамен'),
(30, 3, 19, 4, 'экзамен'),
(31, 3, 20, 4, 'экзамен');

-- Тестовые результаты экзаменов

INSERT INTO exam_results
(student_id, curriculum_id, exam_date, grade)
SELECT 1, 10, (year - 1) || '-01-15', 5 FROM current_year;

INSERT INTO exam_results
(student_id, curriculum_id, exam_date, grade)
SELECT 1, 11, (year - 1) || '-01-20', 4 FROM current_year;

INSERT INTO exam_results
(student_id, curriculum_id, exam_date, grade)
SELECT 1, 14, year || '-01-18', 5 FROM current_year;

INSERT INTO exam_results
(student_id, curriculum_id, exam_date, grade)
SELECT 1, 15, year || '-06-10', 4 FROM current_year;

INSERT INTO exam_results
(student_id, curriculum_id, exam_date, grade)
SELECT 2, 10, (year - 1) || '-01-15', 3 FROM current_year;

INSERT INTO exam_results
(student_id, curriculum_id, exam_date, grade)
SELECT 3, 11, (year - 1) || '-01-20', 5 FROM current_year;

INSERT INTO exam_results
(student_id, curriculum_id, exam_date, grade)
SELECT 4, 1, (year - 1) || '-01-17', 4 FROM current_year;

INSERT INTO exam_results
(student_id, curriculum_id, exam_date, grade)
SELECT 5, 2, (year - 1) || '-01-22', 5 FROM current_year;

COMMIT;