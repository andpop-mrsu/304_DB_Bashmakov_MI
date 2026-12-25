<?php

// Получаем группу выбранного студента
$stmt = $db->prepare("
    SELECT group_id
    FROM students
    WHERE id = ?
");

$stmt->execute([$student_id]);

$group_id = $stmt->fetchColumn();

if (!$group_id) {
    exit('Студент не найден');
}

$original_student_id = $student_id;

// Получаем группы
$groups = $db->query("
    SELECT
        id,
        group_number,
        direction_id,
        direction,
        admission_year,
        group_suffix
    FROM group_list
    ORDER BY group_number
")->fetchAll();

// Получаем студентов
$students = $db->query("
    SELECT
        id,
        group_id,
        last_name,
        first_name,
        middle_name
    FROM students
    ORDER BY last_name, first_name
")->fetchAll();

// Получаем только экзаменационные дисциплины
$disciplines = $db->query("
    SELECT
        c.id,
        c.direction_id,
        c.course,
        d.name
    FROM curriculum c
    JOIN disciplines d ON c.discipline_id = d.id
    WHERE c.assessment = 'экзамен'
    ORDER BY d.name
")->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $group_id = (int) ($_POST['group_id'] ?? 0);
    $student_id = (int) ($_POST['student_id'] ?? 0);
    $curriculum_id = (int) ($_POST['curriculum_id'] ?? 0);
    $exam_date = $_POST['exam_date'] ?? '';
    $grade = $_POST['grade'] ?? '';

    // Проверяем принадлежность студента группе
    $stmt = $db->prepare("
        SELECT g.admission_year, g.direction_id
        FROM students s
        JOIN study_groups g ON s.group_id = g.id
        WHERE s.id = ? AND g.id = ?
    ");

    $stmt->execute([$student_id, $group_id]);

    $student = $stmt->fetch();

    $date = DateTime::createFromFormat('Y-m-d', $exam_date);

    if (!$student) {

        $error = 'Выберите студента из указанной группы';

    } elseif (!$date || $date->format('Y-m-d') != $exam_date) {

        $error = 'Некорректная дата экзамена';

    } elseif ($exam_date > date('Y-m-d')) {

        $error = 'Нельзя добавить экзамен будущей датой';

    } elseif (!in_array($grade, ['2', '3', '4', '5'], true)) {

        $error = 'Выберите оценку';

    } else {

        // Определяем учебный год
        $year = (int) $date->format('Y');

        $month = (int) $date->format('m');

        if ($month < 9) {
            $year--;
        }

        // Определяем курс на момент экзамена
        $course = $year - $student['admission_year'] + 1;

        if ($course < 1 || $course > 4) {

            $error = 'Дата экзамена выходит за период обучения';

        } else {

            // Проверяем соответствие дисциплины
            // направлению и курсу студента

            $stmt = $db->prepare("
                SELECT COUNT(*)
                FROM curriculum
                WHERE id = ?
                AND direction_id = ?
                AND course = ?
                AND assessment = 'экзамен'
            ");

            $stmt->execute([
                $curriculum_id,
                $student['direction_id'],
                $course
            ]);

            if ($stmt->fetchColumn() == 0) {

                $error = 'Дисциплина не соответствует учебному плану';

            } else {

                // Проверяем наличие такого экзамена
                $stmt = $db->prepare("
                    SELECT COUNT(*)
                    FROM exam_results
                    WHERE student_id = ?
                    AND curriculum_id = ?
                    AND exam_date = ?
                    AND id != ?
                ");

                $stmt->execute([
                    $student_id,
                    $curriculum_id,
                    $exam_date,
                    $exam_id
                ]);

                if ($stmt->fetchColumn() > 0) {

                    $error = 'Такой экзамен уже записан на эту дату';

                } else {

                    if ($exam_id == 0) {

                        // Добавление результата
                        $stmt = $db->prepare("
                            INSERT INTO exam_results
                            (student_id, curriculum_id,
                             exam_date, grade)
                            VALUES (?, ?, ?, ?)
                        ");

                        $stmt->execute([
                            $student_id,
                            $curriculum_id,
                            $exam_date,
                            $grade
                        ]);

                    } else {

                        // Редактирование результата
                        $stmt = $db->prepare("
                            UPDATE exam_results
                            SET student_id = ?,
                                curriculum_id = ?,
                                exam_date = ?,
                                grade = ?
                            WHERE id = ?
                        ");

                        $stmt->execute([
                            $student_id,
                            $curriculum_id,
                            $exam_date,
                            $grade,
                            $exam_id
                        ]);
                    }

                    header(
                        'Location: exam_results.php?id=' . $student_id
                    );

                    exit;
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= $title ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<h1><?= $title ?></h1>

<form method="post" class="form-box">

    <?php if ($error): ?>

        <p class="error">
            <?= htmlspecialchars($error) ?>
        </p>

    <?php endif; ?>

    <label>Группа:</label>

    <select name="group_id" id="group_id" required>

        <option value="">Выберите группу</option>

        <?php foreach ($groups as $group): ?>

            <option value="<?= $group['id'] ?>"
                <?= $group['id'] == $group_id ? 'selected' : '' ?>>

                <?= $group['group_number'] ?> —
                <?= htmlspecialchars($group['direction']) ?>

            </option>

        <?php endforeach; ?>

    </select>

    <label>Студент:</label>

    <select name="student_id" id="student_id" required>
    </select>

    <label>Дата экзамена:</label>

    <input type="date"
           name="exam_date"
           id="exam_date"
           value="<?= htmlspecialchars($exam_date) ?>"
           max="<?= date('Y-m-d') ?>"
           required>

    <div id="course_info" class="info"></div>

    <label>Дисциплина:</label>

    <select name="curriculum_id" id="curriculum_id" required>
    </select>

    <label>Оценка:</label>

    <select name="grade" required>

        <option value="">Выберите оценку</option>

        <?php for ($i = 2; $i <= 5; $i++): ?>

            <option value="<?= $i ?>"
                <?= $grade == $i ? 'selected' : '' ?>>

                <?= $i ?>

            </option>

        <?php endfor; ?>

    </select>

    <button type="submit">Сохранить</button>

    <a href="exam_results.php?id=<?= $original_student_id ?>"
       class="btn cancel">
        Отмена
    </a>

</form>

<script>

// Получаем данные из PHP
const groups = <?= json_encode($groups, JSON_HEX_TAG) ?>;

const students = <?= json_encode($students, JSON_HEX_TAG) ?>;

const disciplines = <?= json_encode($disciplines, JSON_HEX_TAG) ?>;

const groupSelect = document.getElementById('group_id');

const studentSelect = document.getElementById('student_id');

const dateInput = document.getElementById('exam_date');

const disciplineSelect = document.getElementById('curriculum_id');

const courseInfo = document.getElementById('course_info');

// Обновление списка студентов
function updateStudents(selectedId = 0) {

    studentSelect.innerHTML = '';

    studentSelect.add(
        new Option('Выберите студента', '')
    );

    for (const student of students) {

        if (student.group_id == groupSelect.value) {

            const name =
                student.last_name + ' ' +
                student.first_name + ' ' +
                (student.middle_name || '');

            const option = new Option(name, student.id);

            if (student.id == selectedId) {
                option.selected = true;
            }

            studentSelect.add(option);
        }
    }

    if (studentSelect.options.length == 1) {

        studentSelect.options[0].text =
            'В группе нет студентов';
    }
}

// Обновление списка дисциплин
function updateDisciplines(selectedId = 0) {

    disciplineSelect.innerHTML = '';

    disciplineSelect.add(
        new Option('Выберите дисциплину', '')
    );

    const group = groups.find(
        item => item.id == groupSelect.value
    );

    if (!group || !dateInput.value) {

        courseInfo.textContent =
            'Выберите группу и дату экзамена';

        return;
    }

    if (dateInput.value > dateInput.max) {

        courseInfo.textContent =
            'Дата экзамена не может быть в будущем';

        return;
    }

    const dateParts = dateInput.value.split('-');

    let year = Number(dateParts[0]);

    const month = Number(dateParts[1]);

    // Учебный год начинается 1 сентября
    if (month < 9) {
        year--;
    }

    const course = year - Number(group.admission_year) + 1;

    if (course < 1 || course > 4) {

        courseInfo.textContent =
            'Дата выходит за период обучения';

        return;
    }

    const groupNumber =
        course * 100 + Number(group.group_suffix);

    courseInfo.textContent =
        'Курс на момент экзамена: ' + course +
        '. Группа: ' + groupNumber;

    for (const discipline of disciplines) {

        if (
            discipline.direction_id == group.direction_id &&
            discipline.course == course
        ) {

            const option = new Option(
                discipline.name,
                discipline.id
            );

            if (discipline.id == selectedId) {
                option.selected = true;
            }

            disciplineSelect.add(option);
        }
    }
}

// При изменении группы
groupSelect.addEventListener('change', function () {

    updateStudents();

    updateDisciplines();

});

// При изменении даты
dateInput.addEventListener('input', function () {

    updateDisciplines(disciplineSelect.value);

});

// Первоначальное заполнение формы
updateStudents(<?= (int) $student_id ?>);

updateDisciplines(<?= (int) $curriculum_id ?>);

</script>

</body>
</html>