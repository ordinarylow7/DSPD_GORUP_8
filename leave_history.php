<?php
require_once __DIR__ . '/includes/auth.php';
require_login($pdo);

$user = logged_in_user($pdo);
$pageTitle = 'Leave History';

$statement = $pdo->prepare(
    'SELECT la.*, lt.leave_name
     FROM leave_applications la
     INNER JOIN leave_types lt ON lt.leave_type_id = la.leave_type_id
     WHERE la.staff_id = ?
     ORDER BY la.start_date DESC'
);
$statement->execute([$user['staff_id']]);
$leaves = $statement->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        
        <h1>View Leave History</h1>
        <p>All leave applications submitted by your account.</p>
    </div>
    <button class="button secondary" type="button" data-print>Print</button>
</section>

<section class="content-panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Leave Type</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Total Days</th>
                    <th>Status</th>
                    <th>Reason</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$leaves): ?>
                    <tr><td colspan="6" class="empty-cell">No history found.</td></tr>
                <?php endif; ?>
                <?php foreach ($leaves as $leave): ?>
                    <tr>
                        <td><?php echo e($leave['leave_name']); ?></td>
                        <td><?php echo e(format_date($leave['start_date'])); ?></td>
                        <td><?php echo e(format_date($leave['end_date'])); ?></td>
                        <td><?php echo e($leave['total_days']); ?></td>
                        <td><span class="status <?php echo e(status_class($leave['status'])); ?>"><?php echo e($leave['status']); ?></span></td>
                        <td><?php echo e($leave['reason']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
