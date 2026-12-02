<?php
require_once __DIR__ . '/auth.php';
$pageTitle = $pageTitle ?? 'Kayearner Salon';
$flash  = get_flash();
$role   = $_SESSION['role'] ?? null;
$layout = is_logged_in() ? 'app' : 'public';
$self   = $_SERVER['SCRIPT_NAME'] ?? '';
$logo   = '<img class="logo-img" src="' . BASE_URL . '/assets/images/logo-sm.png" alt="Kayearner">';
$isHome = basename($self) === 'index.php';
$isServices = basename($self) === 'services.php';
$unread = 0;   // unread notifications, shown next to the client's Notifications link
if ($role === 'client' && function_exists('scalar') && isset($pdo)) {
    try {
        $unread = (int)scalar($pdo, 'SELECT COUNT(*) FROM notification WHERE user_id = ? AND is_read = 0', [$_SESSION['user_id']]);
    } catch (Throwable $ex) {
        $unread = 0;   // the notification table does not exist yet
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6efe6">
    <title><?= e($pageTitle) ?> | Kayearner Salon</title>
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500;1,600&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="<?= $layout ?>-body">
<?php if ($layout === 'app'): ?>
<div class="shell">
    <aside class="side">
        <a class="logo" href="<?= BASE_URL ?>/dashboard.php" aria-label="Kayearner home"><?= $logo ?></a>
        <nav class="side-nav" aria-label="Main menu">
            <?php foreach (nav_groups($role) as $group): ?>
                <?php if ($group['label']): ?><div class="nav-group"><?= e($group['label']) ?></div><?php endif; ?>
                <?php foreach ($group['items'] as [$href, $label, $ico]): $active = ($self === BASE_URL . '/' . $href); ?>
                    <a href="<?= BASE_URL . '/' . $href ?>" class="<?= $active ? 'active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                        <?= icon($ico) ?><span><?= e($label) ?></span><?php if ($href === 'client/notifications.php' && $unread > 0): ?><em class="nav-count" aria-label="<?= $unread ?> unread"><?= $unread ?></em><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
        <div class="side-user">
            <span class="avatar"><?= e(initials($_SESSION['full_name'])) ?></span>
            <div class="who"><strong><?= e($_SESSION['full_name']) ?></strong><span><?= e(ucfirst($role)) ?></span></div>
            <a href="<?= BASE_URL ?>/logout.php" title="Log out" aria-label="Log out"><?= icon('logout') ?></a>
        </div>
    </aside>
    <div class="main-wrap">
    <main class="main">
<?php else: ?>
<a class="skip-link" href="#content">Skip to content</a>
<header class="pub-nav">
    <a class="logo" href="<?= BASE_URL ?>/index.php" aria-label="Kayearner home"><?= $logo ?></a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="pub-menu" aria-label="Open menu">
        <span></span><span></span>
    </button>
    <nav id="pub-menu" class="pub-menu">
        <a href="<?= BASE_URL ?>/index.php#atelier">Atelier</a>
        <a href="<?= BASE_URL ?>/services.php"<?= $isServices ? ' aria-current="page"' : '' ?>>Services</a>
        <a href="<?= BASE_URL ?>/index.php#gallery">Gallery</a>
        <a href="<?= BASE_URL ?>/index.php#stylists">Stylists</a>
        <a href="<?= BASE_URL ?>/login.php">Log in</a>
        <a class="btn small" href="<?= BASE_URL ?>/register.php">Reserve</a>
    </nav>
</header>
<main class="pub-main<?= $isHome ? ' pub-main--home' : '' ?>" id="content">
<?php endif; ?>
<?php if ($flash): ?>
    <div class="alert <?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
