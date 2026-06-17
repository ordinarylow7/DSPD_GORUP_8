<?php
require_once __DIR__ . '/includes/auth.php';

if (logged_in_user($pdo)) {
    redirect('dashboard.php');
}

redirect('login.php');
?>
