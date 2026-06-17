<?php
require_once __DIR__ . '/includes/auth.php';
require_login($pdo);

$user = logged_in_user($pdo);
$pageTitle = 'Apply Leave';
$errors = [];

$types = $pdo->query('SELECT * FROM leave_types ORDER BY leave_name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leaveTypeId = (int) ($_POST['leave_type_id'] ?? 0);
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    $totalDays = 0;

    if (!$leaveTypeId) {
        $errors[] = 'Please select a leave type.';
    }
    if (!$startDate || !$endDate) {
        $errors[] = 'Please select start and end date.';
    }
    if ($startDate && $endDate) {
        $totalDays = calculate_leave_days($startDate, $endDate);
        if ($totalDays < 1) {
            $errors[] = 'End date must be the same as or later than start date.';
        }
    }
    if ($reason === '') {
        $errors[] = 'Please enter a reason.';
    }

    if (!$errors) {
        $statement = $pdo->prepare(
            'INSERT INTO leave_applications
             (staff_id, leave_type_id, start_date, end_date, total_days, reason, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $user['staff_id'],
            $leaveTypeId,
            $startDate,
            $endDate,
            $totalDays,
            $reason,
            'Pending',
        ]);

        set_flash('success', 'Leave application submitted successfully.');
        redirect('leave_status.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        
        <h1>Apply Leave</h1>
        <p>Submit a leave request to your assigned superior.</p>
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
            Leave Type
            <select name="leave_type_id" required>
                <option value="">Select leave type</option>
                <?php foreach ($types as $type): ?>
                    <option value="<?php echo e($type['leave_type_id']); ?>" <?php echo (($_POST['leave_type_id'] ?? '') == $type['leave_type_id']) ? 'selected' : ''; ?>>
                        <?php echo e($type['leave_name']); ?> (<?php echo e($type['default_days']); ?> days)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Start Date
            <input type="date" name="start_date" data-start-date value="<?php echo e($_POST['start_date'] ?? ''); ?>" required>
        </label>
        <label>
            End Date
            <input type="date" name="end_date" data-end-date value="<?php echo e($_POST['end_date'] ?? ''); ?>" required>
        </label>
        <label>
            Total Days
            <input type="number" data-total-days value="<?php echo e($totalDays ?? ''); ?>" readonly>
        </label>
        <label class="span-2">
            Reason
            <textarea name="reason" rows="5" required><?php echo e($_POST['reason'] ?? ''); ?></textarea>
        </label>
        <div class="form-actions span-2">
            <button class="button primary" type="submit">Submit Application</button>
            <a class="button secondary" href="dashboard.php">Cancel</a>
        </div>
    </form>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
