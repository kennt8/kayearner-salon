<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('client');

$stmt = $pdo->prepare(
    'SELECT notification_id, booking_id, message, is_read, created_at
     FROM notification
     WHERE user_id = ?
     ORDER BY created_at DESC, notification_id DESC
     LIMIT 50'
);
$stmt->execute([$_SESSION['user_id']]);
$items = $stmt->fetchAll();

// Opening this page counts as reading everything (the "New" tags below still show what was new)
$pdo->prepare('UPDATE notification SET is_read = 1 WHERE user_id = ? AND is_read = 0')
    ->execute([$_SESSION['user_id']]);
$unread = 0;

$pageTitle = 'Notifications';
require __DIR__ . '/../includes/header.php';
?>
<p class="kicker">Messages from the salon</p>
<h1>Notifications</h1>

<?php if (!$items): ?>
    <div class="card"><p>No notifications yet. You will get a message here when staff approve one of your appointments.</p></div>
<?php else: ?>
    <?php foreach ($items as $n): ?>
        <div class="card notif<?= $n['is_read'] ? '' : ' notif-new' ?>">
            <div class="notif-top">
                <span class="muted"><?= e(date('M j, Y g:i A', strtotime($n['created_at']))) ?></span>
                <?php if (!$n['is_read']): ?><span class="badge confirmed">New</span><?php endif; ?>
            </div>
            <p class="notif-msg"><?= e($n['message']) ?></p>
            <?php if ($n['booking_id']): ?>
                <a class="btn small secondary" href="<?= BASE_URL ?>/client/bookings.php">View my bookings</a>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
