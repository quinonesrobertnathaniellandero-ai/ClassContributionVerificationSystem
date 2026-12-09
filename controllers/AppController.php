<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
    'path' => '/',
]);
session_start();
require APP_ROOT . '/config.php';
require APP_ROOT . '/vendor/autoload.php';
require APP_ROOT . '/models/PasswordResetMailer.php';
require APP_ROOT . '/models/User.php';
require APP_ROOT . '/models/Contribution.php';
require APP_ROOT . '/models/Verification.php';
require APP_ROOT . '/views/includes/helpers.php';

try {
    $pdo = db();
} catch (PDOException $exception) {
    http_response_code(503);
    $databaseUnavailable = true;
}

if (isset($databaseUnavailable)) {
    ?>
    <!doctype html>
    <html lang="en">
    <head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Database setup needed</title><link rel="icon" type="image/png" href="assets/images/class-contribution-emblem.png?v=1"><link rel="stylesheet" href="assets/css/app.css?v=20"></head>
    <body class="login-page"><a class="skip-link" href="#main-content">Skip to main content</a><main class="login-card" id="main-content" tabindex="-1"><img class="brand-mark brand-mark-image" src="assets/images/class-contribution-emblem.png" alt="" aria-hidden="true"><p class="eyebrow">CLASS CONTRIBUTION</p><h1>Database setup needed</h1><p class="muted">Start Apache and MySQL in XAMPP, then import <code>schema.sql</code> in phpMyAdmin. Check the database settings in <code>config.php</code> if the database has a different name or password.</p><a class="button button-primary full-width" href="index.php">Try again</a></main></body>
    </html>
    <?php
    exit;
}

$page = (string) ($_GET['page'] ?? 'home');
$allowedPages = ['home', 'login', 'register', 'forgot_password', 'reset_password', 'students', 'teachers', 'class_treasurers', 'parents', 'contribution_types', 'requests', 'history', 'profile', 'review'];
if (!in_array($page, $allowedPages, true)) {
    $page = 'home';
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string) ($_POST['action'] ?? '');

    require APP_ROOT . '/controllers/AuthController.php';
    require APP_ROOT . '/controllers/UserController.php';
    require APP_ROOT . '/controllers/ContributionController.php';
    require APP_ROOT . '/controllers/VerificationController.php';
}

$user = currentUser();
$flash = getFlash();
if (!$user && !in_array($page, ['home', 'login', 'register', 'forgot_password', 'reset_password'], true)) {
    $page = 'login';
}
if ($user && in_array($page, ['login', 'register', 'forgot_password', 'reset_password'], true)) {
    redirect();
}

if ($page === 'students' && $user && !in_array($user['role'], ['parent', 'student', 'teacher', 'class_treasurer', 'admin'], true)) {
    redirect();
}
if (in_array($page, ['teachers', 'class_treasurers', 'parents'], true) && $user && $user['role'] !== 'admin') {
    redirect();
}
if ($page === 'contribution_types' && $user && !in_array($user['role'], ['teacher', 'admin'], true)) {
    redirect();
}
if ($page === 'requests' && $user && !in_array($user['role'], ['parent', 'student', 'teacher', 'class_treasurer'], true)) {
    redirect();
}

$students = $user ? getStudentsFor($user) : [];
$paymentSummary = [
    'students' => [],
    'types' => [],
    'totals' => ['due' => 0.0, 'paid' => 0.0, 'pending' => 0.0, 'balance' => 0.0],
];
if ($user && in_array($user['role'], ['parent', 'student'], true) && in_array($page, ['home', 'requests'], true)) {
    $paymentSummary = paymentSummaryForStudents($students);
}
$approvedContributionTypes = $page === 'requests' ? $paymentSummary['types'] : [];
$historyIsVerifier = $user && in_array($user['role'], ['teacher', 'class_treasurer'], true);
$historyRecordStatus = isset($_GET['status']) && in_array($_GET['status'], ['verified', 'pending', 'not_verified', 'rejected'], true)
    ? (string) $_GET['status']
    : '';
$historyPaymentState = isset($_GET['payment_state']) && in_array($_GET['payment_state'], ['paid', 'partial', 'unpaid', 'pending', 'rejected', 'not_verified'], true)
    ? (string) $_GET['payment_state']
    : 'all';
