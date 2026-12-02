<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'staff');
require_once __DIR__ . '/../includes/notify.php';

// Describes a booking for messages without showing its number, e.g. "Joy Villanueva, Oct 20 at 10:00 AM"
function booking_label(PDO $pdo, int $id): string
{
    $stmt = $pdo->prepare(
        'SELECT u.full_name, b.booking_date, b.booking_time
         FROM booking b
         JOIN client c ON c.client_id = b.client_id
         JOIN users u ON u.user_id = c.user_id
         WHERE b.booking_id = ?'
    );
    $stmt->execute([$id]);
    $r = $stmt->fetch();
    return $r ? $r['full_name'] . ', ' . date('M j', strtotime($r['booking_date'])) . ' at ' . hm($r['booking_time']) : 'this client';
}

// ---- Actions: confirm / cancel / receive cash payment ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['booking_id'] ?? 0);
    $label  = booking_label($pdo, $id);
    try {
        if ($action === 'confirm') {
            $stmt = $pdo->prepare("UPDATE booking SET status = 'Confirmed', staff_id = ? WHERE booking_id = ? AND status = 'Pending'");
            $stmt->execute([$_SESSION['staff_id'] ?? null, $id]);
            if ($stmt->rowCount() === 0) {
                throw new RuntimeException('Only pending bookings can be confirmed.');
            }
            // The database trigger has already written the in-app message; now send email / text if switched on
            set_flash('success', 'Booking for ' . $label . ' confirmed. ' . deliver_booking_notification($pdo, $id));
        } elseif ($action === 'cancel') {
            $stmt = $pdo->prepare('CALL sp_cancel_booking(?)');
            $stmt->execute([$id]);
            $stmt->closeCursor();
            set_flash('success', 'Booking for ' . $label . ' cancelled.');
        } elseif ($action === 'pay') {
            if (empty($_SESSION['staff_id'])) {
                throw new RuntimeException('Only staff accounts can receive payments.');
            }
            $stmt = $pdo->prepare('CALL sp_record_payment(?, ?)');
            $stmt->execute([$id, $_SESSION['staff_id']]);
            $row = $stmt->fetch();
            $stmt->closeCursor();
            set_flash('success', 'Cash payment of ₱' . number_format((float)($row['amount_paid'] ?? 0), 2) . ' received from ' . $label . '.');
        }
    } catch (RuntimeException $ex) {
        set_flash('error', $ex->getMessage());
    } catch (PDOException $ex) {
        if ($ex->getCode() === '45000') {
            set_flash('error', $ex->errorInfo[2]);
        } else {
            error_log('Booking action: ' . $ex->getMessage());
            set_flash('error', 'Something went wrong. Please try again.');
        }
    }
    redirect('staff/bookings.php');
}

// ---- Search and filters ----
$q       = trim($_GET['q'] ?? '');
$status  = $_GET['status'] ?? '';
$date    = trim($_GET['date'] ?? '');
$allowed = ['Pending', 'Confirmed', 'Completed', 'Cancelled'];

$sql = "SELECT b.booking_id, b.booking_date, b.booking_time, b.status,
               u.full_name AS client_name, h.stylist_name,
               GROUP_CONCAT(s.service_name ORDER BY s.service_name SEPARATOR ', ') AS services,
               SUM(bd.price_at_booking) AS total, p.payment_status
        FROM booking b
        JOIN client c ON b.client_id = c.client_id
        JOIN users u ON c.user_id = u.user_id
        JOIN hair_stylists h ON b.stylist_id = h.stylist_id
        JOIN booking_details bd ON b.booking_id = bd.booking_id
        JOIN services s ON bd.service_id = s.service_id
        LEFT JOIN payment p ON p.booking_id = b.booking_id
        WHERE 1=1";
$params = [];
if ($q !== '') {
    $sql .= ' AND (u.full_name LIKE ? OR h.stylist_name LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if (in_array($status, $allowed, true)) {
    $sql .= ' AND b.status = ?';
    $params[] = $status;
}
if ($date !== '' && valid_date($date)) {
    $sql .= ' AND b.booking_date = ?';
    $params[] = $date;
}
$sql .= ' GROUP BY b.booking_id, b.booking_date, b.booking_time, b.status, u.full_name, h.stylist_name, p.payment_status
          ORDER BY b.booking_date DESC, b.booking_time DESC
          LIMIT 200';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

function action_form(int $id, string $action, string $label, string $class, string $confirm = ''): string
{
    $onsubmit = $confirm ? ' onsubmit="return confirm(\'' . e($confirm) . '\');"' : '';
    return '<form method="post"' . $onsubmit . '>' . csrf_field()
        . '<input type="hidden" name="action" value="' . e($action) . '">'
        . '<input type="hidden" name="booking_id" value="' . $id . '">'
        . '<button class="btn small ' . e($class) . '" type="submit">' . e($label) . '</button></form>';
}

$pageTitle = 'Manage bookings';
require __DIR__ . '/../includes/header.php';
?>
<h1>Bookings</h1>
<form class="filters" method="get">
    <div><label for="q">Search (client or stylist)</label>
        <input type="text" id="q" name="q" value="<?= e($q) ?>"></div>
    <div><label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All</option>
            <?php foreach ($allowed as $a): ?>
                <option <?= $a === $status ? 'selected' : '' ?>><?= e($a) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div><label for="date">Date</label>
        <input type="date" id="date" name="date" value="<?= e($date) ?>"></div>
    <button class="btn" type="submit">Filter</button>
    <a class="btn secondary" href="<?= BASE_URL ?>/staff/bookings.php">Reset</a>
</form>

<div class="card table-wrap">
    <table>
        <tr><th>When</th><th>Client</th><th>Stylist</th><th>Services</th><th>Total (₱)</th><th>Status</th><th>Actions</th></tr>
        <?php foreach ($bookings as $b): $id = (int)$b['booking_id']; ?>
            <tr>
                <td class="when"><strong><?= e(date('M j, Y', strtotime($b['booking_date']))) ?></strong><span><?= hm($b['booking_time']) ?></span></td>
                <td><?= e($b['client_name']) ?></td>
                <td><?= e($b['stylist_name']) ?></td>
                <td><?= e($b['services']) ?></td>
                <td><?= number_format((float)$b['total'], 2) ?></td>
                <td class="stack"><?= status_badge($b['status']) ?><?= status_badge($b['payment_status'] ?? 'Unpaid') ?></td>
                <td class="actions">
                    <?php if ($b['status'] === 'Pending'): ?>
                        <?= action_form($id, 'confirm', 'Confirm', 'secondary') ?>
                    <?php endif; ?>
                    <?php if (in_array($b['status'], ['Pending', 'Confirmed'], true) && $b['payment_status'] === null): ?>
                        <?= action_form($id, 'pay', 'Receive cash', 'success', 'Receive cash payment for this booking?') ?>
                    <?php endif; ?>
                    <?php if (in_array($b['status'], ['Pending', 'Confirmed'], true)): ?>
                        <?= action_form($id, 'cancel', 'Cancel', 'danger', 'Cancel this booking?') ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$bookings): ?><tr><td colspan="7">No bookings found.</td></tr><?php endif; ?>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
