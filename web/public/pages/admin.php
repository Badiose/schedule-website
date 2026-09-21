<?php
// pages/admin.php 
requireAuth();
$groups = $pdo->query("SELECT * FROM groups_tbl")->fetchAll();
$subjects = $pdo->query("SELECT * FROM subjects")->fetchAll();
$teachers = $pdo->query("SELECT * FROM teachers")->fetchAll();
$rooms = $pdo->query("SELECT * FROM rooms")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = $pdo->prepare("INSERT INTO replacements (date, group_id, lesson_num, subject_id, teacher_id, room_id, comment)
      VALUES (?,?,?,?,?,?,?)
      ON DUPLICATE KEY UPDATE subject_id=VALUES(subject_id), teacher_id=VALUES(teacher_id), room_id=VALUES(room_id), comment=VALUES(comment)");
    $st->execute([$_POST['date'], $_POST['group_id'], $_POST['lesson_num'], $_POST['subject_id'], $_POST['teacher_id'], $_POST['room_id'], $_POST['comment']]);
    echo '<p class="note note--success">Замена сохранена ✅</p>';
}
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM replacements WHERE id=?")->execute([(int)$_GET['delete']]);
    echo '<p class="note note--success">Удалено</p>';
}
$list = $pdo->query("SELECT r.id, r.date, g.name AS grp, r.lesson_num, s.name AS subject
  FROM replacements r JOIN groups_tbl g ON g.id=r.group_id JOIN subjects s ON s.id=r.subject_id
  ORDER BY r.date DESC LIMIT 20")->fetchAll();
?>
<h1 class="title">Админ: замены</h1>
<form method="post" class="form form--grid">
  <label class="form__field">Дата <input class="form__control" type="date" name="date" value="<?=date('Y-m-d')?>" required></label>
  <label class="form__field">Группа <select class="form__control" name="group_id"><?php foreach($groups as $g):?><option value="<?=$g['id']?>"><?=e($g['name'])?></option><?php endforeach;?></select></label>
  <label class="form__field">№ пары <input class="form__control" type="number" name="lesson_num" min="1" max="7" value="1" required></label>
  <label class="form__field">Предмет <select class="form__control" name="subject_id"><?php foreach($subjects as $s):?><option value="<?=$s['id']?>"><?=e($s['name'])?></option><?php endforeach;?></select></label>
  <label class="form__field">Преподаватель <select class="form__control" name="teacher_id"><?php foreach($teachers as $t):?><option value="<?=$t['id']?>"><?=e($t['short_name'])?></option><?php endforeach;?></select></label>
  <label class="form__field">Кабинет <select class="form__control" name="room_id"><?php foreach($rooms as $r):?><option value="<?=$r['id']?>"><?=e($r['name'])?></option><?php endforeach;?></select></label>
  <label class="form__field">Комментарий <input class="form__control" name="comment" placeholder="Причина замены"></label>
  <button class="button">Сохранить</button>
</form>
<h2>Последние 20</h2>
<table class="table"><tr class="table__row"><th class="table__cell table__cell--head">ID</th><th class="table__cell table__cell--head">Дата</th><th class="table__cell table__cell--head">Группа</th><th class="table__cell table__cell--head">№</th><th class="table__cell table__cell--head">Предмет</th><th class="table__cell table__cell--head"></th></tr>
<?php foreach($list as $r):?><tr class="table__row"><td class="table__cell"><?=$r['id']?></td><td class="table__cell"><?=e($r['date'])?></td><td class="table__cell"><?=e($r['grp'])?></td><td class="table__cell"><?=$r['lesson_num']?></td><td class="table__cell"><?=e($r['subject'])?></td>
<td class="table__cell"><a href="index.php?page=admin&delete=<?=$r['id']?>" onclick="return confirm('Удалить?')">🗑</a></td></tr><?php endforeach;?>
</table>
