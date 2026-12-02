<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$stylistId = (int)($_GET['stylist_id'] ?? $_POST['stylist_id'] ?? 0);
$stmt = $pdo->prepare('SELECT stylist_id, stylist_name FROM hair_stylists WHERE stylist_id = ?');
$stmt->execute([$stylistId]);
$stylist = $stmt->fetch();
if (!$stylist) {
    set_flash('error', 'Stylist not found.');
    redirect('admin/stylists.php');
}

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$timeRx = '/^([01]\d|2[0-3]):[0-5]\d$/';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM stylist_schedule WHERE schedule_id = ? AND stylist_id = ?');
        $stmt->execute([(int)($_POST['schedule_id'] ?? 0), $stylistId]);
        set_flash('success', 'Schedule row removed.');
        redirect('admin/schedule.php?stylist_id=' . $stylistId);
    }

    $day   = $_POST['day_of_week'] ?? '';
    $start = trim($_POST['start_time'] ?? '');
    $end   = trim($_POST['end_time'] ?? '');

    if (!in_array($day, $days, true)) { $errors[] = 'Choose a valid day.'; }
    if (!preg_match($timeRx, $start) || !preg_match($timeRx, $end)) {
        $errors[] = 'Enter valid start and end times.';
    } elseif ($end <= $start) {
        $errors[] = 'End time must be later than start time.';
    }

    if (!$errors) {
        try {
            // One row per stylist per day: insert, or update if the day already exists
            $stmt = $pdo->prepare(
                'INSERT INTO stylist_schedule (stylist_id, day_of_week, start_time, end_time)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE start_time = VALUES(start_time), end_time = VALUES(end_time)'
            );
            $stmt->execute([$stylistId, $day, $start, $end]);
            set_flash('success', "Hours saved for $day.");
            redirect('admin/schedule.php?stylist_id=' . $stylistId);
        } catch (PDOException $ex) {
            error_log('Save schedule: ' . $ex->getMessage());
            $errors[] = 'Something went wrong. Please try again.';
        }
    }
}

$stmt = $pdo->prepare('SELECT schedule_id, day_of_week, start_time, end_time FROM stylist_schedule WHERE stylist_id = ? ORDER BY day_of_week');
$stmt->execute([$stylistId]);
$rows = $stmt->fetchAll();

$pageTitle = 'Stylist schedule';
require __DIR__ . '/../includes/header.php';
?>
<h1>Schedule: <?= e($stylist['stylist_name']) ?></h1>
<p><a href="<?= BASE_URL ?>/admin/stylists.php">&larr; Back to stylists</a></p>

<div class="card">
    <h2>Set working hours for a day</h2>
    <?php if ($errors): ?>
        <ul class="errors"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="stylist_id" value="<?= $stylistId ?>">
        <div class="two-col">
            <div><label for="day_of_week">Day</label>
                <select id="day_of_week" name="day_of_week">
                    <?php foreach ($days as $d): ?><option><?= e($d) ?></option><?php endforeach; ?>
                </select></div>
            <div><label for="start_time">Start</label>
                <select id="start_time" name="start_time"><?= time_options('06:00', '22:00', 15, $_POST['start_time'] ?? '09:00') ?></select></div>
            <div><label for="end_time">End</label>
                <select id="end_time" name="end_time"><?= time_options('06:00', '22:00', 15, $_POST['end_time'] ?? '18:00') ?></select></div>
        </div>
        <button class="btn" type="submit">Save hours</button>
    </form>
</div>

<div class="card table-wrap">
    <table>
        <tr><th>Day</th><th>Start</th><th>End</th><th></th></tr>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['day_of_week']) ?></td>
                <td><?= hm($r['start_time']) ?></td>
                <td><?= hm($r['end_time']) ?></td>
                <td>
                    <form method="post" onsubmit="return confirm('Remove this day?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="stylist_id" value="<?= $stylistId ?>">
                        <input type="hidden" name="schedule_id" value="<?= (int)$r['schedule_id'] ?>">
                        <button class="btn small danger" type="submit">Remove</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="4">No working days set.</td></tr><?php endif; ?>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
