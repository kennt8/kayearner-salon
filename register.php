<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
$old = ['full_name' => '', 'email' => '', 'contact_number' => '', 'client_address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $old['full_name']      = trim($_POST['full_name'] ?? '');
    $old['email']          = trim($_POST['email'] ?? '');
    $old['contact_number'] = trim($_POST['contact_number'] ?? '');
    $old['client_address'] = trim($_POST['client_address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // ---- Validation ----
    if (strlen($old['full_name']) < 2 || strlen($old['full_name']) > 100) {
        $errors[] = 'Full name must be 2 to 100 characters.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 100) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!preg_match('/^09\d{9}$/', $old['contact_number'])) {
        $errors[] = 'Contact number must look like 09123456789.';
    }
    if (strlen($old['client_address']) > 255) {
        $errors[] = 'Address is too long (255 characters max).';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if (!$errors && scalar($pdo, 'SELECT COUNT(*) FROM users WHERE email = ?', [$old['email']]) > 0) {
        $errors[] = 'That email is already registered.';
    }

    // ---- Save: two inserts in one transaction ----
    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, 'client')"
            );
            $stmt->execute([$old['full_name'], $old['email'], password_hash($password, PASSWORD_DEFAULT)]);
            $userId = $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                'INSERT INTO client (user_id, client_address, contact_number) VALUES (?, ?, ?)'
            );
            $stmt->execute([$userId, $old['client_address'] ?: null, $old['contact_number']]);

            $pdo->commit();
            set_flash('success', 'Account created! You can log in now.');
            redirect('login.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Register failed: ' . $ex->getMessage());
            $errors[] = 'Something went wrong. Please try again.';
        }
    }
}

$pageTitle = 'Sign up';
require __DIR__ . '/includes/header.php';
?>
<div class="auth">
    <div class="auth-art" style="background-image:url('<?= BASE_URL ?>/assets/images/treatment.jpg')">
        <img class="auth-logo" src="<?= BASE_URL ?>/assets/images/logo.png" alt="Kayearner salon logo">
        <h2>Join the house</h2>
        <p>Open an account to reserve appointments and keep your visits in one quiet place.</p>
    </div>
    <div class="auth-form">
    <h1>Create an account</h1>
    <p class="sub">It takes about a minute.</p>
    <?php if ($errors): ?>
        <ul class="errors"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <label for="full_name">Full name</label>
        <input type="text" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required>

        <label for="contact_number">Contact number</label>
        <input type="tel" id="contact_number" name="contact_number" placeholder="09123456789" value="<?= e($old['contact_number']) ?>" required>

        <label for="client_address">Address (optional)</label>
        <input type="text" id="client_address" name="client_address" value="<?= e($old['client_address']) ?>">

        <label for="password">Password (8+ characters)</label>
        <input type="password" id="password" name="password" required>

        <label for="confirm_password">Confirm password</label>
        <input type="password" id="confirm_password" name="confirm_password" required>

        <button class="btn" type="submit">Sign up</button>
    </form>
    <p>Already have an account? <a href="<?= BASE_URL ?>/login.php">Log in</a></p>
</div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
