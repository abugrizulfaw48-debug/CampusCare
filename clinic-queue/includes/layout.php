<?php
function page_start($title, $refresh = 0) { ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> | Campus Clinic Queue</title>
<?php if ($refresh) echo '<meta http-equiv="refresh" content="' . (int)$refresh . '">'; ?>
<style>
:root { --ink:#16302b; --muted:#5b6f6a; --line:#cfdad6; --bg:#f6f9f8; --accent:#0b6b5c; --warn:#a4372a; }
* { box-sizing: border-box; }
body { margin:0; font:16px/1.55 system-ui, sans-serif; color:var(--ink); background:var(--bg); }
header { background:var(--accent); color:#fff; padding:14px 20px; display:flex; justify-content:space-between; }
header a { color:#fff; margin-left:16px; }
main { max-width:760px; margin:24px auto; padding:0 16px; }
label { display:block; margin:12px 0 4px; font-weight:600; }
input, select, button { font:inherit; padding:9px 10px; border:1px solid var(--line); border-radius:4px; width:100%; background:#fff; }
button { width:auto; background:var(--accent); color:#fff; border-color:var(--accent); cursor:pointer; }
button.quiet { background:#fff; color:var(--ink); border-color:var(--line); }
button.danger { background:#fff; color:var(--warn); border-color:var(--warn); }
:focus-visible { outline:3px solid #f0b429; outline-offset:2px; }
.msg { border-left:4px solid var(--warn); background:#fff; padding:10px 14px; margin-bottom:16px; }
.big { font-size:2.6rem; font-weight:700; color:var(--accent); line-height:1; margin:0; }
table { width:100%; border-collapse:collapse; background:#fff; }
td { padding:8px; border-bottom:1px solid var(--line); vertical-align:middle; }
form.inline { display:inline; }
.row { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
.row > * { flex:1 1 140px; }
.muted { color:var(--muted); }
</style>
</head>
<body>
<header><strong>Campus Clinic Queue</strong>
<nav><a href="<?= BASE ?>/book.php">Book</a><a href="<?= BASE ?>/staff/index.php">Staff</a></nav></header>
<main>
<?php foreach (flash() as $m) echo '<div class="msg" role="alert">' . h($m) . '</div>'; ?>
<?php }

function page_end() { echo '</main></body></html>'; }

function post_btn($action, $id, $label, $class = '') {
    return '<form class="inline" method="post" action="' . BASE . '/staff/action.php">' . csrf_field()
        . '<input type="hidden" name="action" value="' . h($action) . '"><input type="hidden" name="id" value="' . (int)$id
        . '"><button class="' . h($class) . '">' . h($label) . '</button></form>';
}
