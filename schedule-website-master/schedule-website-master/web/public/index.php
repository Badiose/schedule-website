<?php
require __DIR__ . '/../src/db.php';
require __DIR__ . '/header.php';

$page = $_GET['page'] ?? 'schedule';
$allowed = ['schedule','replacements','login','logout','admin'];
if (!in_array($page, $allowed)) $page = 'schedule';

require __DIR__ . "/pages/$page.php";
require __DIR__ . '/footer.php';
