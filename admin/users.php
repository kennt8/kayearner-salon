<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$errors = [];
$form = ['user_id' => 0, 'full_name' => '', 'email' => '', 'role' => 'staff',
         'staff_role' => '', 'contact_number' => '', 'client_address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    // ---- DELETE ----
    if ($action === 'delete') {
        $id = (int)($_POST['user_id'] ?? 0);
        $role = scalar($pdo, 'SELECT role FROM users WHERE user_id = ?', [$id]);
        if ($id === (int)$_SESSION['user_id']) {
            set_flash('error', 'You cannot delete your own account.');
        } elseif ($role === 'admin' && scalar($pdo, "SELECT COUNT(*) FROM users WHERE role = 'admin'") <= 1) {
            set_flash('error', 'You cannot delete the last admin account.');
        } else {
            try {
                $stmt = $pdo->prepare('DELETE FROM users WHERE user_id = ?');
                $stmt->execute([$id]);
                set_flash('success', 'User deleted.');
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') {
                    set_flash('error', 'Cannot delete: this client has booking records.');
                } else {
                    error_log('Delete user: ' . $ex->getMessage());
                    set_flash('error', 'Could not delete the user.');
                }
            }
        }
        redirect('admin/users.php');
    }

    // ---- ADD / UPDATE ----
    $form['user_id']        = (int)($_POST['user_id'] ?? 0);
    $form['full_name']      = trim($_POST['full_name'] ?? '');
    $form['email']          = trim($_POST['email'] ?? '');
    $form['staff_role']     = trim($_POST['staff_role'] ?? '');
    $form['contact_number'] = trim($_POST['contact_number'] ?? '');
    $form['client_address'] = trim($_POST['client_address'] ?? '');
    $password               = $_POST['password'] ?? '';
    $isEdit = $form['user_id'] > 0;

    // On edit the role comes from the database; on add it comes from the form
    $form['role'] = $isEdit
        ? (string)scalar($pdo, 'SELECT role FROM users WHERE user_id = ?', [$form['user_id']])
        : ($_POST['role'] ?? 'staff');

    if ($isEdit && $form['role'] === '') { $errors[] = 'User not found.'; }
    if (!$isEdit && !in_array($form['role'], ['admin', 'staff'], true)) { $errors[] = 'Choose a role.'; }
    if (strlen($form['full_name']) < 2 || strlen($form['full_name']) > 100) { $errors[] = 'Full name must be 2 to 100 characters.'; }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 100) { $errors[] = 'Enter a valid email address.'; }
    if (!$isEdit && strlen($password) < 8) { $errors[] = 'Password must be at least 8 characters.'; }
    if ($isEdit && $password !== '' && strlen($password) < 8) { $errors[] = 'New password must be at least 8 characters.'; }
    if ($form['role'] === 'staff') {
        if (strlen($form['staff_role']) < 2 || strlen($form['staff_role']) > 50) { $errors[] = 'Staff job title must be 2 to 50 characters.'; }
    }
    if (in_array($form['role'], ['staff', 'client'], true) && !preg_match('/^09\d{9}$/', $form['contact_number'])) {
        $errors[] = 'Contact number must look like 09123456789.';
    }
    if ($form['role'] === 'client' && strlen($form['client_address']) > 255) { $errors[] = 'Address is too long.'; }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if ($isEdit) {
                if ($password !== '') {
                    $stmt = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, password_hash = ? WHERE user_id = ?');
                    $stmt->execute([$form['full_name'], $form['email'], password_hash($password, PASSWORD_DEFAULT), $form['user_id']]);
                } else {
                    $stmt = $pdo->prepare('UPDATE users SET full_name = ?, email = ? WHERE user_id = ?');
                    $stmt->execute([$form['full_name'], $form['email'], $form['user_id']]);
                }
                if ($form['role'] === 'staff') {
                    $stmt = $pdo->prepare('UPDATE staff SET staff_role = ?, contact_number = ? WHERE user_id = ?');
                    $stmt->execute([$form['staff_role'], $form['contact_number'], $form['user_id']]);
                } elseif ($form['role'] === 'client') {
                    $stmt = $pdo->prepare('UPDATE client SET client_address = ?, contact_number = ? WHERE user_id = ?');
                    $stmt->execute([$form['client_address'] ?: null, $form['contact_number'], $form['user_id']]);
                }
                set_flash('success', 'User updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([$form['full_name'], $form['email'], password_hash($password, PASSWORD_DEFAULT), $form['role']]);
                $newId = $pdo->lastInsertId();
                if ($form['role'] === 'staff') {
                    $stmt = $pdo->prepare('INSERT INTO staff (user_id, staff_role, contact_number) VALUES (?, ?, ?)');
                    $stmt->execute([$newId, $form['staff_role'], $form['contact_number']]);
                }
                set_flash('success', ucfirst($form['role']) . ' account created.');
            }
            $pdo->commit();
            redirect('admin/users.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            if ($ex->getCode() === '23000') {
                $errors[] = 'That email is already registered.';
            } else {
                error_log('Save user: ' . $ex->getMessage());
                $errors[] = 'Something went wrong. Please try again.';
            }
        }
    }
} elseif (isset($_GET['edit'])) {
    $stmt = $pdo->prepare(
        'SELECT u.user_id, u.full_name, u.email, u.role, s.staff_role,
                COALESCE(s.contact_number, c.contact_number, "") AS contact_number,
                COALESCE(c.client_address, "") AS client_address
         FROM users u
         LEFT JOIN staff s ON s.user_id = u.user_id
         LEFT JOIN client c ON c.user_id = u.user_id
         WHERE u.user_id = ?'
    );
    $stmt->execute([(int)$_GET['edit']]);
    $row = $stmt->fetch();
    if ($row) {
        $row['staff_role'] = $row['staff_role'] ?? '';
        $form = $row;
    }
}