$historyTypes = [];
$historySelectedType = null;
$historyTypeId = null;
$studentPaymentRoster = [];
$contributions = [];
if ($user && $page === 'history') {
    if ($historyIsVerifier) {
        $historyTypes = $pdo->query(
            'SELECT id, title, amount, deadline FROM contribution_types
             WHERE status = "approved" AND amount > 0 AND deadline IS NOT NULL ORDER BY title'
        )->fetchAll();
        $requestedTypeId = filter_var($_GET['contribution_type_id'] ?? null, FILTER_VALIDATE_INT);
        foreach ($historyTypes as $type) {
            if ($requestedTypeId && (int) $type['id'] === $requestedTypeId) {
                $historySelectedType = $type;
                $historyTypeId = (int) $type['id'];
                break;
            }
        }
        if ($historySelectedType) {
            $studentPaymentRoster = contributionPaymentRoster(
                $historyTypeId,
                (string) $historySelectedType['title'],
                (float) $historySelectedType['amount']
            );
            $studentPaymentRoster = array_values(array_filter(
                $studentPaymentRoster,
                static function (array $student) use ($historyPaymentState): bool {
                    return match ($historyPaymentState) {
                        'paid' => $student['payment_state'] === 'paid',
                        'partial' => $student['payment_state'] === 'partial',
                        'unpaid' => $student['payment_state'] === 'unpaid',
                        'pending' => (bool) $student['has_pending'],
                        'rejected' => $student['latest_request_status'] === 'rejected',
                        'not_verified' => $student['latest_request_status'] === 'not_verified',
                        default => true,
                    };
                }
            ));
        }
    }

    $contributions = contributionQuery(
        $user,
        $historyRecordStatus !== '' ? $historyRecordStatus : null,
        $historyTypeId,
        $historySelectedType ? (string) $historySelectedType['title'] : null
    );
}
$historyFilterParams = ['page' => 'history'];
if ($historyIsVerifier && $historyTypeId !== null) {
    $historyFilterParams['contribution_type_id'] = $historyTypeId;
}
if ($historyIsVerifier && $historyPaymentState !== 'all') {
    $historyFilterParams['payment_state'] = $historyPaymentState;
}
$historyFilterHref = static function (string $status) use ($historyFilterParams): string {
    $query = $historyFilterParams;
    if ($status !== '') {
        $query['status'] = $status;
    }
    return 'index.php?' . http_build_query($query);
};
$passwordResetMailReady = false;
if ($page === 'forgot_password') {
    try {
        $passwordResetMailReady = passwordResetMailIsConfigured();
    } catch (RuntimeException $exception) {
        error_log('Password reset email configuration error: ' . $exception->getMessage());
    }
}
$resetToken = (string) ($_GET['token'] ?? '');
$resetTokenIsValid = false;
if ($page === 'reset_password' && preg_match('/\A[a-f0-9]{64}\z/i', $resetToken)) {
    $resetCheck = $pdo->prepare(
        'SELECT 1
         FROM password_reset_tokens pr
         INNER JOIN users u ON u.id = pr.user_id
         WHERE pr.token_hash = ? AND pr.expires_at > NOW()
           AND pr.consumed_at IS NULL AND pr.invalidated_at IS NULL
           AND u.role <> "admin" AND u.status = "approved"
         LIMIT 1'
    );
    $resetCheck->execute([hash('sha256', strtolower($resetToken))]);
    $resetTokenIsValid = (bool) $resetCheck->fetchColumn();
}
$pageTitles = [
    'login' => 'Sign in',
    'register' => 'Register an account',
    'forgot_password' => 'Forgot password',
    'reset_password' => 'Reset password',
    'home' => $user ? 'Dashboard' : 'Welcome',
    'students' => match ($user['role'] ?? '') {
        'student' => 'Student record',
        'parent' => 'Child records',
        default => 'Student list',
    },
    'teachers' => 'Teacher list',
    'class_treasurers' => 'Class Treasurer list',
    'parents' => 'Parent list',
    'contribution_types' => ($user['role'] ?? '') === 'admin' ? 'Contribution approvals' : 'Manage contributions',
    'requests' => in_array($user['role'] ?? '', ['teacher', 'class_treasurer'], true) ? 'Review contributions' : 'Send a request',
    'history' => 'Contribution history',
    'profile' => 'My profile',
    'review' => 'Review contribution',
];
$pageTitle = $pageTitles[$page] ?? 'Sign in';
$isAuthPage = !$user;
require APP_ROOT . '/views/pages/application.php';
