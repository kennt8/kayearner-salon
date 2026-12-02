<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$stats = [
    'Users'            => scalar($pdo, 'SELECT COUNT(*) FROM users'),
    'Clients'          => scalar($pdo, 'SELECT COUNT(*) FROM client'),
    'Staff'            => scalar($pdo, 'SELECT COUNT(*) FROM staff'),
    'Stylists'         => scalar($pdo, 'SELECT COUNT(*) FROM hair_stylists'),
    'Services'         => scalar($pdo, 'SELECT COUNT(*) FROM services'),
    'Pending bookings' => scalar($pdo, "SELECT COUNT(*) FROM booking WHERE status = 'Pending'"),
    'Total sales (₱)'  => number_format((float)scalar($pdo, "SELECT COALESCE(SUM(payment_amount),0) FROM payment WHERE payment_status = 'Paid'"), 2),
];

$pageTitle = 'Admin dashboard';
require __DIR__ . '/../includes/header.php';
?>
<p class="kicker">House desk</p>
<h1>Admin dashboard</h1>
<div class="stats">
    <?php foreach ($stats as $label => $value): ?>
        <div class="stat"><div class="num"><?= e($value) ?></div><div><?= e($label) ?></div></div>
    <?php endforeach; ?>
</div>
<div class="card">
    <h2>Quick links</h2>
    <a class="btn secondary" href="<?= BASE_URL ?>/staff/bookings.php">Bookings</a>
    <a class="btn secondary" href="<?= BASE_URL ?>/admin/services.php">Manage services</a>
    <a class="btn secondary" href="<?= BASE_URL ?>/admin/stylists.php">Manage stylists</a>
    <a class="btn secondary" href="<?= BASE_URL ?>/admin/users.php">Manage users</a>
    <a class="btn secondary" href="<?= BASE_URL ?>/reports.php">Reports</a>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
