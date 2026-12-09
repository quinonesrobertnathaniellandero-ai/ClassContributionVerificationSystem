<?php
    if ($action === 'review_contribution') {
        requireRole(['teacher', 'class_treasurer']);
        $contributionId = filter_var($_POST['contribution_id'] ?? null, FILTER_VALIDATE_INT);
        $newStatus = (string) ($_POST['status'] ?? '');
        if (!$contributionId || !in_array($newStatus, ['verified', 'rejected'], true)) {
            flash('Invalid contribution review request.', 'error');
            redirect('requests');
        }
        $stmt = $pdo->prepare(
            'UPDATE contributions SET status = ?, reviewed_by = ?, reviewed_at = NOW()
             WHERE id = ? AND status = "pending"'
        );
        $stmt->execute([$newStatus, $_SESSION['user_id'], $contributionId]);
        flash($stmt->rowCount() ? 'Contribution marked ' . $newStatus . '.' : 'This contribution has already been reviewed.', $stmt->rowCount() ? 'success' : 'error');
        redirect('requests');
    }

    if ($action === 'add_contribution') {
        requireRole(['parent', 'student']);
        $user = currentUser();
        $studentId = filter_var($_POST['student_id'] ?? null, FILTER_VALIDATE_INT);
        $typeId = filter_var($_POST['contribution_type_id'] ?? null, FILTER_VALIDATE_INT);
        $typeStmt = $pdo->prepare(
            'SELECT id, title, amount, deadline FROM contribution_types
             WHERE id = ? AND status = "approved" AND amount > 0 AND deadline IS NOT NULL'
        );
        $typeStmt->execute([$typeId ?: 0]);
        $approvedType = $typeStmt->fetch();
        $title = $approvedType['title'] ?? '';
        $amountInput = trim((string) ($_POST['amount'] ?? ''));
        $amount = filter_var($amountInput, FILTER_VALIDATE_FLOAT);
        $paymentDate = (string) ($_POST['payment_date'] ?? '');
        $paymentMethod = trim((string) ($_POST['payment_method'] ?? ''));
        $transactionReference = trim((string) ($_POST['transaction_reference'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));
        $date = DateTime::createFromFormat('Y-m-d', $paymentDate);
        if (!$studentId || !canAccessStudent($user, (int) $studentId) ||
            !$approvedType ||
            $amount === false || $amount <= 0 ||
            !preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/', $amountInput) ||
            !$date || $date->format('Y-m-d') !== $paymentDate) {
            flash('Please check the student, contribution type, amount, and payment date.', 'error');
            redirect('requests');
        }

        $pdo->beginTransaction();
        $studentLock = $pdo->prepare('SELECT id FROM students WHERE id = ? FOR UPDATE');
        $studentLock->execute([$studentId]);
        if (!$studentLock->fetchColumn() || !canAccessStudent($user, (int) $studentId)) {
            $pdo->rollBack();
            flash('You are not allowed to submit a request for this student.', 'error');
            redirect('requests');
        }

        $typeLock = $pdo->prepare(
            'SELECT id, title, amount, deadline FROM contribution_types
             WHERE id = ? AND status = "approved" AND amount > 0 AND deadline IS NOT NULL
             FOR UPDATE'
        );
        $typeLock->execute([$typeId]);
        $lockedType = $typeLock->fetch();
        if (!$lockedType) {
            $pdo->rollBack();
            flash('That contribution is no longer available. Please choose another one.', 'error');
            redirect('requests');
        }
        $title = $lockedType['title'];
        if ((string) $lockedType['deadline'] < date('Y-m-d')) {
            $pdo->rollBack();
            flash('The deadline for this contribution has passed. Payment requests are closed.', 'error');
            redirect('requests');
        }

        $paymentRowsStmt = $pdo->prepare(
            'SELECT status, amount FROM contributions
             WHERE student_id = ? AND status IN ("pending", "verified")
               AND (contribution_type_id = ? OR (contribution_type_id IS NULL AND title = ?))
             FOR UPDATE'
        );
        $paymentRowsStmt->execute([$studentId, $lockedType['id'], $title]);
        $verifiedAmountCents = 0;
        $hasPendingPayment = false;
        foreach ($paymentRowsStmt->fetchAll() as $paymentRow) {
            if ($paymentRow['status'] === 'pending') {
                $hasPendingPayment = true;
            } else {
                $verifiedAmountCents += (int) round((float) $paymentRow['amount'] * 100);
            }
        }
        if ($hasPendingPayment) {
            $pdo->rollBack();
            flash('A payment request for this contribution is still pending verification.', 'error');
            redirect('requests');
        }

        $dueAmountCents = (int) round((float) $lockedType['amount'] * 100);
        $remainingAmountCents = max(0, $dueAmountCents - $verifiedAmountCents);
        if ($remainingAmountCents === 0) {
            $pdo->rollBack();
            flash('This contribution has already been paid in full for this student.', 'error');
            redirect('requests');
        }
        $amountCents = (int) round((float) $amount * 100);
        if ($amountCents <= 0 || $amountCents > $remainingAmountCents) {
            $pdo->rollBack();
            flash('The amount cannot exceed the remaining balance of ' . money($remainingAmountCents / 100) . '.', 'error');
            redirect('requests');
        }

        $proofPath = null;
        if (isset($_FILES['proof']) && $_FILES['proof']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['proof'];
            if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > MAX_PROOF_SIZE) {
                $pdo->rollBack();
                flash('The proof upload failed or exceeds the 5 MB limit.', 'error');
                redirect('requests');
            }
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
            if (!isset($extensions[$mime])) {
                $pdo->rollBack();
                flash('Proof must be a JPG, PNG, WebP, or PDF file.', 'error');
                redirect('requests');
            }
            $uploadDirectory = APP_ROOT . '/uploads';
            if (!is_dir($uploadDirectory)) {
                $pdo->rollBack();
                flash('The proof upload folder is missing. Create the uploads folder and try again.', 'error');
                redirect('requests');
            }
            $filename = bin2hex(random_bytes(20)) . '.' . $extensions[$mime];
            if (!move_uploaded_file($file['tmp_name'], $uploadDirectory . '/' . $filename)) {
                $pdo->rollBack();
                flash('Could not save the proof file. Check uploads folder permissions and try again.', 'error');
                redirect('requests');
            }
            $proofPath = 'uploads/' . $filename;
        }
        $stmt = $pdo->prepare(
            'INSERT INTO contributions (student_id, submitted_by, contribution_type_id, title, amount, payment_date, payment_method, transaction_reference, message, proof_path)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        try {
            $stmt->execute([$studentId, $user['id'], $lockedType['id'], $title, number_format($amountCents / 100, 2, '.', ''), $paymentDate, $paymentMethod, $transactionReference, $message, $proofPath]);
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($proofPath !== null && is_file(APP_ROOT . '/' . $proofPath) && !unlink(APP_ROOT . '/' . $proofPath)) {
                error_log('Could not remove a payment proof after a failed contribution insert.');
            }
            throw $exception;
        }
        $pdo->commit();
        flash('Verification request submitted successfully.');
        redirect('history');
    }