<?php
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect($path)
{
    header("Location: {$path}");
    exit;
}

function set_flash($type, $message)
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash()
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function calculate_leave_days($startDate, $endDate)
{
    $start = new DateTime($startDate);
    $end = new DateTime($endDate);

    if ($end < $start) {
        return 0;
    }

    return $start->diff($end)->days + 1;
}

function status_class($status)
{
    $map = [
        'Pending' => 'status-pending',
        'Approved' => 'status-approved',
        'Rejected' => 'status-rejected',
    ];

    return $map[$status] ?? 'status-muted';
}

function format_date($date)
{
    if (!$date) {
        return '-';
    }

    return date('d M Y', strtotime($date));
}

function format_datetime($date)
{
    if (!$date) {
        return '-';
    }

    return date('d M Y, h:i A', strtotime($date));
}

function password_hash_for_las($password)
{
    return hash('sha256', $password);
}

function password_matches_las($password, $storedHash)
{
    return hash_equals(strtolower($storedHash), password_hash_for_las($password));
}

function count_rows($pdo, $sql, $params = [])
{
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    return (int) $statement->fetchColumn();
}

function log_email_notification($pdo, $leaveId, $recipientEmail, $subject, $message)
{
    $statement = $pdo->prepare(
        'INSERT INTO email_notifications (leave_id, recipient_email, subject, message, status)
         VALUES (?, ?, ?, ?, ?)'
    );
    $statement->execute([$leaveId, $recipientEmail, $subject, $message, 'Sent']);
}
?>
