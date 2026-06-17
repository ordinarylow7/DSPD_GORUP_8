<?php
require_once __DIR__ . '/includes/auth.php';
require_login($pdo);
require_role($pdo, ['admin', 'hr']);

$pageTitle = 'Manage Staff';
$search = trim($_GET['search'] ?? '');
$params = [];
$where = 'WHERE 1 = 1';

if ($search !== '') {
    $where .= ' AND (s.full_name LIKE ? OR s.staff_no LIKE ? OR s.email LIKE ? OR s.department LIKE ?)';
    $params = array_fill(0, 4, "%{$search}%");
}

$statement = $pdo->prepare(
    "SELECT s.*, superior.full_name AS superior_name
     FROM staff s
     LEFT JOIN staff superior ON superior.staff_id = s.superior_id
     {$where}
     ORDER BY s.status ASC, s.full_name ASC"
);
$statement->execute($params);
$staff = $statement->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        
        <h1>Manage Staff Information</h1>
        <p>Show, add, delete, and update staff records.</p>
    </div>
    <a class="button primary" href="staff_form.php">Add Staff</a>
</section>

<section class="content-panel">
    <form class="toolbar" method="get">
        <label>
            Search Staff
            <input type="search" name="search" value="<?php echo e($search); ?>" placeholder="Name, staff no, email, department">
        </label>
        <button class="button secondary" type="submit">Search</button>
        <a class="button ghost" href="manage_staff.php">Reset</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Staff</th>
                    <th>Email</th>
                    <th>Department</th>
                    <th>Role</th>
                    <th>Superior</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$staff): ?>
                    <tr><td colspan="7" class="empty-cell">No staff records found.</td></tr>
                <?php endif; ?>
                <?php foreach ($staff as $person): ?>
                    <tr>
                        <td>
                            <strong><?php echo e($person['full_name']); ?></strong><br>
                            <span class="muted"><?php echo e($person['staff_no']); ?></span>
                        </td>
                        <td><?php echo e($person['email']); ?></td>
                        <td><?php echo e($person['department']); ?></td>
                        <td><?php echo e(strtoupper($person['role'])); ?></td>
                        <td><?php echo e($person['superior_name'] ?? '-'); ?></td>
                        <td><?php echo e(ucfirst($person['status'])); ?></td>
                        <td class="actions-cell">
                            <a class="button small secondary" href="staff_form.php?id=<?php echo e($person['staff_id']); ?>">Edit</a>
                            <?php if ($person['staff_id'] != ($_SESSION['staff_id'] ?? 0)): ?>
                                <form method="post" action="delete_staff.php" data-confirm="Permanently delete this staff record from the database? This cannot be undone.">
                                    <input type="hidden" name="staff_id" value="<?php echo e($person['staff_id']); ?>">
                                    <button class="button small danger" type="submit">Delete</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
