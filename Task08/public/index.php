<?php

require_once __DIR__ . '/../config.php';

// Получаем список групп
$groups = $db->query("
    SELECT id, group_number
    FROM group_list
    ORDER BY group_number
")->fetchAll();

// Получаем выбранную группу
$group_id = $_GET['group_id'] ?? '';

// Проверяем выбранную группу
$invalid = false;

if ($group_id !== '') {
    if (!is_string($group_id)
        || !ctype_digit($group_id)
        || !in_array((int) $group_id, array_column($groups, 'id'))) {

        $invalid = true;
        $group_id = '';
    }
}

// Получаем список студентов
$sql = "
    SELECT
        s.id,
        g.group_number,
        g.direction,
        s.last_name || ' ' || s.first_name ||
        COALESCE(' ' || s.middle_name, '') AS fio,
        s.gender,
        s.birth_date
    FROM students s
    JOIN group_list g ON s.group_id = g.id
";

if ($group_id !== '') {
    $sql .= " WHERE s.group_id = :group_id";
}

$sql .= " ORDER BY g.group_number, s.last_name, s.first_name";

$stmt = $db->prepare($sql);

if ($group_id !== '') {
    $stmt->bindValue(':group_id', $group_id, PDO::PARAM_INT);
}

$stmt->execute();

$students = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <title>Список студентов</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<h1>Список студентов</h1>

<form method="get" action="index.php">

    <label for="group_id">Номер группы:</label>

    <select name="group_id" id="group_id">

        <option value="">— все группы —</option>

        <?php foreach ($groups as $group): ?>

            <option value="<?= $group['id'] ?>"
                <?= $group_id == $group['id'] ? 'selected' : '' ?>>

                <?= $group['group_number'] ?>

            </option>

        <?php endforeach; ?>

    </select>

    <button type="submit">Показать</button>

</form>

<?php if ($invalid): ?>

    <p class="error">
        Ошибка: выбранной группы нет в базе данных.
    </p>

<?php endif; ?>

<table>

    <thead>

        <tr>
            <th>№ группы</th>
            <th>Направление подготовки</th>
            <th>ФИО</th>
            <th>Пол</th>
            <th>Дата рождения</th>
            <th>Студ. билет</th>
            <th>Действия</th>
        </tr>

    </thead>

    <tbody>

        <?php foreach ($students as $student): ?>

            <tr>

                <td>
                    <?= $student['group_number'] ?>
                </td>

                <td>
                    <?= htmlspecialchars($student['direction']) ?>
                </td>

                <td>
                    <?= htmlspecialchars($student['fio']) ?>
                </td>

                <td>
                    <?= $student['gender'] == 'м' ? 'муж' : 'жен' ?>
                </td>

                <td>
                    <?= htmlspecialchars($student['birth_date']) ?>
                </td>

                <td>
                    <?= $student['id'] ?>
                </td>

                <td>

                    <a href="edit_student.php?id=<?= $student['id'] ?>">
                        Редактировать
                    </a>

                    |

                    <a href="delete_student.php?id=<?= $student['id'] ?>">
                        Удалить
                    </a>

                    |

                    <a href="exam_results.php?id=<?= $student['id'] ?>">
                        Результаты экзаменов
                    </a>

                </td>

            </tr>

        <?php endforeach; ?>

        <?php if (count($students) == 0): ?>

            <tr>
                <td colspan="7">
                    Нет студентов по заданному фильтру.
                </td>
            </tr>

        <?php endif; ?>

    </tbody>

</table>

<p>Всего студентов: <?= count($students) ?></p>

<p>
    <a href="add_student.php">Добавить</a>
</p>

</body>
</html>