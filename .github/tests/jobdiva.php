<?php
// Saves a made-up JobDiva list on an installed site, checks the result, and puts the jobs back:  jobdiva.php APP-FOLDER
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require $argv[1] . '/bootstrap.php';
$open = fn() => (int)db()->query('SELECT COUNT(*) FROM jobs WHERE active = 1')->fetchColumn();
$must = function (string $what, bool $ok) { echo $ok ? 'ok   ' : 'FAIL ', "JobDiva list: $what\n"; if (!$ok) { exit(1); } };
$keep = ['code' => '', 'title' => '', 'place' => '', 'body' => ''];
$refs = db()->query("SELECT ref FROM jobs WHERE ref <> ''")->fetchAll(PDO::FETCH_COLUMN);
$list = array_fill_keys(array_slice($refs, 2), $keep) + ['49999999' => ['code' => '27-1', 'title' => 'Mortgage Underwriter – “Sr” 😀', 'place' => 'Dallas, TX', 'body' => 'A job text.']];
$r = jobdiva_save($list);
$must('one added, two closed', $r['added'] === 1 && $r['closed'] === 2 && $open() === 19);
db()->exec("UPDATE jobs SET active = 2 WHERE ref = '49999999'");
jobdiva_save($list);
$must('a hidden job stays hidden', $open() === 18);
db()->exec("DELETE FROM jobs WHERE ref = '49999999'");
jobdiva_save(array_fill_keys($refs, $keep));
$must('jobs come back when posted again', $open() === 20);
