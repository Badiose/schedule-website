<?php
// src/helpers.php
session_start();

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function isAuth(): bool { return !empty($_SESSION['user']); }

function requireAuth() {
    if (!isAuth()) { header('Location: index.php?page=login'); exit; }
}

function weekdayName(int $d): string {
    return [1=>'Понедельник',2=>'Вторник',3=>'Среда',4=>'Четверг',5=>'Пятница',6=>'Суббота'][$d] ?? '';
}

// Время пар для колледжа (таблица bells в БД, дублирование в app.js для демо-режима)
function bellTime(int $n): string {
    return [1=>'08:30-10:05',2=>'10:15-11:50',3=>'12:50-14:25',4=>'14:35-16:10',5=>'16:15-17:40'][$n] ?? '';
}

// Расписание группы на день недели с учётом замен на дату (если $date передан)
function getSchedule(PDO $pdo, int $groupId, int $weekday, ?string $date = null): array {
    $stmt = $pdo->prepare("
        SELECT l.lesson_num, s.name AS subject, t.short_name AS teacher, r.name AS room
        FROM lessons l
        JOIN subjects s ON s.id=l.subject_id
        JOIN teachers t ON t.id=l.teacher_id
        JOIN rooms r ON r.id=l.room_id
        WHERE l.group_id=? AND l.weekday=? ORDER BY l.lesson_num");
    $stmt->execute([$groupId, $weekday]);
    $rows = $stmt->fetchAll();
    $map = [];
    foreach ($rows as $r) $map[(int)$r['lesson_num']] = $r + ['is_replacement'=>false];

    if ($date) {
        $st = $pdo->prepare("
            SELECT r.lesson_num, s.name AS subject, t.short_name AS teacher, rm.name AS room, r.comment
            FROM replacements r
            JOIN subjects s ON s.id=r.subject_id
            JOIN teachers t ON t.id=r.teacher_id
            JOIN rooms rm ON rm.id=r.room_id
            WHERE r.group_id=? AND r.date=?");
        $st->execute([$groupId, $date]);
        foreach ($st->fetchAll() as $rep) {
            $map[(int)$rep['lesson_num']] = $rep + ['is_replacement'=>true];
        }
    }
    ksort($map);
    return $map;
}
