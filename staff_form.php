<?php
require_once __DIR__ . '/includes/auth.php';
require_login($pdo);
require_role($pdo, ['admin', 'hr']);

$staffId = (int) ($_GET['id'] ?? 0);
$pageTitle = $staffId ? 'Update Staff' : 'Add Staff';
$errors = [];

$staff = [
    'staff_no' => '',
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'department' => '',
    'position' => '',
    'role' => 'staff',
    'superior_id' => '',
    'status' => 'active',
];

if ($staffId) {
    $statement = $pdo->prepare('SELECT * FROM staff WHERE staff_id = ?');
    $statement->execute([$staffId]);
    $staff = $statement->fetch();

    if (!$staff) {
        set_flash('error', 'Staff record not found.');
        redirect('manage_staff.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $staff = array_merge($staff, [
        'staff_no' => trim($_POST['staff_no'] ?? ''),
        'full_name' => trim($_POST['full_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'department' => trim($_POST['department'] ?? ''),
        'position' => trim($_POST['position'] ?? ''),
        'role' => $_POST['role'] ?? 'staff',
        'superior_id' => $_POST['superior_id'] !== '' ? (int) $_POST['superior_id'] : null,
        'status' => $_POST['status'] ?? 'active',
    ]);
    $password = $_POST['password'] ?? '';

    foreach (['staff_no', 'full_name', 'email', 'department', 'position'] as $field) {
        if ($staff[$field] === '') {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
        }
    }
    if (!filter_var($staff['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email format is invalid.';
    }
    if (!$staffId && $password === '') {
        $errors[] = 'Password is required for new staff.';
    }
    if ($staff['superior_id'] && $staff['superior_id'] === $staffId) {
        $errors[] = 'A staff member cannot be their own superior.';
    }

    if (!$errors) {
        try {
            if ($staffId) {
                $sql = 'UPDATE staff SET
                        staff_no = ?, full_name = ?, email = ?, phone = ?, department = ?,
                        position = ?, role = ?, superior_id = ?, status = ?';
                $params = [
                    $staff['staff_no'],
                    $staff['full_name'],
                    $staff['email'],
                    $staff['phone'],
                    $staff['department'],
                    $staff['position'],
                    $staff['role'],
                    $staff['superior_id'],
                    $staff['status'],
                ];

                if ($password !== '') {
                    $sql .= ', password_hash = ?';
                    $params[] = password_hash_for_las($password);
                }

                $sql .= ' WHERE staff_id = ?';
                $params[] = $staffId;

                $statement = $pdo->prepare($sql);
                $statement->execute($params);
                set_flash('success', 'Staff record updated.');
            } else {
                $statement = $pdo->prepare(
                    'INSERT INTO staff
                     (staff_no, full_name, email, phone, department, position, role, superior_id, status, password_hash)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $statement->execute([
                    $staff['staff_no'],
                    $staff['full_name'],
                    $staff['email'],
                    $staff['phone'],
                    $staff['department'],
                    $staff['position'],
                    $staff['role'],
                    $staff['superior_id'],
                    $staff['status'],
                    password_hash_for_las($password),
                ]);
                set_flash('success', 'Staff record added.');
            }

            redirect('manage_staff.php');
        } catch (PDOException $exception) {
            $errors[] = 'Staff number or email already exists.';
        }
    }
}

$superiors = $pdo->query(
    'SELECT staff_id, staff_no, full_name
     FROM staff
     WHERE status = "active"
     ORDER BY full_name'
)->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow"><?php echo $staffId ? 'REQ_304' : 'REQ_302'; ?></p>
        <h1><?php echo e($pageTitle); ?></h1>
        <p>Maintain staff profile and reporting superior information.</p>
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
            <input name="staff_no" value="<?php echo e($staff['staff_no']); ?>" required>
        </label>
        <label>
            Full Name
            <input name="full_name" value="<?php echo e($staff['full_name']); ?>" required>
        </label>
        <label>
            Email
            <input type="email" name="email" value="<?php echo e($staff['email']); ?>" required>
        </label>
        <label>
            Phone
            <input name="phone" value="<?php echo e($staff['phone']); ?>">
        </label>
        <label>
            Department
            <input name="department" value="<?php echo e($staff['department']); ?>" required>
        </label>
        <label>
            Position
            <input name="position" value="<?php echo e($staff['position']); ?>" required>
        </label>
        <label>
            Role
            <select name="role" required>
                <?php foreach (['admin' => 'Admin', 'hr' => 'HR Staff', 'staff' => 'Staff'] as $value => $label): ?>
                    <option value="<?php echo e($value); ?>" <?php echo $staff['role'] === $value ? 'selected' : ''; ?>>
                        <?php echo e($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Superior
            <select name="superior_id">
                <option value="">No superior</option>
                <?php foreach ($superiors as $superior): ?>
                    <?php if ((int) $superior['staff_id'] === $staffId) { continue; } ?>
                    <option value="<?php echo e($superior['staff_id']); ?>" <?php echo (int) ($staff['superior_id'] ?? 0) === (int) $superior['staff_id'] ? 'selected' : ''; ?>>
                        <?php echo e($superior['full_name']); ?> (<?php echo e($superior['staff_no']); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Status
            <select name="status">
                <option value="active" <?php echo $staff['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo $staff['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </label>
        <label>
            Password <?php echo $staffId ? '(leave blank to keep current)' : ''; ?>
            <input type="password" name="password" <?php echo $staffId ? '' : 'required'; ?>>
        </label>
        <div class="form-actions span-2">
            <button class="button primary" type="submit"><?php echo $staffId ? 'Update Staff' : 'Add Staff'; ?></button>
            <a class="button secondary" href="manage_staff.php">Cancel</a>
        </div>
    </form>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
