<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_role('admin', 'staff');

// ---- Date range (defaults to the current month) ----
$from = trim($_GET['from'] ?? date('Y-m-01'));
$to   = trim($_GET['to'] ?? date('Y-m-t'));
if (!valid_date($from)) { $from = date('Y-m-01'); }
if (!valid_date($to))   { $to = date('Y-m-t'); }
if ($from > $to) { [$from, $to] = [$to, $from]; }

// Run a SELECT with parameters and return all rows
function fetch_rows(PDO $pdo, string $sql, array $params): array
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

$reports = [
    // 1. Stored procedure
    'sales' => [
        'title' => 'Daily sales',
        'desc'  => 'Cash received per day. Uses the stored procedure sp_sales_report.',
        'cols'  => ['sale_date' => 'Date', 'transactions' => 'Payments', 'total_sales' => 'Total sales (₱)'],
        'money' => ['total_sales'],
        'sum'   => ['transactions', 'total_sales'],
        'run'   => function () use ($pdo, $from, $to) {
            $stmt = $pdo->prepare('CALL sp_sales_report(?, ?)');
            $stmt->execute([$from, $to]);
            $rows = $stmt->fetchAll();
            $stmt->closeCursor();
            return $rows;
        },
    ],
    // 2. LEFT JOIN + GROUP BY + aggregate functions
    'stylists' => [
        'title' => 'Bookings per stylist',
        'desc'  => 'Workload and revenue of each stylist. Uses LEFT JOIN, GROUP BY and the function fn_booking_total.',
        'cols'  => ['stylist_name' => 'Stylist', 'total_bookings' => 'Bookings', 'completed' => 'Completed',
                    'cancelled' => 'Cancelled', 'revenue' => 'Revenue from completed (₱)'],
        'money' => ['revenue'],
        'sum'   => ['total_bookings', 'completed', 'cancelled', 'revenue'],
        'run'   => function () use ($pdo, $from, $to) {
            return fetch_rows($pdo,
                "SELECT h.stylist_name,
                        COUNT(b.booking_id) AS total_bookings,
                        COALESCE(SUM(b.status = 'Completed'), 0) AS completed,
                        COALESCE(SUM(b.status = 'Cancelled'), 0) AS cancelled,
                        COALESCE(SUM(CASE WHEN b.status = 'Completed' THEN fn_booking_total(b.booking_id) ELSE 0 END), 0) AS revenue
                 FROM hair_stylists h
                 LEFT JOIN booking b ON b.stylist_id = h.stylist_id AND b.booking_date BETWEEN ? AND ?
                 GROUP BY h.stylist_id, h.stylist_name
                 ORDER BY total_bookings DESC, h.stylist_name", [$from, $to]);
        },
    ],
    // 3. Subquery in FROM (derived table)
    'services' => [
        'title' => 'Popular services',
        'desc'  => 'How often each service was booked (cancelled bookings excluded). Uses a subquery in FROM.',
        'cols'  => ['service_name' => 'Service', 'service_type' => 'Type', 'times_booked' => 'Times booked', 'booked_value' => 'Booked value (₱)'],
        'money' => ['booked_value'],
        'sum'   => ['times_booked', 'booked_value'],
        'run'   => function () use ($pdo, $from, $to) {
            return fetch_rows($pdo,
                "SELECT s.service_name, s.service_type,
                        COUNT(x.booking_detail_id) AS times_booked,
                        COALESCE(SUM(x.price_at_booking), 0) AS booked_value
                 FROM services s
                 LEFT JOIN (
                     SELECT bd.booking_detail_id, bd.service_id, bd.price_at_booking
                     FROM booking_details bd
                     JOIN booking b ON b.booking_id = bd.booking_id
                     WHERE b.status <> 'Cancelled' AND b.booking_date BETWEEN ? AND ?
                 ) x ON x.service_id = s.service_id
                 GROUP BY s.service_id, s.service_name, s.service_type
                 ORDER BY times_booked DESC, booked_value DESC", [$from, $to]);
        },
    ],
    // 4. Subquery in HAVING
    'clients' => [
        'title' => 'Top clients',
        'desc'  => 'Clients who paid more than the average payment. Uses a subquery in HAVING.',
        'cols'  => ['full_name' => 'Client', 'visits' => 'Paid visits', 'total_spent' => 'Total spent (₱)'],
        'money' => ['total_spent'],
        'sum'   => [],
        'run'   => function () use ($pdo, $from, $to) {
            return fetch_rows($pdo,
                "SELECT u.full_name, COUNT(DISTINCT b.booking_id) AS visits, SUM(p.payment_amount) AS total_spent
                 FROM client c
                 JOIN users u ON u.user_id = c.user_id
                 JOIN booking b ON b.client_id = c.client_id
                 JOIN payment p ON p.booking_id = b.booking_id AND p.payment_status = 'Paid'
                 WHERE p.payment_date >= ? AND p.payment_date < DATE_ADD(?, INTERVAL 1 DAY)
                 GROUP BY c.client_id, u.full_name
                 HAVING SUM(p.payment_amount) > (SELECT AVG(payment_amount) FROM payment WHERE payment_status = 'Paid')
                 ORDER BY total_spent DESC", [$from, $to]);
        },
    ],
    // 5. UNION
    'activity' => [
        'title' => 'Activity log',
        'desc'  => 'Bookings created and payments received in one timeline. Uses UNION.',
        'cols'  => ['event_time' => 'When', 'event' => 'Event', 'details' => 'Details'],
        'money' => [],
        'sum'   => [],
        'run'   => function () use ($pdo, $from, $to) {
            return fetch_rows($pdo,
                "SELECT * FROM (
                     SELECT b.created_at AS event_time, 'Booking created' AS event,
                            CONCAT('Booking for ', u.full_name, ' on ', DATE_FORMAT(b.booking_date, '%b %e, %Y')) AS details
                     FROM booking b
                     JOIN client c ON c.client_id = b.client_id
                     JOIN users u ON u.user_id = c.user_id
                     UNION
                     SELECT p.payment_date, 'Payment received',
                            CONCAT('PHP ', FORMAT(p.payment_amount, 2), ' from ', pu.full_name)
                     FROM payment p
                     JOIN booking pb ON pb.booking_id = p.booking_id
                     JOIN client pc ON pc.client_id = pb.client_id
                     JOIN users pu ON pu.user_id = pc.user_id
                     WHERE p.payment_status = 'Paid' AND p.payment_date IS NOT NULL
                 ) e
                 WHERE DATE(e.event_time) BETWEEN ? AND ?
                 ORDER BY e.event_time DESC
                 LIMIT 100", [$from, $to]);
        },
    ],
];

$key = $_GET['report'] ?? 'sales';
if (!isset($reports[$key])) { $key = 'sales'; }
$report = $reports[$key];

$rows = [];
try {
    $rows = $report['run']();
} catch (PDOException $ex) {
    error_log('Report ' . $key . ': ' . $ex->getMessage());
    set_flash('error', 'The report could not be generated.');
}

$totals = [];
foreach ($report['sum'] as $col) {
    $totals[$col] = array_sum(array_column($rows, $col));
}

$pageTitle = $report['title'];
require __DIR__ . '/includes/header.php';
?>
<h1 class="no-print">Reports</h1>

<div class="tabs no-print">
    <?php foreach ($reports as $k => $r): ?>
        <a class="<?= $k === $key ? 'active' : '' ?>"
           href="?report=<?= e($k) ?>&amp;from=<?= e($from) ?>&amp;to=<?= e($to) ?>"><?= e($r['title']) ?></a>
    <?php endforeach; ?>
</div>

<form class="filters no-print" method="get">
    <input type="hidden" name="report" value="<?= e($key) ?>">
    <div><label for="from">From</label><input type="date" id="from" name="from" value="<?= e($from) ?>"></div>
    <div><label for="to">To</label><input type="date" id="to" name="to" value="<?= e($to) ?>"></div>
    <button class="btn" type="submit">Apply</button>
    <button class="btn secondary" type="button" onclick="window.print()">Print / Save as PDF</button>
</form>

<div class="card">
    <h2><?= e($report['title']) ?></h2>
    <p class="muted"><?= e($report['desc']) ?> Period: <?= e($from) ?> to <?= e($to) ?>.
       <span class="print-only">Printed <?= date('Y-m-d H:i') ?>.</span></p>
    <div class="table-wrap">
        <table>
            <tr><?php foreach ($report['cols'] as $label): ?><th><?= e($label) ?></th><?php endforeach; ?></tr>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <?php foreach ($report['cols'] as $col => $label): ?>
                        <td><?php
                            if (in_array($col, $report['money'], true)) {
                                echo number_format((float)$row[$col], 2);
                            } elseif ($col === 'event_time' && !empty($row[$col])) {
                                echo e(date('M j, Y g:i A', strtotime($row[$col])));
                            } else {
                                echo e($row[$col] ?? '');
                            } ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="<?= count($report['cols']) ?>">No data for this period.</td></tr>
            <?php elseif ($totals): ?>
                <tr style="font-weight:bold">
                    <?php $first = true; foreach ($report['cols'] as $col => $label): ?>
                        <td><?php
                            if ($first) { echo 'Total'; $first = false; }
                            elseif (isset($totals[$col])) {
                                echo in_array($col, $report['money'], true) ? number_format((float)$totals[$col], 2) : e($totals[$col]);
                            } ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endif; ?>
        </table>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
