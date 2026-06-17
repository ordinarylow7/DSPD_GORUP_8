<?php
require_once __DIR__ . '/includes/auth.php';
require_login($pdo);

$user = logged_in_user($pdo);
$pageTitle = 'Dashboard';

$myLeaveCount = count_rows($pdo, 'SELECT COUNT(*) FROM leave_applications WHERE staff_id = ?', [$user['staff_id']]);
$pendingMyLeave = count_rows($pdo, 'SELECT COUNT(*) FROM leave_applications WHERE staff_id = ? AND status = ?', [$user['staff_id'], 'Pending']);
$staffCount = count_rows($pdo, 'SELECT COUNT(*) FROM staff WHERE status = ?', ['active']);
$pendingApprovalCount = count_rows(
    $pdo,
    'SELECT COUNT(*) FROM leave_applications la
     INNER JOIN staff s ON s.staff_id = la.staff_id
     WHERE la.status = ? AND (s.superior_id = ? OR ? IN ("admin", "hr"))',
    ['Pending', $user['staff_id'], $user['role']]
);

$recentStatement = $pdo->prepare(
    'SELECT la.*, lt.leave_name
     FROM leave_applications la
     INNER JOIN leave_types lt ON lt.leave_type_id = la.leave_type_id
     WHERE la.staff_id = ?
     ORDER BY la.created_at DESC
     LIMIT 5'
);
$recentStatement->execute([$user['staff_id']]);
$recentLeaves = $recentStatement->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Dashboard</p>
        <h1>Hello, <?php echo e($user['full_name']); ?></h1>
        <p><?php echo e($user['department']); ?> | <?php echo e(ucfirst($user['role'])); ?></p>
    </div>
    <a class="button primary" href="apply_leave.php">Apply Leave</a>
</section>

<section class="stats-grid">
    <article class="stat-card">
        <span>My Applications</span>
        <strong><?php echo e($myLeaveCount); ?></strong>
    </article>
    <article class="stat-card">
        <span>My Pending Leave</span>
        <strong><?php echo e($pendingMyLeave); ?></strong>
    </article>
    <article class="stat-card">
        <span>Pending Approval</span>
        <strong><?php echo e($pendingApprovalCount); ?></strong>
    </article>
    <article class="stat-card">
        <span>Active Staff</span>
        <strong><?php echo e($staffCount); ?></strong>
    </article>
</section>

<section class="content-panel">
    <div class="panel-title">
        <h2>Recent Leave Applications</h2>
        <a href="leave_history.php">View all</a>
    </div>

    <?php if (!$recentLeaves): ?>
        <p class="empty-state">No leave applications submitted yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Dates</th>
                        <th>Days</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentLeaves as $leave): ?>
                        <tr>
                            <td><?php echo e($leave['leave_name']); ?></td>
                            <td><?php echo e(format_date($leave['start_date'])); ?> to <?php echo e(format_date($leave['end_date'])); ?></td>
                            <td><?php echo e($leave['total_days']); ?></td>
                            <td><span class="status <?php echo e(status_class($leave['status'])); ?>"><?php echo e($leave['status']); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
