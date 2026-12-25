<?php

require_once __DIR__ . '/../config.php';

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

    if ($last_name == '' || $first_name == '') {

        $error = 'Введите фамилию и имя';

    } elseif (!$date || $date->format('Y-m-d') != $birth_date
        || $birth_date > date('Y-m-d')) {

        $error = 'Некорректная дата рождения';

    } elseif (!in_array($gender, ['м', 'ж'])) {

        $error = 'Выберите пол';

    } elseif (!in_array($group_id, array_column($groups, 'id'))) {

        $error = 'Выберите группу';

    } else {

        $sql = "
            INSERT INTO students
            (group_id, last_name, first_name,
             middle_name, birth_date, gender)
            VALUES (?, ?, ?, ?, ?, ?)
        ";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            $group_id,
            $last_name,
            $first_name,
            $middle_name,
            $birth_date,
            $gender
        ]);

        header('Location: index.php');
        exit;
    }
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Добавление студента</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<h1>Добавление студента</h1>

<form method="post" class="form-box">

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <label>Фамилия:</label>
    <input type="text" name="last_name"
        value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>"
        required>

    <label>Имя:</label>
    <input type="text" name="first_name"
        value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>"
        required>

    <label>Отчество:</label>
    <input type="text" name="middle_name"
        value="<?= htmlspecialchars($_POST['middle_name'] ?? '') ?>">

    <label>Дата рождения:</label>
    <input type="date" name="birth_date"
        value="<?= htmlspecialchars($_POST['birth_date'] ?? '') ?>"
        max="<?= date('Y-m-d') ?>" required>

    <label>Пол:</label>

    <input type="radio" name="gender" value="м"
        <?= ($_POST['gender'] ?? '') == 'м' ? 'checked' : '' ?>
        required> Мужской

    <input type="radio" name="gender" value="ж"
        <?= ($_POST['gender'] ?? '') == 'ж' ? 'checked' : '' ?>>
        Женский

    <br><br>

    <label>Группа:</label>

    <select name="group_id" required>

        <option value="">Выберите группу</option>

        <?php foreach ($groups as $group): ?>

            <option value="<?= $group['id'] ?>"
                <?= ($_POST['group_id'] ?? '') == $group['id']
                    ? 'selected' : '' ?>>

                <?= $group['group_number'] ?> —
                <?= htmlspecialchars($group['direction']) ?>

            </option>

        <?php endforeach; ?>

    </select>

    <button type="submit" class="add">Добавить</button>

    <a href="index.php" class="btn cancel">Отмена</a>

</form>

</body>
</html>