<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'staff');

$stmt = $pdo->query(
    "SELECT b.booking_id, b.booking_time, b.status, u.full_name AS client_name,
            h.stylist_name, fn_booking_total(b.booking_id) AS total
     FROM booking b
     JOIN client c ON b.client_id = c.client_id
     JOIN users u ON c.user_id = u.user_id
     JOIN hair_stylists h ON b.stylist_id = h.stylist_id
     WHERE b.booking_date = CURDATE()
     ORDER BY b.booking_time"
);
$today = $stmt->fetchAll();
$pending = scalar($pdo, "SELECT COUNT(*) FROM booking WHERE status = 'Pending'");

$pageTitle = 'Staff dashboard';
require __DIR__ . '/../includes/header.php';
?>
<p class="kicker">The floor</p>
<h1>Staff dashboard</h1>
<p><a class="btn" href="<?= BASE_URL ?>/staff/bookings.php">Manage bookings</a> <a class="btn secondary" href="<?= BASE_URL ?>/reports.php">Reports</a></p>
<div class="stats">
    <div class="stat"><div class="num"><?= count($today) ?></div><div>Bookings today</div></div>
    <div class="stat"><div class="num"><?= e($pending) ?></div><div>Pending bookings</div></div>
</div>
<div class="card">
    <h2>Today's appointments</h2>
    <?php if (!$today): ?>
        <p>No appointments today.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <tr><th>Time</th><th>Client</th><th>Stylist</th><th>Status</th><th>Total (₱)</th></tr>
            <?php foreach ($today as $row): ?>
                <tr>
                    <td><?= e(hm($row['booking_time'])) ?></td>
                    <td><?= e($row['client_name']) ?></td>
                    <td><?= e($row['stylist_name']) ?></td>
                    <td><?= e($row['status']) ?></td>
                    <td><?= number_format((float)$row['total'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </table></div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
