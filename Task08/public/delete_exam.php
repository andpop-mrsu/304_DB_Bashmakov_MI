<?php

require_once __DIR__ . '/../config.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT
        e.id,
        e.student_id,
        e.exam_date,
        e.grade,
        d.name AS discipline,
        s.last_name,
        s.first_name,
        s.middle_name
    FROM exam_results e
    JOIN students s ON e.student_id = s.id
    JOIN curriculum c ON e.curriculum_id = c.id
    JOIN disciplines d ON c.discipline_id = d.id
    WHERE e.id = ?
");

$stmt->execute([$id]);

$exam = $stmt->fetch();

if (!$exam) {
    exit('Результат экзамена не найден');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $stmt = $db->prepare("
        DELETE FROM exam_results WHERE id = ?
    ");

    $stmt->execute([$id]);

    header(
        'Location: exam_results.php?id=' . $exam['student_id']
    );

    exit;
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Удаление результата экзамена</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<h1>Удаление результата экзамена</h1>

<form method="post" class="form-box">

    <p>Вы действительно хотите удалить результат экзамена?</p>

    <p>
        <strong>Студент:</strong>

        <?= htmlspecialchars($exam['last_name']) ?>
        <?= htmlspecialchars($exam['first_name']) ?>
        <?= htmlspecialchars($exam['middle_name'] ?? '') ?>
    </p>

    <p>
        <strong>Дисциплина:</strong>
        <?= htmlspecialchars($exam['discipline']) ?>
    </p>

    <p>
        <strong>Дата экзамена:</strong>
        <?= date('d.m.Y', strtotime($exam['exam_date'])) ?>
    </p>

    <p>
        <strong>Оценка:</strong>
        <?= $exam['grade'] ?>
    </p>

    <button type="submit" class="delete">Удалить</button>

    <a href="exam_results.php?id=<?= $exam['student_id'] ?>"
       class="btn cancel">
        Отмена
    </a>

</form>

</body>
</html>