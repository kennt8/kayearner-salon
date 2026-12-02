<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$errors = [];
$form = ['stylist_id' => 0, 'stylist_name' => '', 'is_active' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        try {
            $stmt = $pdo->prepare('DELETE FROM hair_stylists WHERE stylist_id = ?');
            $stmt->execute([(int)($_POST['stylist_id'] ?? 0)]);
            set_flash('success', 'Stylist deleted.');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                set_flash('error', 'Cannot delete: this stylist has bookings. Mark the stylist as inactive instead.');
            } else {
                error_log('Delete stylist: ' . $ex->getMessage());
                set_flash('error', 'Could not delete the stylist.');
            }
        }
        redirect('admin/stylists.php');
    }

    $form = [
        'stylist_id'   => (int)($_POST['stylist_id'] ?? 0),
        'stylist_name' => trim($_POST['stylist_name'] ?? ''),
        'is_active'    => isset($_POST['is_active']) ? 1 : 0,
    ];
    if (strlen($form['stylist_name']) < 2 || strlen($form['stylist_name']) > 100) {
        $errors[] = 'Stylist name must be 2 to 100 characters.';
    }

    if (!$errors) {
        try {
            if ($form['stylist_id'] > 0) {
                $stmt = $pdo->prepare('UPDATE hair_stylists SET stylist_name = ?, is_active = ? WHERE stylist_id = ?');
                $stmt->execute([$form['stylist_name'], $form['is_active'], $form['stylist_id']]);
                set_flash('success', 'Stylist updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO hair_stylists (stylist_name, is_active) VALUES (?, ?)');
                $stmt->execute([$form['stylist_name'], $form['is_active']]);
                set_flash('success', 'Stylist added. Set their working hours next.');
            }
            redirect('admin/stylists.php');
        } catch (PDOException $ex) {
            error_log('Save stylist: ' . $ex->getMessage());
            $errors[] = 'Something went wrong. Please try again.';
        }
    }
} elseif (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT stylist_id, stylist_name, is_active FROM hair_stylists WHERE stylist_id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $row = $stmt->fetch();
    if ($row) { $form = $row; }
}

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT * FROM hair_stylists';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE stylist_name LIKE ?';
    $params[] = '%' . $q . '%';
}
$stmt = $pdo->prepare($sql . ' ORDER BY stylist_name');
$stmt->execute($params);
$stylists = $stmt->fetchAll();

$pageTitle = 'Manage stylists';
require __DIR__ . '/../includes/header.php';
?>
<h1>Manage stylists</h1>

<div class="card">
    <h2><?= $form['stylist_id'] ? 'Edit stylist' : 'Add a stylist' ?></h2>
    <?php if ($errors): ?>
        <ul class="errors"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="stylist_id" value="<?= (int)$form['stylist_id'] ?>">
        <label for="stylist_name">Name</label>
        <input type="text" id="stylist_name" name="stylist_name" value="<?= e($form['stylist_name']) ?>" required>
        <label><input type="checkbox" name="is_active" value="1" style="width:auto" <?= $form['is_active'] ? 'checked' : '' ?>> Active (can be booked)</label>
        <button class="btn" type="submit"><?= $form['stylist_id'] ? 'Save changes' : 'Add stylist' ?></button>
        <?php if ($form['stylist_id']): ?><a class="btn secondary" href="<?= BASE_URL ?>/admin/stylists.php">Cancel</a><?php endif; ?>
    </form>
</div>

<form class="filters" method="get">
    <div><label for="q">Search stylists</label>
        <input type="text" id="q" name="q" value="<?= e($q) ?>"></div>
    <button class="btn" type="submit">Search</button>
</form>

<div class="card table-wrap">
    <table>
        <tr><th>ID</th><th>Name</th><th>Status</th><th>Actions</th></tr>
        <?php foreach ($stylists as $s): ?>
            <tr>
                <td><?= (int)$s['stylist_id'] ?></td>
                <td><?= e($s['stylist_name']) ?></td>
                <td><?= $s['is_active'] ? status_badge('Confirmed') : status_badge('Cancelled') ?> <?= $s['is_active'] ? 'Active' : 'Inactive' ?></td>
                <td class="actions">
                    <a class="btn small" href="<?= BASE_URL ?>/admin/schedule.php?stylist_id=<?= (int)$s['stylist_id'] ?>">Schedule</a>
                    <a class="btn small secondary" href="?edit=<?= (int)$s['stylist_id'] ?>">Edit</a>
                    <form method="post" onsubmit="return confirm('Delete this stylist?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="stylist_id" value="<?= (int)$s['stylist_id'] ?>">
                        <button class="btn small danger" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$stylists): ?><tr><td colspan="4">No stylists found.</td></tr><?php endif; ?>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
