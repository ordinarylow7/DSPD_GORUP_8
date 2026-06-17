<?php
$currentUser = logged_in_user($pdo);
$flash = get_flash();
$pageTitle = $pageTitle ?? 'Yonex Staff Leave Application System';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($pageTitle); ?> | LAS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="dashboard.php">
        <img class="brand-logo" src="assets/img/logo.png" alt="LAS Logo">
        <span>Yonex Leave Application System</span>
    </a>
    <?php if ($currentUser): ?>
        <button class="nav-toggle" type="button" data-nav-toggle aria-label="Open navigation">Menu</button>
        <nav class="nav" data-nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="apply_leave.php">Apply Leave</a>
            <a href="leave_status.php">Leave Status</a>
            <a href="leave_history.php">Leave History</a>
            <?php if (is_role($currentUser, ['admin', 'hr'])): ?>
                <a href="manage_staff.php">Manage Staff</a>
            <?php endif; ?>
            <?php if (is_role($currentUser, ['admin', 'hr', 'staff'])): ?>
                <a href="approvals.php">Approvals</a>
            <?php endif; ?>
            <a href="email_log.php">Email Log</a>
            <a href="profile.php">Profile</a>
            <a class="nav-logout" href="logout.php">Sign Out</a>
        </nav>
    <?php endif; ?>
</header>

<main class="page-shell">
    <?php if ($flash): ?>
        <div class="alert alert-<?php echo e($flash['type']); ?>">
            <?php echo e($flash['message']); ?>
        </div>
    <?php endif; ?>
