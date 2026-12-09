<?php
    if ($action === 'approve_user' || $action === 'reject_user') {
        requireRole(['admin', 'teacher']);
        $reviewer = currentUser();
        $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $newStatus = $action === 'approve_user' ? 'approved' : 'rejected';
        if (!$reviewer) {
            redirect('login');
        }
        if (!$userId) {
            flash('Invalid registration request.', 'error');
            redirect();
        }
        $pdo->beginTransaction();
        $pendingUserStmt = $pdo->prepare('SELECT * FROM users WHERE id = ? AND status = "pending" FOR UPDATE');
        $pendingUserStmt->execute([$userId]);
        $applicant = $pendingUserStmt->fetch();
        if (!$applicant) {
            $pdo->rollBack();
            flash('This registration request has already been reviewed.', 'error');
            redirect();
        }
        $allowedRoles = $reviewer['role'] === 'admin'
            ? ['teacher']
            : ['student', 'parent', 'class_treasurer'];
        if (!in_array($applicant['role'], $allowedRoles, true)) {
            $pdo->rollBack();
            flash('You are not allowed to review this type of registration.', 'error');
            redirect();
        }
        $stmt = $pdo->prepare('UPDATE users SET status = ? WHERE id = ? AND role = ? AND status = "pending"');
        $stmt->execute([$newStatus, $userId, $applicant['role']]);
        $registrationUpdated = $stmt->rowCount() > 0;
        if ($registrationUpdated && $newStatus === 'approved') {
            if ($applicant && $applicant['role'] === 'parent') {
                $studentStmt = $pdo->prepare('SELECT id FROM students WHERE student_no = ?');
                $studentStmt->execute([$applicant['reference_no']]);
                $studentId = $studentStmt->fetchColumn();
                if (!$studentId) {
                    $pdo->rollBack();
                    flash('No student record matches the student ID entered by this parent. Check the ID and approve the student account first.', 'error');
                    redirect();
                }
                $linkStmt = $pdo->prepare('INSERT IGNORE INTO student_parents (student_id, parent_id) VALUES (?, ?)');
                $linkStmt->execute([$studentId, $applicant['id']]);
            } elseif ($applicant && $applicant['role'] === 'student') {
                $courseAndSection = explode(' - ', $applicant['course_department'], 2);
                $existingStudentStmt = $pdo->prepare('SELECT id, user_id FROM students WHERE student_no = ?');
                $existingStudentStmt->execute([$applicant['reference_no']]);
                $existingStudent = $existingStudentStmt->fetch();
                if ($existingStudent && $existingStudent['user_id'] !== null && (int) $existingStudent['user_id'] !== (int) $applicant['id']) {
                    $pdo->rollBack();
                    flash('That student ID is already linked to another account. Check the ID before approving this registration.', 'error');
                    redirect();
                }
                if ($existingStudent) {
                    $studentStmt = $pdo->prepare(
                        'UPDATE students SET user_id = ?, full_name = ?, course = ?, section = ? WHERE id = ?'
                    );
                    $studentStmt->execute([
                        $applicant['id'],
                        $applicant['full_name'],
                        $courseAndSection[0] !== '' ? $courseAndSection[0] : 'Course not specified',
                        $courseAndSection[1] ?? '',
                        $existingStudent['id'],
                    ]);
                } else {
                    $studentStmt = $pdo->prepare(
                        'INSERT INTO students (user_id, student_no, full_name, course, section, parent_name)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $studentStmt->execute([
                        $applicant['id'],
                        $applicant['reference_no'],
                        $applicant['full_name'],
                        $courseAndSection[0] !== '' ? $courseAndSection[0] : 'Course not specified',
                        $courseAndSection[1] ?? '',
                        '',
                    ]);
                }
            }
        }
        $pdo->commit();
        flash($registrationUpdated ? 'Registration ' . $newStatus . '.' : 'This registration request has already been reviewed.', $registrationUpdated ? 'success' : 'error');
        redirect();
    }

