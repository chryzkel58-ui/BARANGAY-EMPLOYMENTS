<?php
session_start();
require_once __DIR__ . '/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';
$values = [
    'fullname' => '',
    'age' => '',
    'gender' => '',
    'address' => '',
    'contact' => '',
    'email' => '',
    'education' => '',
    'skills' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $field => $value) {
        $values[$field] = trim((string) ($_POST[$field] ?? $value));
    }

    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Your form session expired. Please try again.';
    } elseif ($values['fullname'] === '') {
        $error = 'Full name is required.';
    } elseif ($values['age'] !== '' && filter_var($values['age'], FILTER_VALIDATE_INT) === false) {
        $error = 'Age must be a whole number.';
    } elseif ($values['age'] !== '' && (int) $values['age'] < 1) {
        $error = 'Age must be greater than zero.';
    } elseif ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } else {
        try {
            $statement = db()->prepare(
                'INSERT INTO applicants (fullname, age, gender, address, contact, email, education, skills)
                 VALUES (:fullname, :age, :gender, :address, :contact, :email, :education, :skills)'
            );
            $statement->execute([
                'fullname' => $values['fullname'],
                'age' => $values['age'] === '' ? null : (int) $values['age'],
                'gender' => $values['gender'] ?: null,
                'address' => $values['address'] ?: null,
                'contact' => $values['contact'] ?: null,
                'email' => $values['email'] ?: null,
                'education' => $values['education'] ?: null,
                'skills' => $values['skills'] ?: null,
            ]);

            $success = 'Registration submitted successfully.';
            foreach ($values as $field => $value) {
                $values[$field] = '';
            }
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = 'Registration could not be saved. Please try again later.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Applicant Registration</title>
</head>
<body>
    <main>
        <h1>Applicant Registration</h1>
        <?php if ($error !== ''): ?><p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <?php if ($success !== ''): ?><p role="status"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <label>Full name <input name="fullname" required maxlength="150" value="<?= htmlspecialchars($values['fullname'], ENT_QUOTES, 'UTF-8') ?>"></label><br>
            <label>Age <input type="number" name="age" min="1" value="<?= htmlspecialchars($values['age'], ENT_QUOTES, 'UTF-8') ?>"></label><br>
            <label>Gender <input name="gender" maxlength="20" value="<?= htmlspecialchars($values['gender'], ENT_QUOTES, 'UTF-8') ?>"></label><br>
            <label>Address <input name="address" maxlength="255" value="<?= htmlspecialchars($values['address'], ENT_QUOTES, 'UTF-8') ?>"></label><br>
            <label>Contact <input name="contact" maxlength="20" value="<?= htmlspecialchars($values['contact'], ENT_QUOTES, 'UTF-8') ?>"></label><br>
            <label>Email <input type="email" name="email" maxlength="100" value="<?= htmlspecialchars($values['email'], ENT_QUOTES, 'UTF-8') ?>"></label><br>
            <label>Education <input name="education" maxlength="100" value="<?= htmlspecialchars($values['education'], ENT_QUOTES, 'UTF-8') ?>"></label><br>
            <label>Skills <textarea name="skills"><?= htmlspecialchars($values['skills'], ENT_QUOTES, 'UTF-8') ?></textarea></label><br>
            <button type="submit">Register</button>
        </form>
    </main>
</body>
</html>
