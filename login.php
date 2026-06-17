<?php
require_once __DIR__ . '/includes/auth.php';

if (logged_in_user($pdo)) {
    redirect('dashboard.php');
}

$pageTitle = 'Sign In';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $statement = $pdo->prepare('SELECT * FROM staff WHERE email = ? AND status = ? LIMIT 1');
    $statement->execute([$email, 'active']);
    $user = $statement->fetch();

    if ($user && password_matches_las($password, $user['password_hash'])) {
        $_SESSION['staff_id'] = $user['staff_id'];
        set_flash('success', 'Welcome back, ' . $user['full_name'] . '.');
        redirect('dashboard.php');
    }

    $error = 'Invalid email or password.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In | LAS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-panel">
            <div>
                <p class="eyebrow">DSPD1703 Project</p>
                <h1>Yonex Staff Leave Application System</h1>
                <p class="auth-copy">Sign in to apply for leave, review approval status, or manage staff records.</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php endif; ?>

            <?php $flash = get_flash(); ?>
            <?php if ($flash): ?>
                <div class="alert alert-<?php echo e($flash['type']); ?>"><?php echo e($flash['message']); ?></div>
            <?php endif; ?>

            <form class="form" method="post">
                <label>
                    Email
                    <input type="email" name="email" value="<?php echo e($_POST['email'] ?? ''); ?>" required>
                </label>
                <label>
                    Password
                    <input type="password" name="password" required>
                </label>
                <button class="button primary full" type="submit">Sign In</button>
            </form>

            <div class="demo-logins">
                <strong>Demo password:</strong> password123<br>
                admin@las.local, hr@las.local, manager@las.local, staff@las.local
            </div>
        </section>
    </main>
</body>
</html>
