<?php
// Sends each user to the dashboard that matches their role
require_once __DIR__ . '/includes/auth.php';
require_login();

switch ($_SESSION['role']) {
    case 'admin':  redirect('admin/dashboard.php');
    case 'staff':  redirect('staff/dashboard.php');
    default:       redirect('client/dashboard.php');
}
