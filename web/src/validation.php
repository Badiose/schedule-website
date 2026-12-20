<?php
// src/validation.php — общая серверная проверка данных замены.
function validateReplacement(PDO $pdo, array $in): array
{
    $errors = [];

    $date = validateDate(isset($in['date']) ? (string)$in['date'] : null);
    if ($date === null) {
        $errors[] = 'Укажите корректную дату в формате ГГГГ-ММ-ДД.';
        $date = '';
    }

    $lessonNum = filter_var((string)($in['lesson_num'] ?? ''), FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 7]]);
    if ($lessonNum === false) {
        $errors[] = 'Номер пары должен быть от 1 до 7.';
    }

    $comment = trim((string)($in['comment'] ?? ''));
    $commentLength = function_exists('mb_strlen') ? mb_strlen($comment, 'UTF-8') : strlen($comment);
    if ($commentLength > 500) {
        $errors[] = 'Комментарий слишком длинный (не более 500 символов).';
    }

    $values = [
        'date' => $date,
        'lesson_num' => $lessonNum === false ? 0 : (int)$lessonNum,
        'comment' => $comment,
    ];

    $refs = [
        'group_id' => 'groups_tbl',
        'subject_id' => 'subjects',
        'teacher_id' => 'teachers',
        'room_id' => 'rooms',
    ];
    foreach ($refs as $field => $table) {
        $id = filter_var((string)($in[$field] ?? ''), FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $errors[] = 'Некорректный идентификатор: ' . $field . '.';
            $values[$field] = 0;
            continue;
        }
        $values[$field] = (int)$id;
        $st = $pdo->prepare("SELECT 1 FROM $table WHERE id=? LIMIT 1");
        $st->execute([(int)$id]);
        if (!$st->fetchColumn()) {
            $errors[] = 'Выбранная запись не найдена: ' . $field . '.';
        }
    }

    return [$errors, $values];
}

function saveReplacement(PDO $pdo, array $v): void
{
    $st = $pdo->prepare("INSERT INTO replacements (date, group_id, lesson_num, subject_id, teacher_id, room_id, comment)
        VALUES (?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE subject_id=VALUES(subject_id), teacher_id=VALUES(teacher_id),
        room_id=VALUES(room_id), comment=VALUES(comment)");
    $st->execute([
        $v['date'], $v['group_id'], $v['lesson_num'],
        $v['subject_id'], $v['teacher_id'], $v['room_id'], $v['comment'],
    ]);
}
