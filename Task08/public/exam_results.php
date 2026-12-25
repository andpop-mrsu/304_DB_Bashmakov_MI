<?php

require_once __DIR__ . '/../config.php';

$id = (int) ($_GET['id'] ?? 0);

// Получаем информацию о студенте
$stmt = $db->prepare("
    SELECT s.*, g.group_number, g.direction, g.course
    FROM students s
    JOIN group_list g ON s.group_id = g.id
    WHERE s.id = ?
");

$stmt->execute([$id]);

$student = $stmt->fetch();

if (!$student) {
    exit('Студент не найден');
}

// Получаем результаты экзаменов
$stmt = $db->prepare("
    SELECT
        e.id,
        e.exam_date,
        e.grade,
        d.name AS discipline,
        c.course
    FROM exam_results e
    JOIN curriculum c ON e.curriculum_id = c.id
    JOIN disciplines d ON c.discipline_id = d.id
    WHERE e.student_id = ?
    ORDER BY e.exam_date ASC, e.id ASC
");

$stmt->execute([$id]);

$results = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Результаты экзаменов</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<h1>Результаты экзаменов</h1>

<div class="info">

    <p>
        <strong>Студент:</strong>

        <?= htmlspecialchars($student['last_name']) ?>
        <?= htmlspecialchars($student['first_name']) ?>
        <?= htmlspecialchars($student['middle_name'] ?? '') ?>
    </p>

    <p>
        <strong>Группа:</strong>
        <?= $student['group_number'] ?>
    </p>

    <p>
        <strong>Направление:</strong>
        <?= htmlspecialchars($student['direction']) ?>
    </p>

    <p>
        <strong>Текущий курс:</strong>
        <?= $student['course'] ?>
    </p>

</div>

<?php if (count($results) > 0): ?>

    <table>

        <tr>
            <th>Дата экзамена</th>
            <th>Курс</th>
            <th>Дисциплина</th>
            <th>Оценка</th>
            <th>Действия</th>
        </tr>

        <?php foreach ($results as $result): ?>

            <tr>

                <td>
                    <?= date('d.m.Y', strtotime($result['exam_date'])) ?>
                </td>

                <td>
                    <?= $result['course'] ?>
                </td>

                <td>
                    <?= htmlspecialchars($result['discipline']) ?>
                </td>

                <td>
                    <?= $result['grade'] ?>
                </td>

                <td>

                    <a href="edit_exam.php?id=<?= $result['id'] ?>">
                        Редактировать
                    </a>

                    |

                    <a href="delete_exam.php?id=<?= $result['id'] ?>"
                       style="color: red;">
                        Удалить
                    </a>

                </td>

            </tr>

        <?php endforeach; ?>

    </table>

<?php else: ?>

    <p>У студента пока нет результатов экзаменов.</p>

<?php endif; ?>

<a href="add_exam.php?student_id=<?= $id ?>" class="btn add">
    Добавить результат
</a>

<a href="index.php" class="btn cancel">
    Назад
</a>

</body>
</html>