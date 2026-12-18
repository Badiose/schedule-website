<?php
// pages/replacements.php 
$date = $_GET['date'] ?? date('Y-m-d');
$st = $pdo->prepare("SELECT r.date, g.name AS grp, r.lesson_num, s.name AS subject,
  rm.name AS room, r.comment
  FROM replacements r
  JOIN groups_tbl g ON g.id=r.group_id
  JOIN subjects s ON s.id=r.subject_id
  JOIN rooms rm ON rm.id=r.room_id
  WHERE r.date=? ORDER BY g.name, r.lesson_num");
$st->execute([$date]);
$rows = $st->fetchAll();
?>
<h1 class="title">Замены на <?=e($date)?></h1>
<form method="get" class="filters">
  <input type="hidden" name="page" value="replacements">
  <label class="filters__item">Дата: <input class="filters__control" type="date" name="date" value="<?=e($date)?>"></label>
  <button class="button">Показать</button>
</form>
<table class="table">
<tr class="table__row"><th class="table__cell table__cell--head">Группа</th><th class="table__cell table__cell--head">№</th><th class="table__cell table__cell--head">Время</th><th class="table__cell table__cell--head">Предмет</th><th class="table__cell table__cell--head">Каб.</th><th class="table__cell table__cell--head">Комментарий</th></tr>
<?php foreach ($rows as $r): ?>
<tr class="table__row table__row--replacement"><td class="table__cell"><?=e($r['grp'])?></td><td class="table__cell"><?=$r['lesson_num']?></td><td class="table__cell table__cell--time"><?=bellTime((int)$r['lesson_num'])?></td><td class="table__cell"><?=e($r['subject'])?></td>
<td class="table__cell"><?=e($r['room'])?></td><td class="table__cell"><?=e($r['comment'])?></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr class="table__row"><td class="table__cell" colspan="6">Замен нет 🎉</td></tr><?php endif; ?>
</table>
