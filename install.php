<?php
require_once __DIR__ . '/config.php';
$message = '';
$count = (int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
if ($count > 0) {
    header('Location: login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username)) {
        $message = 'Username must be 3–60 characters and use letters, numbers, dot, underscore or hyphen.';
    } elseif (strlen($password) < 10) {
        $message = 'Choose a password with at least 10 characters.';
    } else {
        $stmt = db()->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
        flash('success', 'Administrator account created. Please log in.');
        header('Location: login.php');
        exit;
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Set up administrator</title><link rel="stylesheet" href="assets/style.css"></head>
<body class="auth-bg"><main class="auth-card"><div class="brand-mark">QR</div><h1>Set up administrator</h1><p class="muted">Create the first administrator account for your attendance system.</p>
<?php if ($message): ?><div class="alert error"><?=h($message)?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?=h(csrf_token())?>">
<label>Username</label><input name="username" required minlength="3" maxlength="60" autocomplete="username">
<label>Password (minimum 10 characters)</label><input type="password" name="password" required minlength="10" autocomplete="new-password">
<button class="btn primary full" type="submit">Create administrator</button></form>
<p class="small muted">After setup, sign in with the account you created. Delete or restrict access to install.php after setup.</p></main></body></html>
