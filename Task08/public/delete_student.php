<?php

require_once __DIR__ . '/../config.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT s.*, g.group_number
    FROM students s
    JOIN group_list g ON s.group_id = g.id
    WHERE s.id = ?
");

$stmt->execute([$id]);

$student = $stmt->fetch();

if (!$student) {
    exit('Студент не найден');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $stmt = $db->prepare("
        DELETE FROM students WHERE id = ?
    ");

    $stmt->execute([$id]);

    header('Location: index.php');
    exit;
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Удаление студента</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<h1>Удаление студента</h1>

<form method="post" class="form-box">

    <p>Вы действительно хотите удалить студента?</p>

    <p>
        <strong>
            <?= htmlspecialchars($student['last_name']) ?>
            <?= htmlspecialchars($student['first_name']) ?>
            <?= htmlspecialchars($student['middle_name'] ?? '') ?>
        </strong>
    </p>

    <p>Группа: <?= $student['group_number'] ?></p>

    <p class="error">
        Все результаты экзаменов студента также будут удалены.
    </p>

    <button type="submit" class="delete">Удалить</button>

    <a href="index.php" class="btn cancel">Отмена</a>

</form>

</body>
</html>