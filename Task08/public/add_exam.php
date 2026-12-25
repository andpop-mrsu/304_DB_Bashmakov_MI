<?php

require_once __DIR__ . '/../config.php';

$student_id = (int) ($_GET['student_id'] ?? 0);

$exam_id = 0;

$exam_date = date('Y-m-d');

$curriculum_id = 0;

$grade = '';

$title = 'Добавление результата экзамена';

require __DIR__ . '/exam_form.php';