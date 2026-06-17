<?php
require_once __DIR__ . '/includes/auth.php';
require_login($pdo);

$user = logged_in_user($pdo);
$pageTitle = 'Email Log';

$params = [];
$where = '';

if (is_role($user, ['admin', 'hr'])) {
    $where = '';
} else {
    $where = 'WHERE la.staff_id = ? OR s.superior_id = ?';
    $params = [$user['staff_id'], $user['staff_id']];
}

$statement = $pdo->prepare(
    "SELECT en.*, la.status AS leave_status, s.full_name, lt.leave_name
     FROM email_notifications en
     INNER JOIN leave_applications la ON la.leave_id = en.leave_id
     INNER JOIN staff s ON s.staff_id = la.staff_id
     INNER JOIN leave_types lt ON lt.leave_type_id = la.leave_type_id
     {$where}
     ORDER BY en.created_at DESC"
);
$statement->execute($params);
$emails = $statement->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        
        <h1>Email Approval Status</h1>
        <p>System email notifications generated when leave is approved or rejected.</p>
    </div>
</section>

<section class="content-panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Staff</th>
                    <th>Leave</th>
                    <th>Recipient</th>
                    <th>Subject</th>
                    <th>Status</th>
                    <th>Message</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$emails): ?>
                    <tr><td colspan="7" class="empty-cell">No email notifications logged yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($emails as $email): ?>
                    <tr>
                        <td><?php echo e(format_datetime($email['created_at'])); ?></td>
                        <td><?php echo e($email['full_name']); ?></td>
                        <td><?php echo e($email['leave_name']); ?></td>
                        <td><?php echo e($email['recipient_email']); ?></td>
                        <td><?php echo e($email['subject']); ?></td>
                        <td><?php echo e($email['status']); ?></td>
                        <td><?php echo e($email['message']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
