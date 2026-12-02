<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$q    = trim($_GET['q'] ?? '');
$type = trim($_GET['type'] ?? '');

$types = $pdo->query('SELECT DISTINCT service_type FROM services ORDER BY service_type')->fetchAll(PDO::FETCH_COLUMN);

$sql = 'SELECT service_id, service_name, service_type, service_amount, duration_minutes FROM services WHERE 1=1';
$params = [];
if ($q !== '') {
    $sql .= ' AND service_name LIKE ?';
    $params[] = '%' . $q . '%';
}
if ($type !== '') {
    $sql .= ' AND service_type = ?';
    $params[] = $type;
}
$sql .= ' ORDER BY service_type, service_name';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll();

$grouped = [];
foreach ($services as $s) {
    $grouped[$s['service_type'] ?: 'Atelier'][] = $s;
}

$canBook = ($_SESSION['role'] ?? '') === 'client';
$pageTitle = 'Services';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head" data-reveal>
    <p class="kicker">The menu</p>
    <h1>Services &amp; treatments</h1>
    <p>Every listing is drawn from the salon books — price, duration, and type as they stand today.</p>
</div>
<form class="filters" method="get">
    <div><label for="q">Search</label>
        <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="e.g. haircut"></div>
    <div><label for="type">Type</label>
        <select id="type" name="type">
            <option value="">All types</option>
            <?php foreach ($types as $t): ?>
                <option value="<?= e($t) ?>" <?= $t === $type ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select></div>
    <button class="btn" type="submit">Filter</button>
</form>

<?php if (!$services): ?>
    <div class="card"><p>No services found.</p></div>
<?php else: ?>
    <div class="service-groups">
        <?php foreach ($grouped as $group => $rows): ?>
        <section class="card" data-reveal>
            <h2><?= e($group) ?></h2>
            <div class="table-wrap">
                <table class="service-table">
                    <tr>
                        <th>Service</th>
                        <th>Duration</th>
                        <th>Price (₱)</th>
                        <?php if ($canBook): ?><th></th><?php endif; ?>
                    </tr>
                    <?php foreach ($rows as $s): ?>
                        <tr>
                            <td><?= e($s['service_name']) ?></td>
                            <td><?= e($s['duration_minutes']) ?> min</td>
                            <td><?= number_format((float)$s['service_amount'], 2) ?></td>
                            <?php if ($canBook): ?>
                            <td>
                                <a class="btn small" href="<?= BASE_URL ?>/client/book.php?service_id=<?= (int)$s['service_id'] ?>">Book</a>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
