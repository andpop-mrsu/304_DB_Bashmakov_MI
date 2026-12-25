<?php

date_default_timezone_set('Europe/Moscow');

$dbPath = __DIR__ . '/data/faculty.db';

$db = new PDO('sqlite:' . $dbPath);

$db->setAttribute(
    PDO::ATTR_ERRMODE,
    PDO::ERRMODE_EXCEPTION
);

$db->setAttribute(
    PDO::ATTR_DEFAULT_FETCH_MODE,
    PDO::FETCH_ASSOC
);

$db->exec('PRAGMA foreign_keys = ON');

// Проверяем наличие таблицы студентов
$query = $db->query("
    SELECT COUNT(*)
    FROM sqlite_master
    WHERE type = 'table'
    AND name = 'students'
");

if ($query->fetchColumn() == 0) {
    $sql = file_get_contents(__DIR__ . '/db_init.sql');
    $db->exec($sql);
}