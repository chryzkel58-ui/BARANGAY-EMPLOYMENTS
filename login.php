<?php
session_start();
require_once __DIR__ . '/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$loggedIn = !empty($_SESSION['admin_id']);
$error = '';
$username = '';

if (!$loggedIn && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Your form session expired. Please try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Enter your username and password.';
    } else {
        try {
            $statement = db()->prepare('SELECT id, password FROM admin WHERE username = :username LIMIT 1');
            $statement->execute(['username' => $username]);
            $admin = $statement->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_username'] = $username;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: login.php');
                exit;
            }
            $error = 'Invalid username or password.';
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = 'Login is unavailable. Please try again later.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login</title>
</head>
<body>
    <main>
        <h1>Admin Login</h1>
        <?php if ($loggedIn): ?>
            <p role="status">Logged in as <?= htmlspecialchars((string) $_SESSION['admin_username'], ENT_QUOTES, 'UTF-8') ?>.</p>
        <?php else: ?>
            <?php if ($error !== ''): ?><p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <label>Username <input name="username" required autocomplete="username" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"></label><br>
                <label>Password <input type="password" name="password" required autocomplete="current-password"></label><br>
                <button type="submit">Log in</button>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>
