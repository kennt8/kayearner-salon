<?php
// Sessions, security helpers and role checks. Included by every page.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BASE_URL', '/kayearner');

// Escape output to prevent XSS
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

// ---------- Flash messages (one-time notices) ----------
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// ---------- Login state and roles ----------
function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Please log in first.');
        redirect('login.php');
    }
}

// Usage: require_role('admin');  or  require_role('admin', 'staff');
function require_role(string ...$roles): void
{
    require_login();
    if (!in_array($_SESSION['role'], $roles, true)) {
        http_response_code(403);
        exit('403 - You do not have permission to view this page.');
    }
}

// ---------- CSRF protection for forms ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid form submission. Go back, refresh the page and try again.');
    }
}

// ---------- Small display / validation helpers ----------
function valid_date(string $d): bool
{
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}

function status_badge(string $status): string
{
    return '<span class="badge ' . e(strtolower($status)) . '">' . e($status) . '</span>';
}

function hm(string $time): string   // 13:30:00 -> 1:30 PM
{
    $t = DateTime::createFromFormat('H:i:s', $time) ?: DateTime::createFromFormat('H:i', $time);
    return $t ? $t->format('g:i A') : $time;
}

// Builds <option> tags for a time dropdown. The value stays 24-hour (09:00) for the database,
// the label is standard time (9:00 AM) for people.
function time_options(string $from, string $to, int $stepMinutes, string $selected = '', ?string $placeholder = null): string
{
    $html = $placeholder !== null ? '<option value="">' . e($placeholder) . '</option>' : '';
    $selected = substr($selected, 0, 5);
    $end = strtotime('1970-01-01 ' . $to . ' UTC');
    for ($t = strtotime('1970-01-01 ' . $from . ' UTC'); $t <= $end; $t += $stepMinutes * 60) {
        $value = gmdate('H:i', $t);
        $html .= '<option value="' . $value . '"' . ($value === $selected ? ' selected' : '') . '>'
              . gmdate('g:i A', $t) . '</option>';
    }
    return $html;
}

// ---------- Layout helpers: icons, menus, initials ----------
function icon(string $name): string
{
    static $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'scissors'  => '<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/><line x1="8.12" y1="8.12" x2="12" y2="12"/>',
        'clock'     => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'calendar'  => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="12" y1="14" x2="12" y2="18"/><line x1="10" y1="16" x2="14" y2="16"/>',
        'list'      => '<line x1="9" y1="6" x2="21" y2="6"/><line x1="9" y1="12" x2="21" y2="12"/><line x1="9" y1="18" x2="21" y2="18"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
        'clipboard' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/>',
        'chart'     => '<line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/>',
        'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'bell'      => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
    ];
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" '
         . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

// Sidebar menu for each role: [group label or null, [[page, text, icon], ...]]
function nav_groups(?string $role): array
{
    $dash = ['admin' => 'admin/dashboard.php', 'staff' => 'staff/dashboard.php', 'client' => 'client/dashboard.php'][$role] ?? 'dashboard.php';

    if ($role === 'admin') {
        return [
            ['label' => 'Daily work', 'items' => [[$dash, 'Dashboard', 'dashboard'], ['staff/bookings.php', 'Bookings', 'clipboard'], ['availability.php', 'Availability', 'clock']]],
            ['label' => 'Manage',     'items' => [['admin/services.php', 'Services', 'scissors'], ['admin/stylists.php', 'Stylists', 'user'], ['admin/users.php', 'Users', 'users']]],
            ['label' => 'Insights',   'items' => [['reports.php', 'Reports', 'chart']]],
        ];
    }
    if ($role === 'staff') {
        return [
            ['label' => 'Daily work', 'items' => [[$dash, 'Dashboard', 'dashboard'], ['staff/bookings.php', 'Bookings', 'clipboard'], ['availability.php', 'Availability', 'clock'], ['services.php', 'Services', 'scissors']]],
            ['label' => 'Insights',   'items' => [['reports.php', 'Reports', 'chart']]],
        ];
    }
    return [
        ['label' => null, 'items' => [[$dash, 'Dashboard', 'dashboard'], ['services.php', 'Services', 'scissors'], ['availability.php', 'Availability', 'clock'], ['client/book.php', 'Book a visit', 'calendar'], ['client/bookings.php', 'My bookings', 'list'], ['client/notifications.php', 'Notifications', 'bell']]],
    ];
}

function initials(string $name): string
{
    $out = '';
    foreach (array_slice(preg_split('/\s+/', trim($name)), 0, 2) as $part) {
        $out .= function_exists('mb_substr') ? mb_strtoupper(mb_substr($part, 0, 1)) : strtoupper(substr($part, 0, 1));
    }
    return $out !== '' ? $out : '?';
}
