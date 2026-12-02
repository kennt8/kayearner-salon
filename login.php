<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Enter your email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT user_id, full_name, password_hash, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // One generic message so attackers cannot tell which part was wrong
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Invalid email or password.';
        } else {
            session_regenerate_id(true);   // prevents session fixation
            $_SESSION['user_id']   = (int)$user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];

            // Remember the profile id for this role (used for bookings and payments later)
            if ($user['role'] === 'client') {
                $_SESSION['client_id'] = (int)scalar($pdo, 'SELECT client_id FROM client WHERE user_id = ?', [$user['user_id']]);
            } elseif ($user['role'] === 'staff') {
                $_SESSION['staff_id'] = (int)scalar($pdo, 'SELECT staff_id FROM staff WHERE user_id = ?', [$user['user_id']]);
            }

            redirect('dashboard.php');
        }
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<div class="auth">
    <div class="auth-art" style="background-image:url('<?= BASE_URL ?>/assets/images/auth.jpg')">
        <img class="auth-logo" src="<?= BASE_URL ?>/assets/images/logo.png" alt="Kayearner salon logo">
        <h2>Welcome back</h2>
        <p>See upcoming visits, reserve a chair, or check when your stylist is free.</p>
    </div>
    <div class="auth-form">
    <h1>Log in</h1>
    <p class="sub">Use the email and password you signed up with.</p>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <button class="btn" type="submit">Log in</button>
    </form>
    <p>No account yet? <a href="<?= BASE_URL ?>/register.php">Sign up</a></p>
</div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
