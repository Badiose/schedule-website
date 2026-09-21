<?php
// pages/schedule.php 
$groups = $pdo->query("SELECT * FROM groups_tbl ORDER BY name")->fetchAll();
$groupId = (int)($_GET['group_id'] ?? $groups[0]['id'] ?? 0);
$date = $_GET['date'] ?? date('Y-m-d');
$weekday = (int)date('N', strtotime($date)); // 1-7
if ($weekday === 7) $weekday = 1;
$schedule = $groupId ? getSchedule($pdo, $groupId, $weekday, $date) : [];
?>
<h1 class="title">Расписание на <?=e($date)?> (<?=e(weekdayName($weekday))?>)</h1>
<form method="get" class="filters">
  <input type="hidden" name="page" value="schedule">
  <label class="filters__item">Группа:
    <select class="filters__control" name="group_id">
      <?php foreach ($groups as $g): ?>
        <option value="<?=$g['id']?>" <?=$g['id']==$groupId?'selected':''?>><?=e($g['name'])?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label class="filters__item">Дата: <input class="filters__control" type="date" name="date" value="<?=e($date)?>"></label>
  <button class="button">Показать</button>
</form>

<div id="live"></div>

<table class="table">
<tr class="table__row"><th class="table__cell table__cell--head">№</th><th class="table__cell table__cell--head">Время</th><th class="table__cell table__cell--head">Предмет</th><th class="table__cell table__cell--head">Кабинет</th><th class="table__cell table__cell--head"></th></tr>
<?php foreach ($schedule as $num => $l): ?>
<tr class="table__row<?=$l['is_replacement']?' table__row--replacement':''?>">
  <td class="table__cell"><?=$num?></td>
  <td class="table__cell table__cell--time"><?=bellTime($num)?></td>
  <td class="table__cell"><?=e($l['subject'])?></td>
  <td class="table__cell"><?=e($l['room'])?></td>
  <td class="table__cell"><?=!empty($l['is_replacement'])?'🔁 замена':''?></td>
</tr>
<?php endforeach; ?>
<?php if (!$schedule): ?><tr class="table__row"><td class="table__cell" colspan="5">Пар нет</td></tr><?php endif; ?>
</table>
