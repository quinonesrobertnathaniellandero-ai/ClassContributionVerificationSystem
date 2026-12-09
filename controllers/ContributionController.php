<?php
    if ($action === 'add_contribution_type') {
        requireRole(['teacher']);
        $title = trim((string) ($_POST['title'] ?? ''));
        $amountInput = trim((string) ($_POST['amount'] ?? ''));
        $amount = filter_var($amountInput, FILTER_VALIDATE_FLOAT);
        $deadline = (string) ($_POST['deadline'] ?? '');
        $deadlineDate = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $deadline) === 1
            ? DateTime::createFromFormat('Y-m-d', $deadline)
            : false;
        if (
            preg_match('/^.{1,150}$/u', $title) !== 1 ||
            $amount === false || $amount <= 0 || $amount > 99999999.99 ||
            preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $amountInput) !== 1 ||
            !$deadlineDate || $deadlineDate->format('Y-m-d') !== $deadline
        ) {
            flash('Enter a contribution name, a valid amount, and a valid deadline.', 'error');
            redirect('contribution_types');
        }

        $duplicate = $pdo->prepare(
            'SELECT COUNT(*) FROM contribution_types WHERE title = ? AND status IN ("pending", "approved")'
        );
        $duplicate->execute([$title]);
        if ((int) $duplicate->fetchColumn() > 0) {
            flash('A contribution with this name is already pending or approved.', 'error');
            redirect('contribution_types');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO contribution_types (title, amount, deadline, created_by) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$title, $amount, $deadline, $_SESSION['user_id']]);
        flash('Contribution submitted to the administrator for approval.');
        redirect('contribution_types');
    }

    if ($action === 'update_contribution_type') {
        requireRole(['teacher']);
        $typeId = filter_var($_POST['contribution_type_id'] ?? null, FILTER_VALIDATE_INT);
        $title = trim((string) ($_POST['title'] ?? ''));
        $amountInput = trim((string) ($_POST['amount'] ?? ''));
        $amount = filter_var($amountInput, FILTER_VALIDATE_FLOAT);
        $deadline = (string) ($_POST['deadline'] ?? '');
        $deadlineDate = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $deadline) === 1
            ? DateTime::createFromFormat('Y-m-d', $deadline)
            : false;
        if (
            !$typeId || preg_match('/^.{1,150}$/u', $title) !== 1 ||
            $amount === false || $amount <= 0 || $amount > 99999999.99 ||
            preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $amountInput) !== 1 ||
            !$deadlineDate || $deadlineDate->format('Y-m-d') !== $deadline
        ) {
            flash('Enter a contribution name, a valid amount, and a valid deadline.', 'error');
            redirect('contribution_types');
        }

        $owned = $pdo->prepare('SELECT id FROM contribution_types WHERE id = ? AND created_by = ?');
        $owned->execute([$typeId, $_SESSION['user_id']]);
        if (!$owned->fetchColumn()) {
            flash('You can only edit contributions you submitted.', 'error');
            redirect('contribution_types');
        }

        $duplicate = $pdo->prepare(
            'SELECT COUNT(*) FROM contribution_types
             WHERE title = ? AND id <> ? AND status IN ("pending", "approved")'
        );
        $duplicate->execute([$title, $typeId]);
        if ((int) $duplicate->fetchColumn() > 0) {
            flash('A contribution with this name is already pending or approved.', 'error');
            redirect('contribution_types');
        }

        $stmt = $pdo->prepare(
            'UPDATE contribution_types
             SET title = ?, amount = ?, deadline = ?, status = "pending", reviewed_by = NULL, reviewed_at = NULL
             WHERE id = ? AND created_by = ?'
        );
        $stmt->execute([$title, $amount, $deadline, $typeId, $_SESSION['user_id']]);
        flash('Contribution details updated and sent to the administrator for approval.');
        redirect('contribution_types');
    }

    if ($action === 'review_contribution_type') {
        requireRole(['admin']);
        $typeId = filter_var($_POST['contribution_type_id'] ?? null, FILTER_VALIDATE_INT);
        $decision = (string) ($_POST['status'] ?? '');
        if (!$typeId || !in_array($decision, ['approved', 'rejected'], true)) {
            flash('Invalid contribution approval request.', 'error');
            redirect('contribution_types');
        }

        $existing = $pdo->prepare('SELECT status, amount, deadline FROM contribution_types WHERE id = ?');
        $existing->execute([$typeId]);
        $type = $existing->fetch();
        if (!$type || $type['status'] !== 'pending') {
            flash('This contribution has already been reviewed or does not exist.', 'error');
            redirect('contribution_types');
        }
        if ($decision === 'approved' && ($type['amount'] === null || (float) $type['amount'] <= 0 || !$type['deadline'])) {
            flash('The teacher must add the contribution amount and deadline before approval.', 'error');
            redirect('contribution_types');
        }

        $stmt = $pdo->prepare(
            'UPDATE contribution_types SET status = ?, reviewed_by = ?, reviewed_at = NOW()
             WHERE id = ? AND status = "pending"'
        );
        $stmt->execute([$decision, $_SESSION['user_id'], $typeId]);
        flash(
            $stmt->rowCount() ? 'Contribution ' . $decision . '.' : 'This contribution has already been reviewed.',
            $stmt->rowCount() ? 'success' : 'error'
        );
        redirect('contribution_types');
    }

