<?php
function getStudentsFor(array $user): array
{
    $sql = 'SELECT s.* FROM students s';
    $params = [];
    if ($user['role'] === 'parent') {
        $sql .= ' INNER JOIN student_parents sp ON sp.student_id = s.id WHERE sp.parent_id = ?';
        $params[] = $user['id'];
    } elseif ($user['role'] === 'student') {
        $sql = 'SELECT s.*,
                       (SELECT GROUP_CONCAT(DISTINCT linked_parent.full_name ORDER BY linked_parent.full_name SEPARATOR ", ")
                        FROM student_parents sp
                        INNER JOIN users linked_parent
                          ON linked_parent.id = sp.parent_id
                         AND linked_parent.role = "parent"
                         AND linked_parent.status = "approved"
                        WHERE sp.student_id = s.id) AS linked_parent_names
                FROM students s';
        $sql .= ' WHERE s.user_id = ?';
        $params[] = $user['id'];
    } elseif (!in_array($user['role'], ['teacher', 'class_treasurer', 'admin'], true)) {
        return [];
    }
    $sql .= ' ORDER BY s.full_name';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function paymentSummaryForStudents(array $students): array
{
    $summary = [
        'students' => [],
        'types' => [],
        'totals' => ['due' => 0.0, 'paid' => 0.0, 'pending' => 0.0, 'balance' => 0.0],
    ];
    if (!$students) {
        return $summary;
    }

    $pdo = db();
    $types = $pdo->query(
        'SELECT id, title, amount, deadline FROM contribution_types
         WHERE status = "approved" AND amount > 0 AND deadline IS NOT NULL ORDER BY title'
    )->fetchAll();
    $normalizeTitle = static function (string $title): string {
        return function_exists('mb_strtolower') ? mb_strtolower($title, 'UTF-8') : strtolower($title);
    };
    $typeIdsByTitle = [];
    foreach ($types as $type) {
        $typeId = (int) $type['id'];
        $summary['types'][] = $type;
        $typeIdsByTitle[$normalizeTitle((string) $type['title'])][] = $typeId;
    }

    $studentIds = [];
    $paymentsByStudentType = [];
    foreach ($students as $student) {
        $studentId = (int) $student['id'];
        $studentIds[] = $studentId;
        $summary['students'][$studentId] = [
            'student_id' => $studentId,
            'student_name' => (string) $student['full_name'],
            'due' => 0.0,
            'paid' => 0.0,
            'pending' => 0.0,
            'balance' => 0.0,
            'types' => [],
        ];
        foreach ($types as $type) {
            $typeId = (int) $type['id'];
            $paymentsByStudentType[$studentId][$typeId] = [
                'verified' => 0.0,
                'pending' => 0.0,
                'has_pending' => false,
            ];
        }
    }

    $placeholders = implode(', ', array_fill(0, count($studentIds), '?'));
    $paymentStmt = $pdo->prepare(
        'SELECT student_id, contribution_type_id, title, status, SUM(amount) AS amount
         FROM contributions
         WHERE student_id IN (' . $placeholders . ') AND status IN ("pending", "verified")
         GROUP BY student_id, contribution_type_id, title, status'
    );
    $paymentStmt->execute($studentIds);
    foreach ($paymentStmt->fetchAll() as $payment) {
        $studentId = (int) $payment['student_id'];
        $status = (string) $payment['status'];
        $amount = (float) $payment['amount'];
        if ($status === 'verified') {
            $summary['students'][$studentId]['paid'] += $amount;
        } else {
            $summary['students'][$studentId]['pending'] += $amount;
        }

        $typeIds = $payment['contribution_type_id'] !== null
            ? [(int) $payment['contribution_type_id']]
            : ($typeIdsByTitle[$normalizeTitle((string) $payment['title'])] ?? []);
        foreach ($typeIds as $typeId) {
            if (isset($paymentsByStudentType[$studentId][$typeId])) {
                $paymentsByStudentType[$studentId][$typeId][$status] += $amount;
                if ($status === 'pending') {
                    $paymentsByStudentType[$studentId][$typeId]['has_pending'] = true;
                }
            }
        }
    }

    $today = date('Y-m-d');
    foreach ($summary['students'] as $studentId => &$studentSummary) {
        foreach ($types as $type) {
            $typeId = (int) $type['id'];
            $due = (float) $type['amount'];
            $verified = $paymentsByStudentType[$studentId][$typeId]['verified'];
            $pending = $paymentsByStudentType[$studentId][$typeId]['pending'];
            $remaining = max(0.0, round($due - $verified - $pending, 2));
            $expired = (string) $type['deadline'] < $today;
            $hasPending = $paymentsByStudentType[$studentId][$typeId]['has_pending'];
            $isPaid = $verified >= $due;
            $studentSummary['types'][$typeId] = [
                'remaining' => number_format($remaining, 2, '.', ''),
                'expired' => $expired,
                'pending' => $hasPending,
                'paid' => $isPaid,
                'disabled' => $expired || $hasPending || $isPaid,
            ];
            $studentSummary['due'] += $due;
            $studentSummary['balance'] += $remaining;
        }

        $studentSummary['due'] = round($studentSummary['due'], 2);
        $studentSummary['paid'] = round($studentSummary['paid'], 2);
        $studentSummary['pending'] = round($studentSummary['pending'], 2);
        $studentSummary['balance'] = round($studentSummary['balance'], 2);
        $summary['totals']['due'] += $studentSummary['due'];
        $summary['totals']['paid'] += $studentSummary['paid'];
        $summary['totals']['pending'] += $studentSummary['pending'];
        $summary['totals']['balance'] += $studentSummary['balance'];
    }
    unset($studentSummary);

    foreach ($summary['totals'] as $key => $amount) {
        $summary['totals'][$key] = round($amount, 2);
    }
    return $summary;
}

function canAccessStudent(array $user, int $studentId): bool
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM students s
         LEFT JOIN student_parents sp ON sp.student_id = s.id AND sp.parent_id = ?
         WHERE s.id = ? AND (? IN ('teacher', 'class_treasurer', 'admin') OR sp.parent_id IS NOT NULL OR s.user_id = ?)"
    );
    $stmt->execute([$user['id'], $studentId, $user['role'], $user['id']]);
    return (int) $stmt->fetchColumn() > 0;
}

