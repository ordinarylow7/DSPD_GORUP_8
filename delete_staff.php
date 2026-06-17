<?php
require_once __DIR__ . '/includes/auth.php';

require_login($pdo);
require_role($pdo, ['admin', 'hr']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('manage_staff.php');
}

$staffId = (int) ($_POST['staff_id'] ?? 0);
$currentUserId = (int) ($_SESSION['staff_id'] ?? 0);

if ($staffId <= 0 || $staffId === $currentUserId) {
    set_flash('error', 'Invalid staff record. You cannot delete your own account.');
    redirect('manage_staff.php');
}

try {
    // Make sure the staff record exists before deleting.
    $check = $pdo->prepare('SELECT staff_id, full_name FROM staff WHERE staff_id = ?');
    $check->execute([$staffId]);
    $staff = $check->fetch();

    if (!$staff) {
        set_flash('error', 'Staff record not found. It may have already been deleted.');
        redirect('manage_staff.php');
    }

    /*
       Permanent delete:
       - Removes the staff row from phpMyAdmin.
       - Related leave_applications will be deleted automatically because the database uses ON DELETE CASCADE.
       - Staff who use this person as superior will have superior_id set to NULL because the database uses ON DELETE SET NULL.
    */
    $statement = $pdo->prepare('DELETE FROM staff WHERE staff_id = ?');
    $statement->execute([$staffId]);

    set_flash('success', 'Staff record permanently deleted from the database.');
} catch (PDOException $e) {
    set_flash('error', 'Unable to delete staff record: ' . $e->getMessage());
}

redirect('manage_staff.php');
?>
