<?php
require_once __DIR__ . '/includes/auth.php';
require_login($pdo);

$user = logged_in_user($pdo);
$pageTitle = 'Profile';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email format is invalid.';
    }

    if (!$errors) {
        try {
            if ($password !== '') {
                $statement = $pdo->prepare('UPDATE staff SET email = ?, phone = ?, password_hash = ? WHERE staff_id = ?');
                $statement->execute([$email, $phone, password_hash_for_las($password), $user['staff_id']]);
            } else {
                $statement = $pdo->prepare('UPDATE staff SET email = ?, phone = ? WHERE staff_id = ?');
                $statement->execute([$email, $phone, $user['staff_id']]);
            }

            set_flash('success', 'Profile updated.');
            redirect('profile.php');
        } catch (PDOException $exception) {
            $errors[] = 'This email is already used by another staff member.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        
        <h1>Update Staff Information</h1>
        <p>Update your contact details and password.</p>
    </div>
</section>

<?php if ($errors): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $error): ?>
            <div><?php echo e($error); ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<section class="content-panel form-panel">
    <form class="form grid-form" method="post">
        <label>
            Staff Number
            <input value="<?php echo e($user['staff_no']); ?>" readonly>
        </label>
        <label>
            Full Name
            <input value="<?php echo e($user['full_name']); ?>" readonly>
        </label>
        <label>
            Email
            <input type="email" name="email" value="<?php echo e($user['email']); ?>" required>
        </label>
        <label>
            Phone
            <input name="phone" value="<?php echo e($user['phone']); ?>">
        </label>
        <label>
            Department
            <input value="<?php echo e($user['department']); ?>" readonly>
        </label>
        <label>
            Position
            <input value="<?php echo e($user['position']); ?>" readonly>
        </label>
        <label class="span-2">
            New Password
            <input type="password" name="password" placeholder="Leave blank to keep current password">
        </label>
        <div class="form-actions span-2">
            <button class="button primary" type="submit">Update Profile</button>
        </div>
    </form>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
