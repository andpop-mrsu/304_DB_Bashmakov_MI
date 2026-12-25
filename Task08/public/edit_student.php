<?php

require_once __DIR__ . '/../config.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT * FROM students WHERE id = ?
");

$stmt->execute([$id]);

$student = $stmt->fetch();

if (!$student) {
    exit('Студент не найден');
}

$groups = $db->query("
    SELECT id, group_number, direction
    FROM group_list
    ORDER BY group_number
")->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $last_name = trim($_POST['last_name']);
    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    $birth_date = $_POST['birth_date'];
    $gender = $_POST['gender'] ?? '';
    $group_id = (int) $_POST['group_id'];

    $date = DateTime::createFromFormat('Y-m-d', $birth_date);

    // Проверяем совместимость группы с экзаменами студента
    $stmt = $db->prepare("
        SELECT COUNT(*)
        FROM exam_results e
        JOIN curriculum c ON e.curriculum_id = c.id
        JOIN study_groups g ON g.id = ?
        WHERE e.student_id = ?
        AND (
            c.direction_id != g.direction_id
            OR c.course !=
                CAST(strftime('%Y', e.exam_date,
                    'start of month', '-8 months') AS INTEGER)
                - g.admission_year + 1
        )
    ");

    $stmt->execute([$group_id, $id]);

    $conflicts = $stmt->fetchColumn();

    if ($last_name == '' || $first_name == '') {

        $error = 'Введите фамилию и имя';

    } elseif (!$date || $date->format('Y-m-d') != $birth_date
        || $birth_date > date('Y-m-d')) {

        $error = 'Некорректная дата рождения';

    } elseif (!in_array($gender, ['м', 'ж'])) {

        $error = 'Выберите пол';

    } elseif (!in_array($group_id, array_column($groups, 'id'))) {

        $error = 'Выберите группу';

    } elseif ($conflicts > 0) {

        $error = 'Сохраненные экзамены не соответствуют новой группе';

    } else {

        $sql = "
            UPDATE students
            SET group_id = ?,
                last_name = ?,
                first_name = ?,
                middle_name = ?,
                birth_date = ?,
                gender = ?
            WHERE id = ?
        ";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            $group_id,
            $last_name,
            $first_name,
            $middle_name,
            $birth_date,
            $gender,
            $id
        ]);

        header('Location: index.php');
        exit;
    }

    $student = array_merge($student, $_POST);
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактирование студента</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<h1>Редактирование студента</h1>

<form method="post" class="form-box">

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <label>Фамилия:</label>

    <input type="text" name="last_name"
        value="<?= htmlspecialchars($student['last_name']) ?>"
        required>

    <label>Имя:</label>

    <input type="text" name="first_name"
        value="<?= htmlspecialchars($student['first_name']) ?>"
        required>

    <label>Отчество:</label>

    <input type="text" name="middle_name"
        value="<?= htmlspecialchars($student['middle_name'] ?? '') ?>">

    <label>Дата рождения:</label>

    <input type="date" name="birth_date"
        value="<?= htmlspecialchars($student['birth_date']) ?>"
        max="<?= date('Y-m-d') ?>" required>

    <label>Пол:</label>

    <input type="radio" name="gender" value="м"
        <?= $student['gender'] == 'м' ? 'checked' : '' ?>
        required> Мужской

    <input type="radio" name="gender" value="ж"
        <?= $student['gender'] == 'ж' ? 'checked' : '' ?>>
        Женский

    <br><br>

    <label>Группа:</label>

    <select name="group_id" required>

        <?php foreach ($groups as $group): ?>

            <option value="<?= $group['id'] ?>"
                <?= $student['group_id'] == $group['id']
                    ? 'selected' : '' ?>>

                <?= $group['group_number'] ?> —
                <?= htmlspecialchars($group['direction']) ?>

            </option>

        <?php endforeach; ?>

    </select>

    <button type="submit">Сохранить</button>

    <a href="index.php" class="btn cancel">Отмена</a>

</form>

</body>
</html>