<?php
    if ($action === 'request_password_reset') {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('Enter a valid email address.', 'error');
            redirect('forgot_password');
        }

        try {
            $mailSettings = passwordResetMailSettings();
        } catch (RuntimeException $exception) {
            error_log('Password reset email configuration error: ' . $exception->getMessage());
            flash('Password reset email is not configured. Please contact the system administrator.', 'error');
            redirect('forgot_password');
        }
        if (!passwordResetMailIsConfigured($mailSettings)) {
            flash('Password reset email is not configured. Please contact the system administrator.', 'error');
            redirect('forgot_password');
        }

        $genericMessage = 'If that email belongs to an eligible account, reset instructions will be sent.';
        $stmt = $pdo->prepare('SELECT id, email, full_name FROM users WHERE email = ? AND role <> "admin" AND status = "approved" LIMIT 1');
        $stmt->execute([$email]);
        $account = $stmt->fetch();
        if (!$account) {
            flash($genericMessage);
            redirect('forgot_password');
        }

        $rateLimit = $pdo->prepare(
            'SELECT COUNT(*) FROM password_reset_tokens
             WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
        );
        $rateLimit->execute([$account['id']]);
        if ((int) $rateLimit->fetchColumn() >= 3) {
            flash($genericMessage);
            redirect('forgot_password');
        }

        $pdo->exec('DELETE FROM password_reset_tokens WHERE expires_at < NOW() OR created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)');
        $token = bin2hex(random_bytes(32));
        $insertToken = $pdo->prepare(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))'
        );
        $insertToken->execute([$account['id'], hash('sha256', $token)]);
        $tokenId = (int) $pdo->lastInsertId();

        try {
            $resetUrl = passwordResetUrl($token, $mailSettings);
            sendPasswordResetEmail($account['email'], $account['full_name'], $resetUrl, $mailSettings);
        } catch (PHPMailer\PHPMailer\Exception | RuntimeException $exception) {
            $invalidateToken = $pdo->prepare('UPDATE password_reset_tokens SET invalidated_at = NOW() WHERE id = ?');
            $invalidateToken->execute([$tokenId]);
            error_log('Password reset email delivery failed: ' . $exception->getMessage());
            flash($genericMessage);
            redirect('forgot_password');
        }

        $invalidatePrevious = $pdo->prepare(
            'UPDATE password_reset_tokens
             SET invalidated_at = NOW()
             WHERE user_id = ? AND id <> ? AND consumed_at IS NULL AND invalidated_at IS NULL'
        );
        $invalidatePrevious->execute([$account['id'], $tokenId]);
        flash($genericMessage);
        redirect('forgot_password');
    }

    if ($action === 'reset_password') {
        $token = strtolower(trim((string) ($_POST['token'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');
        if (strlen($password) < 8 || !hash_equals($password, $passwordConfirmation)) {
            flash('Use at least 8 characters and make sure both passwords match.', 'error');
            header('Location: index.php?page=reset_password&token=' . rawurlencode($token));
            exit;
        }
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            flash('This password reset link is invalid or expired. Request a new one.');
            redirect('forgot_password');
        }

        $pdo->beginTransaction();
        $tokenStmt = $pdo->prepare(
            'SELECT pr.id, pr.user_id
             FROM password_reset_tokens pr
             INNER JOIN users u ON u.id = pr.user_id
             WHERE pr.token_hash = ? AND pr.expires_at > NOW()
               AND pr.consumed_at IS NULL AND pr.invalidated_at IS NULL
               AND u.role <> "admin" AND u.status = "approved"
             LIMIT 1 FOR UPDATE'
        );
        $tokenStmt->execute([hash('sha256', $token)]);
        $reset = $tokenStmt->fetch();
        if (!$reset) {
            $pdo->rollBack();
            flash('This password reset link is invalid or expired. Request a new one.', 'error');
            redirect('forgot_password');
        }

        $updatePassword = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ? AND role <> "admin" AND status = "approved"');
        $updatePassword->execute([password_hash($password, PASSWORD_DEFAULT), $reset['user_id']]);
        if ($updatePassword->rowCount() !== 1) {
            $pdo->rollBack();
            flash('This password reset link is invalid or expired. Request a new one.', 'error');
            redirect('forgot_password');
        }

        $consumeToken = $pdo->prepare('UPDATE password_reset_tokens SET consumed_at = NOW() WHERE id = ?');
        $consumeToken->execute([$reset['id']]);
        $invalidateTokens = $pdo->prepare(
            'UPDATE password_reset_tokens
             SET invalidated_at = NOW()
             WHERE user_id = ? AND id <> ? AND consumed_at IS NULL AND invalidated_at IS NULL'
        );
        $invalidateTokens->execute([$reset['user_id'], $reset['id']]);
        $pdo->commit();
        flash('Your password has been reset. You can now sign in.');
        redirect('login');
    }

    if ($action === 'login') {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $stmt = $pdo->prepare('SELECT id, email, role, password_hash, status FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $account = $stmt->fetch();
        $passwordValid = $account && password_verify($password, $account['password_hash']);
        $demoEmails = [
            'admin@school.edu',
            'quinones.teacher@school.edu',
            'quinones.parent@gmail.com',
            'quinones.student@school.edu',
            'treasurer.gomez@school.edu',
        ];
        if (
            !$passwordValid &&
            $account &&
            hash_equals('password', $password) &&
            in_array($account['email'], $demoEmails, true) &&
            $account['password_hash'] === LEGACY_DEMO_PASSWORD_HASH
        ) {
            $upgrade = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ? AND password_hash = ?');
            $upgrade->execute([DEMO_PASSWORD_HASH, $account['id'], LEGACY_DEMO_PASSWORD_HASH]);
            $passwordValid = $upgrade->rowCount() === 1;
        }
        if (!$account || !$passwordValid) {
            flash('The email or password is incorrect.', 'error');
            redirect('login');
        }
        if ($account['status'] !== 'approved') {
            $reviewerLabel = $account['role'] === 'teacher' ? 'the administrator' : 'a teacher';
            flash('Your account is ' . $account['status'] . '. Please contact ' . $reviewerLabel . '.', 'error');
            redirect('login');
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $account['id'];
        unset($_SESSION['csrf_token']);
        redirect();
    }

    if ($action === 'register') {
        $name = trim((string) ($_POST['full_name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');
        $role = (string) ($_POST['role'] ?? '');
        $reference = trim((string) ($_POST['reference_no'] ?? ''));
        $department = trim((string) ($_POST['course_department'] ?? ''));
        if (!hash_equals($password, $passwordConfirmation)) {
            flash('Passwords do not match.', 'error');
            redirect('register');
        }
        $validRoleDetails = match ($role) {
            'student' => $reference !== '' && $department !== '',
            'parent' => $reference !== '',
            'class_treasurer' => $reference !== '' && $department !== '',
            'teacher' => true,
            default => false,
        };
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 ||
            !$validRoleDetails ||
            !in_array($role, ['parent', 'student', 'teacher', 'class_treasurer'], true)) {
            flash('Complete the required fields for your account type. Student and treasurer accounts need an ID and course/class section; parents need the student ID.', 'error');
            redirect('register');
        }
        $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role, status, reference_no, course_department) VALUES (?, ?, ?, ?, "pending", ?, ?)');
        try {
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $reference, $department]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                flash('An account with that email address already exists.', 'error');
                redirect('register');
            }
            throw $exception;
        }
        $reviewerLabel = $role === 'teacher' ? 'an administrator' : 'a teacher';
        flash('Registration submitted. You can sign in after ' . $reviewerLabel . ' approves your account.');
        redirect('login');
    }

    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        header('Location: index.php?page=login');
        exit;
    }

