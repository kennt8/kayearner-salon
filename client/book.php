<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('client');

$services = $pdo->query('SELECT service_id, service_name, service_type, service_amount, duration_minutes FROM services ORDER BY service_type, service_name')->fetchAll();
$stylists = $pdo->query('SELECT stylist_id, stylist_name FROM hair_stylists WHERE is_active = 1 ORDER BY stylist_name')->fetchAll();
$serviceMap = array_column($services, null, 'service_id');
$stylistIds = array_column($stylists, 'stylist_id');

$errors = [];
$form = [
    'stylist_id'   => (int)($_GET['stylist_id'] ?? 0),
    'booking_date' => trim($_GET['date'] ?? ''),
    'booking_time' => '',
    'services'     => isset($_GET['service_id']) ? [(int)$_GET['service_id']] : [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $form['stylist_id']   = (int)($_POST['stylist_id'] ?? 0);
    $form['booking_date'] = trim($_POST['booking_date'] ?? '');
    $form['booking_time'] = trim($_POST['booking_time'] ?? '');
    $form['services']     = array_values(array_unique(array_map('intval', (array)($_POST['services'] ?? []))));

    // ---- Validation ----
    if (!in_array($form['stylist_id'], $stylistIds)) {
        $errors[] = 'Choose a stylist.';
    }
    if (!valid_date($form['booking_date'])) {
        $errors[] = 'Choose a valid date.';
    } elseif ($form['booking_date'] < date('Y-m-d')) {
        $errors[] = 'The date cannot be in the past.';
    } elseif ($form['booking_date'] > date('Y-m-d', strtotime('+90 days'))) {
        $errors[] = 'You can book up to 90 days ahead.';
    }
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $form['booking_time'])) {
        $errors[] = 'Choose a valid time.';
    }
    if (!$form['services']) {
        $errors[] = 'Select at least one service.';
    }
    foreach ($form['services'] as $sid) {
        if (!isset($serviceMap[$sid])) { $errors[] = 'One of the selected services does not exist.'; break; }
    }

    // ---- Save: one transaction, many related operations ----
    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // Lock this stylist's row so two clients cannot book the same stylist at the same moment
            scalar($pdo, 'SELECT stylist_id FROM hair_stylists WHERE stylist_id = ? FOR UPDATE', [$form['stylist_id']]);

            $stmt = $pdo->prepare('INSERT INTO booking (client_id, stylist_id, booking_date, booking_time) VALUES (?, ?, ?, ?)');
            $stmt->execute([$_SESSION['client_id'], $form['stylist_id'], $form['booking_date'], $form['booking_time']]);
            $bookingId = (int)$pdo->lastInsertId();

            // The trigger checks working hours and overlaps on each insert, and sets the real price
            $stmt = $pdo->prepare('INSERT INTO booking_details (booking_id, service_id, price_at_booking) VALUES (?, ?, ?)');
            foreach ($form['services'] as $sid) {
                $stmt->execute([$bookingId, $sid, $serviceMap[$sid]['service_amount']]);
            }

            $pdo->commit();
            set_flash('success', 'Booking submitted! It is pending confirmation, and you will get a notification once staff approve it. Please pay in cash at the salon.');
            redirect('client/bookings.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();   // nothing is saved if any step failed
            }
            if ($ex->getCode() === '45000') {            // message raised by our triggers
                $errors[] = $ex->errorInfo[2];
            } elseif ($ex->getCode() === '23000') {      // unique rule: same stylist, date and time
                $errors[] = 'That time slot was just taken. Please choose another time.';
            } else {
                error_log('Booking failed: ' . $ex->getMessage());
                $errors[] = 'Something went wrong. Please try again.';
            }
        }
    }
}

$pageTitle = 'Book an appointment';
require __DIR__ . '/../includes/header.php';
?>
<p class="kicker">Private books</p>
<h1>Book an appointment</h1>
<div class="card">
    <?php if ($errors): ?>
        <ul class="errors"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>

        <label>Services</label>
        <div class="checklist">
            <?php foreach ($services as $s): ?>
                <label>
                    <input type="checkbox" class="svc" name="services[]" value="<?= (int)$s['service_id'] ?>"
                           data-price="<?= e($s['service_amount']) ?>" data-min="<?= (int)$s['duration_minutes'] ?>"
                           <?= in_array((int)$s['service_id'], $form['services'], true) ? 'checked' : '' ?>>
                    <?= e($s['service_name']) ?>
                    <span class="meta">₱<?= number_format((float)$s['service_amount'], 2) ?> &middot; <?= (int)$s['duration_minutes'] ?> min</span>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="summary" id="sum"></div>

        <div class="two-col">
            <div><label for="stylist_id">Stylist</label>
                <select id="stylist_id" name="stylist_id">
                    <option value="">Choose a stylist</option>
                    <?php foreach ($stylists as $st): ?>
                        <option value="<?= (int)$st['stylist_id'] ?>" <?= (int)$st['stylist_id'] === $form['stylist_id'] ? 'selected' : '' ?>><?= e($st['stylist_name']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div><label for="booking_date">Date</label>
                <input type="date" id="booking_date" name="booking_date" min="<?= date('Y-m-d') ?>" value="<?= e($form['booking_date']) ?>"></div>
            <div><label for="booking_time">Start time</label>
                <select id="booking_time" name="booking_time"><?= time_options('07:00', '21:00', 15, $form['booking_time'], 'Choose a time') ?></select></div>
        </div>
        <p class="muted">Not sure when? <a href="<?= BASE_URL ?>/availability.php">Check stylist availability</a>. Payment is in cash at the salon.</p>
        <button class="btn" type="submit">Submit booking</button>
    </form>
</div>
<script>
const boxes = document.querySelectorAll('.svc');
function updateSummary() {
    let price = 0, mins = 0;
    boxes.forEach(b => { if (b.checked) { price += parseFloat(b.dataset.price); mins += parseInt(b.dataset.min); } });
    document.getElementById('sum').textContent = mins ? 'Total: ₱' + price.toFixed(2) + ' · ' + mins + ' minutes' : '';
}
boxes.forEach(b => b.addEventListener('change', updateSummary));
updateSummary();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
