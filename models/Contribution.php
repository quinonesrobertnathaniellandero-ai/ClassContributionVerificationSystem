<?php
function contributionQuery(array $user, ?string $status = null, ?int $typeId = null, ?string $typeTitle = null): array
{
    $sql = 'SELECT c.*, s.full_name AS student_name, s.student_no, s.course, s.section, u.full_name AS submitted_by_name
            FROM contributions c
            INNER JOIN students s ON s.id = c.student_id
            INNER JOIN users u ON u.id = c.submitted_by';
    $params = [];
    $conditions = [];
    if ($user['role'] === 'parent') {
        $sql .= ' INNER JOIN student_parents sp ON sp.student_id = s.id';
        $conditions[] = 'sp.parent_id = ?';
        $params[] = $user['id'];
    } elseif ($user['role'] === 'student') {
        $conditions[] = 's.user_id = ?';
        $params[] = $user['id'];
    }
    if ($status !== null) {
        $conditions[] = 'c.status = ?';
        $params[] = $status;
    }
    if ($typeId !== null && $typeTitle !== null) {
        $conditions[] = '(c.contribution_type_id = ? OR (c.contribution_type_id IS NULL AND c.title = ?))';
        $params[] = $typeId;
        $params[] = $typeTitle;
    }
    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= ' ORDER BY c.created_at DESC, c.id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function statusLabel(string $status): string
{
    return match ($status) {
        'not_verified' => 'Not verified',
        'rejected' => 'Rejected',
        default => ucfirst($status),
    };
}

function statusClass(string $status): string
{
    return match ($status) {
        'verified', 'approved' => 'status-success',
        'pending' => 'status-pending',
        'rejected', 'not_verified' => 'status-danger',
        default => '',
    };
}

function money(string|float $amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

function formatDate(string $date): string
{
    return date('M j, Y', strtotime($date));
}

