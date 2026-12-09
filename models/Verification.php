<?php
function contributionPaymentRoster(int $typeId, string $typeTitle, float $dueAmount): array
{
    $matchType = '(c.contribution_type_id = ? OR (c.contribution_type_id IS NULL AND c.title = ?))';
    $latestMatchType = '(latest.contribution_type_id = ? OR (latest.contribution_type_id IS NULL AND latest.title = ?))';
    $stmt = db()->prepare(
        'SELECT s.id, s.full_name, s.student_no, s.course, s.section,
                COALESCE(SUM(CASE WHEN c.status = "verified" THEN c.amount ELSE 0 END), 0) AS verified_amount,
                COALESCE(SUM(CASE WHEN c.status = "pending" THEN c.amount ELSE 0 END), 0) AS pending_amount,
                MAX(CASE WHEN c.status = "pending" THEN 1 ELSE 0 END) AS has_pending,
                (SELECT latest.status
                 FROM contributions latest
                 WHERE latest.student_id = s.id AND ' . $latestMatchType . '
                 ORDER BY latest.created_at DESC, latest.id DESC
                 LIMIT 1) AS latest_request_status
         FROM students s
         LEFT JOIN contributions c
           ON c.student_id = s.id AND ' . $matchType . '
         GROUP BY s.id, s.full_name, s.student_no, s.course, s.section
         ORDER BY s.full_name'
    );
    $stmt->execute([$typeId, $typeTitle, $typeId, $typeTitle]);
    $roster = $stmt->fetchAll();

    foreach ($roster as &$student) {
        $verifiedAmount = round((float) $student['verified_amount'], 2);
        $pendingAmount = round((float) $student['pending_amount'], 2);
        $student['verified_amount'] = $verifiedAmount;
        $student['pending_amount'] = $pendingAmount;
        $student['balance'] = max(0.0, round($dueAmount - $verifiedAmount - $pendingAmount, 2));
        $student['payment_state'] = $verifiedAmount >= $dueAmount
            ? 'paid'
            : ($verifiedAmount > 0 ? 'partial' : 'unpaid');
    }
    unset($student);

    return $roster;
}

function getContribution(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT c.*, s.full_name AS student_name, s.student_no, s.course, s.section, s.parent_name
         FROM contributions c INNER JOIN students s ON s.id = c.student_id WHERE c.id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