// ---- LIST with search and role filter ----
$q = trim($_GET['q'] ?? '');
$roleFilter = $_GET['role_filter'] ?? '';
$sql = 'SELECT u.user_id, u.full_name, u.email, u.role, u.created_at,
               COALESCE(s.contact_number, c.contact_number) AS contact_number, s.staff_role
        FROM users u
        LEFT JOIN staff s ON s.user_id = u.user_id
        LEFT JOIN client c ON c.user_id = u.user_id
        WHERE 1=1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if (in_array($roleFilter, ['admin', 'staff', 'client'], true)) {
    $sql .= ' AND u.role = ?';
    $params[] = $roleFilter;
}
$stmt = $pdo->prepare($sql . ' ORDER BY u.role, u.full_name');
$stmt->execute($params);
$users = $stmt->fetchAll();

$isEditing = $form['user_id'] > 0;
$pageTitle = 'Manage users';
require __DIR__ . '/../includes/header.php';
?>
<h1>Manage users</h1>

<div class="card">
    <h2><?= $isEditing ? 'Edit user' : 'Create a staff or admin account' ?></h2>
    <p class="muted">Clients create their own accounts on the sign-up page.</p>
    <?php if ($errors): ?>
        <ul class="errors"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="user_id" value="<?= (int)$form['user_id'] ?>">
        <div class="two-col">
            <div><label for="full_name">Full name</label>
                <input type="text" id="full_name" name="full_name" value="<?= e($form['full_name']) ?>" required></div>
            <div><label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($form['email']) ?>" required></div>
            <div><label for="password"><?= $isEditing ? 'New password (leave blank to keep)' : 'Password (8+ characters)' ?></label>
                <input type="password" id="password" name="password" autocomplete="new-password"></div>
            <div><label for="role">Role</label>
                <?php if ($isEditing): ?>
                    <input type="text" value="<?= e($form['role']) ?>" disabled>
                <?php else: ?>
                    <select id="role" name="role">
                        <option value="staff" <?= $form['role'] === 'staff' ? 'selected' : '' ?>>staff</option>
                        <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
                    </select>
                <?php endif; ?></div>
            <?php if (!$isEditing || $form['role'] === 'staff'): ?>
                <div><label for="staff_role">Job title (staff only)</label>
                    <input type="text" id="staff_role" name="staff_role" placeholder="Receptionist" value="<?= e($form['staff_role']) ?>"></div>
            <?php endif; ?>
            <?php if (!$isEditing || in_array($form['role'], ['staff', 'client'], true)): ?>
                <div><label for="contact_number">Contact number (staff and clients)</label>
                    <input type="tel" id="contact_number" name="contact_number" placeholder="09123456789" value="<?= e($form['contact_number']) ?>"></div>
            <?php endif; ?>
            <?php if ($isEditing && $form['role'] === 'client'): ?>
                <div><label for="client_address">Address</label>
                    <input type="text" id="client_address" name="client_address" value="<?= e($form['client_address']) ?>"></div>
            <?php endif; ?>
        </div>
        <button class="btn" type="submit"><?= $isEditing ? 'Save changes' : 'Create account' ?></button>
        <?php if ($isEditing): ?><a class="btn secondary" href="<?= BASE_URL ?>/admin/users.php">Cancel</a><?php endif; ?>
    </form>
</div>

<form class="filters" method="get">
    <div><label for="q">Search (name or email)</label>
        <input type="text" id="q" name="q" value="<?= e($q) ?>"></div>
    <div><label for="role_filter">Role</label>
        <select id="role_filter" name="role_filter">
            <option value="">All</option>
            <?php foreach (['admin', 'staff', 'client'] as $r): ?>
                <option <?= $r === $roleFilter ? 'selected' : '' ?>><?= e($r) ?></option>
            <?php endforeach; ?>
        </select></div>
    <button class="btn" type="submit">Filter</button>
</form>

<div class="card table-wrap">
    <table>
        <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Contact</th><th>Actions</th></tr>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= (int)$u['user_id'] ?></td>
                <td><?= e($u['full_name']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['role']) ?><?= $u['staff_role'] ? ' (' . e($u['staff_role']) . ')' : '' ?></td>
                <td><?= e($u['contact_number'] ?? '') ?></td>
                <td class="actions">
                    <a class="btn small" href="?edit=<?= (int)$u['user_id'] ?>">Edit</a>
                    <?php if ((int)$u['user_id'] !== (int)$_SESSION['user_id']): ?>
                        <form method="post" onsubmit="return confirm('Delete this user?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                            <button class="btn small danger" type="submit">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$users): ?><tr><td colspan="6">No users found.</td></tr><?php endif; ?>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
