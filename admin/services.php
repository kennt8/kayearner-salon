<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$errors = [];
$form = ['service_id' => 0, 'service_name' => '', 'service_type' => '', 'service_amount' => '', 'duration_minutes' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    // ---- DELETE ----
    if ($action === 'delete') {
        try {
            $stmt = $pdo->prepare('DELETE FROM services WHERE service_id = ?');
            $stmt->execute([(int)($_POST['service_id'] ?? 0)]);
            set_flash('success', 'Service deleted.');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {   // foreign key (RESTRICT) blocked it
                set_flash('error', 'Cannot delete: this service is used in existing bookings.');
            } else {
                error_log('Delete service: ' . $ex->getMessage());
                set_flash('error', 'Could not delete the service.');
            }
        }
        redirect('admin/services.php');
    }

    // ---- ADD / UPDATE ----
    $form = [
        'service_id'       => (int)($_POST['service_id'] ?? 0),
        'service_name'     => trim($_POST['service_name'] ?? ''),
        'service_type'     => trim($_POST['service_type'] ?? ''),
        'service_amount'   => trim($_POST['service_amount'] ?? ''),
        'duration_minutes' => trim($_POST['duration_minutes'] ?? ''),
    ];

    if (strlen($form['service_name']) < 2 || strlen($form['service_name']) > 100) {
        $errors[] = 'Service name must be 2 to 100 characters.';
    }
    if (strlen($form['service_type']) < 2 || strlen($form['service_type']) > 50) {
        $errors[] = 'Service type must be 2 to 50 characters.';
    }
    if (!is_numeric($form['service_amount']) || $form['service_amount'] < 0 || $form['service_amount'] > 99999999.99) {
        $errors[] = 'Price must be a number from 0 to 99,999,999.99.';
    }
    if (!ctype_digit($form['duration_minutes']) || $form['duration_minutes'] < 5 || $form['duration_minutes'] > 480) {
        $errors[] = 'Duration must be a whole number from 5 to 480 minutes.';
    }

    if (!$errors) {
        try {
            if ($form['service_id'] > 0) {
                $stmt = $pdo->prepare('UPDATE services SET service_name = ?, service_type = ?, service_amount = ?, duration_minutes = ? WHERE service_id = ?');
                $stmt->execute([$form['service_name'], $form['service_type'], $form['service_amount'], $form['duration_minutes'], $form['service_id']]);
                set_flash('success', 'Service updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO services (service_name, service_type, service_amount, duration_minutes) VALUES (?, ?, ?, ?)');
                $stmt->execute([$form['service_name'], $form['service_type'], $form['service_amount'], $form['duration_minutes']]);
                set_flash('success', 'Service added.');
            }
            redirect('admin/services.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $errors[] = 'A service with that name already exists.';
            } else {
                error_log('Save service: ' . $ex->getMessage());
                $errors[] = 'Something went wrong. Please try again.';
            }
        }
    }
} elseif (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT service_id, service_name, service_type, service_amount, duration_minutes FROM services WHERE service_id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $row = $stmt->fetch();
    if ($row) { $form = $row; }
}

// ---- LIST with search ----
$q = trim($_GET['q'] ?? '');
$sql = 'SELECT * FROM services';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE service_name LIKE ? OR service_type LIKE ?';
    $params = ['%' . $q . '%', '%' . $q . '%'];
}
$stmt = $pdo->prepare($sql . ' ORDER BY service_type, service_name');
$stmt->execute($params);
$services = $stmt->fetchAll();

$pageTitle = 'Manage services';
require __DIR__ . '/../includes/header.php';
?>
<h1>Manage services</h1>

<div class="card">
    <h2><?= $form['service_id'] ? 'Edit service' : 'Add a service' ?></h2>
    <?php if ($errors): ?>
        <ul class="errors"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="service_id" value="<?= (int)$form['service_id'] ?>">
        <div class="two-col">
            <div><label for="service_name">Name</label>
                <input type="text" id="service_name" name="service_name" value="<?= e($form['service_name']) ?>" required></div>
            <div><label for="service_type">Type</label>
                <input type="text" id="service_type" name="service_type" list="types" value="<?= e($form['service_type']) ?>" required>
                <datalist id="types"><option value="Hair"><option value="Nails"><option value="Skin"></datalist></div>
            <div><label for="service_amount">Price (₱)</label>
                <input type="text" id="service_amount" name="service_amount" value="<?= e($form['service_amount']) ?>" required></div>
            <div><label for="duration_minutes">Duration (minutes)</label>
                <input type="text" id="duration_minutes" name="duration_minutes" value="<?= e($form['duration_minutes']) ?>" required></div>
        </div>
        <button class="btn" type="submit"><?= $form['service_id'] ? 'Save changes' : 'Add service' ?></button>
        <?php if ($form['service_id']): ?><a class="btn secondary" href="<?= BASE_URL ?>/admin/services.php">Cancel</a><?php endif; ?>
    </form>
</div>

<form class="filters" method="get">
    <div><label for="q">Search services</label>
        <input type="text" id="q" name="q" value="<?= e($q) ?>"></div>
    <button class="btn" type="submit">Search</button>
</form>

<div class="card table-wrap">
    <table>
        <tr><th>ID</th><th>Name</th><th>Type</th><th>Price (₱)</th><th>Duration</th><th>Actions</th></tr>
        <?php foreach ($services as $s): ?>
            <tr>
                <td><?= (int)$s['service_id'] ?></td>
                <td><?= e($s['service_name']) ?></td>
                <td><?= e($s['service_type']) ?></td>
                <td><?= number_format((float)$s['service_amount'], 2) ?></td>
                <td><?= e($s['duration_minutes']) ?> min</td>
                <td class="actions">
                    <a class="btn small" href="?edit=<?= (int)$s['service_id'] ?>">Edit</a>
                    <form method="post" onsubmit="return confirm('Delete this service?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="service_id" value="<?= (int)$s['service_id'] ?>">
                        <button class="btn small danger" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$services): ?><tr><td colspan="6">No services found.</td></tr><?php endif; ?>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
