<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$stylists = $pdo->query('SELECT stylist_id, stylist_name FROM hair_stylists WHERE is_active = 1 ORDER BY stylist_name')->fetchAll();
$ids = array_column($stylists, 'stylist_id');

$stylistId = (int)($_GET['stylist_id'] ?? 0);
if (!in_array($stylistId, $ids)) {
    $stylistId = (int)($ids[0] ?? 0);
}
$date = trim($_GET['date'] ?? date('Y-m-d'));
if (!valid_date($date)) {
    $date = date('Y-m-d');
}
$dayName = date('l', strtotime($date));

$weekly = $pdo->prepare('SELECT day_of_week, start_time, end_time FROM stylist_schedule WHERE stylist_id = ? ORDER BY day_of_week');
$weekly->execute([$stylistId]);
$weekly = $weekly->fetchAll();

$work = null;
foreach ($weekly as $w) {
    if ($w['day_of_week'] === $dayName) { $work = $w; }
}

$booked = $pdo->prepare(
    "SELECT b.booking_time,
            ADDTIME(b.booking_time, SEC_TO_TIME(fn_booking_duration(b.booking_id) * 60)) AS end_time
     FROM booking b
     WHERE b.stylist_id = ? AND b.booking_date = ? AND b.status <> 'Cancelled'
     ORDER BY b.booking_time"
);
$booked->execute([$stylistId, $date]);
$booked = $booked->fetchAll();

$pageTitle = 'Stylist availability';
require __DIR__ . '/includes/header.php';
?>
<h1>Stylist availability</h1>
<form class="filters" method="get">
    <div><label for="stylist_id">Stylist</label>
        <select id="stylist_id" name="stylist_id">
            <?php foreach ($stylists as $s): ?>
                <option value="<?= (int)$s['stylist_id'] ?>" <?= (int)$s['stylist_id'] === $stylistId ? 'selected' : '' ?>><?= e($s['stylist_name']) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div><label for="date">Date</label>
        <input type="date" id="date" name="date" value="<?= e($date) ?>"></div>
    <button class="btn" type="submit">Check</button>
</form>

<div class="two-col">
    <div class="card">
        <h2><?= e($dayName) ?>, <?= e($date) ?></h2>
        <?php if (!$work): ?>
            <p class="muted">This stylist does not work on <?= e($dayName) ?>.</p>
        <?php else: ?>
            <p>Working hours: <strong><?= hm($work['start_time']) ?> – <?= hm($work['end_time']) ?></strong></p>
            <p><strong>Already booked:</strong></p>
            <?php if (!$booked): ?>
                <span class="slot free">Fully open</span>
            <?php else: foreach ($booked as $b): ?>
                <span class="slot"><?= hm($b['booking_time']) ?> – <?= hm($b['end_time']) ?></span>
            <?php endforeach; endif; ?>
            <p class="muted">Any time inside working hours that is not booked is free.</p>
            <?php if (($_SESSION['role'] ?? '') === 'client'): ?>
                <a class="btn" href="<?= BASE_URL ?>/client/book.php?stylist_id=<?= $stylistId ?>&amp;date=<?= e($date) ?>">Book this stylist</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <div class="card">
        <h2>Weekly schedule</h2>
        <?php if (!$weekly): ?>
            <p class="muted">No schedule set yet.</p>
        <?php else: ?>
            <table>
                <?php foreach ($weekly as $w): ?>
                    <tr><td><?= e($w['day_of_week']) ?></td><td><?= hm($w['start_time']) ?> – <?= hm($w['end_time']) ?></td></tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
