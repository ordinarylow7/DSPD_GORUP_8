<?php
require_once __DIR__ . '/includes/auth.php';
require_login($pdo);

$user = logged_in_user($pdo);
$pageTitle = 'Leave Status';
$statusFilter = $_GET['status'] ?? '';

$params = [$user['staff_id']];
$where = 'WHERE la.staff_id = ?';

if (in_array($statusFilter, ['Pending', 'Approved', 'Rejected'], true)) {
    $where .= ' AND la.status = ?';
    $params[] = $statusFilter;
}

$statement = $pdo->prepare(
    "SELECT la.*, lt.leave_name, approver.full_name AS approver_name
     FROM leave_applications la
     INNER JOIN leave_types lt ON lt.leave_type_id = la.leave_type_id
     LEFT JOIN staff approver ON approver.staff_id = la.approved_by
     {$where}
     ORDER BY la.created_at DESC"
);
$statement->execute($params);
$leaves = $statement->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        
        <h1>Check Leave Approval Status</h1>
        <p>Review whether your leave is pending, approved, or rejected.</p>
    </div>
</section>

<section class="content-panel">
    <form class="toolbar" method="get">
        <label>
            Status
            <select name="status">
                <option value="">All</option>
                <?php foreach (['Pending', 'Approved', 'Rejected'] as $status): ?>
                    <option value="<?php echo e($status); ?>" <?php echo $statusFilter === $status ? 'selected' : ''; ?>>
                        <?php echo e($status); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="button secondary" type="submit">Filter</button>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Applied On</th>
                    <th>Type</th>
                    <th>Dates</th>
                    <th>Days</th>
                    <th>Status</th>
                    <th>Approver</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$leaves): ?>
                    <tr><td colspan="7" class="empty-cell">No leave applications found.</td></tr>
                <?php endif; ?>
                <?php foreach ($leaves as $leave): ?>
                    <tr>
                        <td><?php echo e(format_datetime($leave['created_at'])); ?></td>
                        <td><?php echo e($leave['leave_name']); ?></td>
                        <td><?php echo e(format_date($leave['start_date'])); ?> to <?php echo e(format_date($leave['end_date'])); ?></td>
                        <td><?php echo e($leave['total_days']); ?></td>
                        <td><span class="status <?php echo e(status_class($leave['status'])); ?>"><?php echo e($leave['status']); ?></span></td>
                        <td><?php echo e($leave['approver_name'] ?? '-'); ?></td>
                        <td><?php echo e($leave['approval_remarks'] ?: '-'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
