<?php
require_once __DIR__ . '/includes/auth.php';
require_login($pdo);

$user = logged_in_user($pdo);
$pageTitle = 'Leave Approvals';
$dateFilter = $_GET['date'] ?? '';
$staffFilter = trim($_GET['staff'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leaveId = (int) ($_POST['leave_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $remarks = trim($_POST['approval_remarks'] ?? '');

    if (!in_array($action, ['Approved', 'Rejected'], true)) {
        set_flash('error', 'Invalid approval action.');
        redirect('approvals.php');
    }

    $statement = $pdo->prepare(
        'SELECT la.*, s.full_name, s.email, s.superior_id, lt.leave_name
         FROM leave_applications la
         INNER JOIN staff s ON s.staff_id = la.staff_id
         INNER JOIN leave_types lt ON lt.leave_type_id = la.leave_type_id
         WHERE la.leave_id = ?'
    );
    $statement->execute([$leaveId]);
    $leave = $statement->fetch();

    $canApprove = $leave && ($leave['superior_id'] == $user['staff_id'] || is_role($user, ['admin', 'hr']));

    if (!$canApprove) {
        set_flash('error', 'You are not allowed to process this leave application.');
        redirect('approvals.php');
    }

    if ($leave['status'] !== 'Pending') {
        set_flash('error', 'Only pending leave applications can be processed.');
        redirect('approvals.php');
    }

    $update = $pdo->prepare(
        'UPDATE leave_applications
         SET status = ?, approval_remarks = ?, approved_by = ?, approved_at = NOW()
         WHERE leave_id = ?'
    );
    $update->execute([$action, $remarks, $user['staff_id'], $leaveId]);

    $subject = "Leave application {$action}";
    $message = "Dear {$leave['full_name']}, your {$leave['leave_name']} application from {$leave['start_date']} to {$leave['end_date']} has been {$action}. Remarks: " . ($remarks ?: '-');
    log_email_notification($pdo, $leaveId, $leave['email'], $subject, $message);

    set_flash('success', "Leave application {$action} and email status logged.");
    redirect('approvals.php');
}

$params = [];
$where = [];

if (!is_role($user, ['admin', 'hr'])) {
    $where[] = 's.superior_id = ?';
    $params[] = $user['staff_id'];
}
if ($dateFilter !== '') {
    $where[] = '? BETWEEN la.start_date AND la.end_date';
    $params[] = $dateFilter;
}
if ($staffFilter !== '') {
    $where[] = '(s.full_name LIKE ? OR s.staff_no LIKE ?)';
    $params[] = "%{$staffFilter}%";
    $params[] = "%{$staffFilter}%";
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$statement = $pdo->prepare(
    "SELECT la.*, s.full_name, s.staff_no, s.department, lt.leave_name
     FROM leave_applications la
     INNER JOIN staff s ON s.staff_id = la.staff_id
     INNER JOIN leave_types lt ON lt.leave_type_id = la.leave_type_id
     {$whereSql}
     ORDER BY la.created_at DESC"
);
$statement->execute($params);
$applications = $statement->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        
        <h1>Approve Leave</h1>
        <p>View applications by date or staff, then approve or reject pending requests.</p>
    </div>
</section>

<section class="content-panel">
    <form class="toolbar" method="get">
        <label>
            Date
            <input type="date" name="date" value="<?php echo e($dateFilter); ?>">
        </label>
        <label>
            Staff
            <input type="search" name="staff" value="<?php echo e($staffFilter); ?>" placeholder="Name or staff no">
        </label>
        <button class="button secondary" type="submit">Filter</button>
        <a class="button ghost" href="approvals.php">Reset</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Staff</th>
                    <th>Department</th>
                    <th>Leave</th>
                    <th>Dates</th>
                    <th>Days</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$applications): ?>
                    <tr><td colspan="7" class="empty-cell">No leave applications found.</td></tr>
                <?php endif; ?>
                <?php foreach ($applications as $application): ?>
                    <tr>
                        <td>
                            <strong><?php echo e($application['full_name']); ?></strong><br>
                            <span class="muted"><?php echo e($application['staff_no']); ?></span>
                        </td>
                        <td><?php echo e($application['department']); ?></td>
                        <td><?php echo e($application['leave_name']); ?></td>
                        <td><?php echo e(format_date($application['start_date'])); ?> to <?php echo e(format_date($application['end_date'])); ?></td>
                        <td><?php echo e($application['total_days']); ?></td>
                        <td><span class="status <?php echo e(status_class($application['status'])); ?>"><?php echo e($application['status']); ?></span></td>
                        <td>
                            <?php if ($application['status'] === 'Pending'): ?>
                                <form class="inline-action" method="post">
                                    <input type="hidden" name="leave_id" value="<?php echo e($application['leave_id']); ?>">
                                    <input type="text" name="approval_remarks" placeholder="Remarks">
                                    <button class="button small success" name="action" value="Approved" type="submit">Approve</button>
                                    <button class="button small danger" name="action" value="Rejected" type="submit">Reject</button>
                                </form>
                            <?php else: ?>
                                <span class="muted"><?php echo e($application['approval_remarks'] ?: 'Processed'); ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
