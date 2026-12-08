<?php
require __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $s = db()->prepare("SELECT * FROM staff WHERE username=?");
    $s->execute([$_POST['username'] ?? '']);
    $row = $s->fetch();
    if ($row && password_verify($_POST['password'] ?? '', $row['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['staff_id'] = $row['id'];
        redirect(BASE . '/staff/index.php');
    }
    flash('Wrong username or password.');
    redirect(BASE . '/staff/login.php');
}
page_start('Staff sign in'); ?>
<h1>Staff sign in</h1>
<form method="post"><?= csrf_field() ?>
  <label for="username">Username</label><input id="username" name="username" required>
  <label for="password">Password</label><input id="password" name="password" type="password" required>
  <p><button type="submit">Sign in</button></p>
</form>
<?php page_end();


## my name is zakaria abudu
