<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('client');

// ---- Cancel one of my own bookings (uses the stored procedure) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['booking_id'] ?? 0);
    try {
        // Make sure this booking belongs to the logged-in client
        if (scalar($pdo, 'SELECT COUNT(*) FROM booking WHERE booking_id = ? AND client_id = ?', [$id, $_SESSION['client_id']]) == 0) {
            throw new RuntimeException('Booking not found.');
        }
        $stmt = $pdo->prepare('CALL sp_cancel_booking(?)');
        $stmt->execute([$id]);
        $stmt->closeCursor();
        set_flash('success', 'Your booking was cancelled.');
    } catch (RuntimeException $ex) {
        set_flash('error', $ex->getMessage());
    } catch (PDOException $ex) {
        if ($ex->getCode() === '45000') {
            set_flash('error', $ex->errorInfo[2]);
        } else {
            error_log('Cancel booking: ' . $ex->getMessage());
            set_flash('error', 'Could not cancel the booking.');
        }
    }
    redirect('client/bookings.php');
}

// ---- Filters ----
$status  = $_GET['status'] ?? '';
$q       = trim($_GET['q'] ?? '');
$allowed = ['Pending', 'Confirmed', 'Completed', 'Cancelled'];

$sql = "SELECT b.booking_id, b.booking_date, b.booking_time, b.status, h.stylist_name,
               GROUP_CONCAT(s.service_name ORDER BY s.service_name SEPARATOR ', ') AS services,
               SUM(bd.price_at_booking) AS total
        FROM booking b
        JOIN hair_stylists h ON b.stylist_id = h.stylist_id
        JOIN booking_details bd ON b.booking_id = bd.booking_id
        JOIN services s ON bd.service_id = s.service_id
        WHERE b.client_id = ?";
$params = [$_SESSION['client_id']];
if (in_array($status, $allowed, true)) {
    $sql .= ' AND b.status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $sql .= ' AND (h.stylist_name LIKE ? OR s.service_name LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$sql .= ' GROUP BY b.booking_id, b.booking_date, b.booking_time, b.status, h.stylist_name
          ORDER BY b.booking_date DESC, b.booking_time DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$pageTitle = 'My bookings';
require __DIR__ . '/../includes/header.php';
?>
<p class="kicker">Your visits</p>
<h1>My bookings</h1>
<form class="filters" method="get">
    <div><label for="q">Search (stylist or service)</label>
        <input type="text" id="q" name="q" value="<?= e($q) ?>"></div>
    <div><label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All</option>
            <?php foreach ($allowed as $a): ?>
                <option <?= $a === $status ? 'selected' : '' ?>><?= e($a) ?></option>
            <?php endforeach; ?>
        </select></div>
    <button class="btn" type="submit">Filter</button>
    <a class="btn secondary" href="<?= BASE_URL ?>/client/book.php">New booking</a>
</form>

<div class="card table-wrap">
    <table>
        <tr><th>When</th><th>Stylist</th><th>Services</th><th>Total (₱)</th><th>Status</th><th></th></tr>
        <?php foreach ($bookings as $b): ?>
            <tr>
                <td class="when"><strong><?= e(date('M j, Y', strtotime($b['booking_date']))) ?></strong><span><?= hm($b['booking_time']) ?></span></td>
                <td><?= e($b['stylist_name']) ?></td>
                <td><?= e($b['services']) ?></td>
                <td><?= number_format((float)$b['total'], 2) ?></td>
                <td><?= status_badge($b['status']) ?></td>
                <td>
                    <?php if (in_array($b['status'], ['Pending', 'Confirmed'], true)): ?>
                        <form method="post" onsubmit="return confirm('Cancel this booking?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="booking_id" value="<?= (int)$b['booking_id'] ?>">
                            <button class="btn small danger" type="submit">Cancel</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$bookings): ?><tr><td colspan="6">No bookings found.</td></tr><?php endif; ?>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
