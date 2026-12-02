<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('client');

$stmt = $pdo->prepare(
    "SELECT b.booking_id, b.booking_date, b.booking_time, b.status,
            h.stylist_name, fn_booking_total(b.booking_id) AS total
     FROM booking b
     JOIN hair_stylists h ON b.stylist_id = h.stylist_id
     WHERE b.client_id = ? AND b.booking_date >= CURDATE()
     ORDER BY b.booking_date, b.booking_time"
);
$stmt->execute([$_SESSION['client_id']]);
$upcoming = $stmt->fetchAll();

try {
    $newMessages = (int)scalar($pdo, 'SELECT COUNT(*) FROM notification WHERE user_id = ? AND is_read = 0', [$_SESSION['user_id']]);
} catch (PDOException $ex) {
    $newMessages = 0;   // the notification table does not exist yet
}

$pageTitle = 'My dashboard';
require __DIR__ . '/../includes/header.php';
?>
<p class="kicker">Your book</p>
<h1>Welcome, <?= e($_SESSION['full_name']) ?></h1>
<?php if ($newMessages > 0): ?>
    <div class="alert success">You have <?= $newMessages ?> new notification<?= $newMessages > 1 ? 's' : '' ?>. <a href="<?= BASE_URL ?>/client/notifications.php">Read now</a></div>
<?php endif; ?>
<p><a class="btn" href="<?= BASE_URL ?>/client/book.php">Book an appointment</a> <a class="btn secondary" href="<?= BASE_URL ?>/client/bookings.php">All my bookings</a></p>
<div class="card">
    <h2>My upcoming appointments</h2>
    <?php if (!$upcoming): ?>
        <p>You have no upcoming appointments.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <tr><th>Date</th><th>Time</th><th>Stylist</th><th>Status</th><th>Total (₱)</th></tr>
            <?php foreach ($upcoming as $row): ?>
                <tr>
                    <td><?= e($row['booking_date']) ?></td>
                    <td><?= e(hm($row['booking_time'])) ?></td>
                    <td><?= e($row['stylist_name']) ?></td>
                    <td><?= e($row['status']) ?></td>
                    <td><?= number_format((float)$row['total'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </table></div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
