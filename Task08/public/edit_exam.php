<?php

require_once __DIR__ . '/../config.php';

$exam_id = (int) ($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT *
    FROM exam_results
    WHERE id = ?
");

$stmt->execute([$exam_id]);

$exam = $stmt->fetch();

if (!$exam) {
    exit('Результат экзамена не найден');
}

$student_id = $exam['student_id'];

$exam_date = $exam['exam_date'];

$curriculum_id = $exam['curriculum_id'];

$grade = $exam['grade'];

$title = 'Редактирование результата экзамена';

require __DIR__ . '/exam_form.php';