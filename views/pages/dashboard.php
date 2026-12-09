    <a class="skip-link" href="#main-content">Skip to main content</a>
    <div class="app-shell">
        <aside class="sidebar" id="sidebar" aria-label="Application navigation">
            <a class="brand-lockup sidebar-brand" href="index.php"><img class="brand-mark brand-mark-image" src="assets/images/class-contribution-emblem.png" alt="" aria-hidden="true"><span><strong>CLASS CONTRIBUTION</strong><small>Verification System</small></span></a>
            <div class="sidebar-caption">WORKSPACE</div>
            <nav class="side-nav" id="sidebar-navigation" aria-label="Main navigation">
                <a class="<?= $page === 'home' ? 'active' : '' ?>" href="index.php?page=home" <?= $page === 'home' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">⌂</span>Dashboard</a>
                <?php if (in_array($user['role'], ['parent', 'student', 'teacher', 'class_treasurer', 'admin'], true)): ?>
                    <a class="<?= $page === 'students' ? 'active' : '' ?>" href="index.php?page=students" <?= $page === 'students' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">♧</span><?= in_array($user['role'], ['teacher', 'class_treasurer', 'admin'], true) ? 'Students' : ($user['role'] === 'student' ? 'Student record' : 'My child') ?></a>
                <?php endif; ?>
                <?php if ($user['role'] === 'admin'): ?>
                    <a class="<?= $page === 'teachers' ? 'active' : '' ?>" href="index.php?page=teachers" <?= $page === 'teachers' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">✎</span>Teacher</a>
                    <a class="<?= $page === 'class_treasurers' ? 'active' : '' ?>" href="index.php?page=class_treasurers" <?= $page === 'class_treasurers' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">✓</span>Class Treasurer</a>
                    <a class="<?= $page === 'parents' ? 'active' : '' ?>" href="index.php?page=parents" <?= $page === 'parents' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">♙</span>Parent</a>
                <?php endif; ?>
                <?php if (in_array($user['role'], ['teacher', 'admin'], true)): ?>
                    <a class="<?= $page === 'contribution_types' ? 'active' : '' ?>" href="index.php?page=contribution_types" <?= $page === 'contribution_types' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">▤</span><?= $user['role'] === 'admin' ? 'Contribution approvals' : 'Manage contributions' ?></a>
                <?php endif; ?>
                <?php if (in_array($user['role'], ['parent', 'student', 'teacher', 'class_treasurer'], true)): ?>
                    <a class="<?= in_array($page, ['requests', 'review'], true) ? 'active' : '' ?>" href="index.php?page=requests" <?= in_array($page, ['requests', 'review'], true) ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">▤</span><?= in_array($user['role'], ['teacher', 'class_treasurer'], true) ? 'Verify payments' : 'Send request' ?></a>
                <?php endif; ?>
                <a class="<?= $page === 'history' ? 'active' : '' ?>" href="index.php?page=history" <?= $page === 'history' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">◷</span>History</a>
                <a class="<?= $page === 'profile' ? 'active' : '' ?>" href="index.php?page=profile" <?= $page === 'profile' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">◎</span>Profile</a>
            </nav>
            <div class="sidebar-bottom">
                <div class="sidebar-user"><span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></span><span><strong><?= e($user['full_name']) ?></strong><small><?= e(roleLabel($user['role'])) ?></small></span></div>
                <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="logout"><button class="logout-button" type="submit"><span aria-hidden="true">↪</span><span>Sign out</span></button></form>
            </div>
        </aside>
        <main class="main-area" id="main-content" tabindex="-1">
            <header class="topbar"><button class="menu-toggle" type="button" aria-label="Open navigation menu" aria-controls="sidebar-navigation" aria-expanded="false" data-menu-toggle><span class="menu-icon-open" aria-hidden="true">☰</span><span class="menu-icon-close" aria-hidden="true">×</span></button><div><p class="eyebrow"><?= e(roleLabel($user['role'])) ?> PORTAL</p><h1 id="page-title"><?= e($pageTitle) ?></h1></div><time class="topbar-date" datetime="<?= date('Y-m-d') ?>"><?= date('F j, Y') ?></time></header>
            <section class="content-area" aria-labelledby="page-title">
                <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>" aria-live="<?= $flash['type'] === 'error' ? 'assertive' : 'polite' ?>"><?= e($flash['message']) ?></div><?php endif; ?>
                <?php if ($page === 'home'): ?>
                    <?php if ($user['role'] === 'admin'): ?>
                        <?php
                        $pendingUsers = $pdo->query('SELECT id, full_name, email, role, reference_no, course_department, created_at FROM users WHERE status = "pending" AND role = "teacher" ORDER BY created_at ASC')->fetchAll();
                        $totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE status = "approved"')->fetchColumn();
                        $approvedToday = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE status = "approved" AND DATE(created_at) = CURDATE()')->fetchColumn();
                        ?>
                        <div class="metric-grid"><article class="metric-card tone-amber"><span>Pending teacher approvals</span><strong><?= count($pendingUsers) ?></strong><small>Teacher accounts need review</small></article><article class="metric-card tone-blue"><span>Total approved users</span><strong><?= $totalUsers ?></strong><small>Across all account types</small></article><article class="metric-card tone-green"><span>Approved today</span><strong><?= $approvedToday ?></strong><small>New approved accounts</small></article></div>
                        <div class="section-heading"><div><p class="eyebrow">ACCOUNT MANAGEMENT</p><h2>Teacher registration requests</h2></div><span class="count-pill"><?= count($pendingUsers) ?> pending</span></div>
                        <?= pendingRegistrationTable($pendingUsers) ?>
                    <?php else: ?>
                        <?php
                        $isVerifier = in_array($user['role'], ['teacher', 'class_treasurer'], true);
                        $pendingRegistrations = [];
                        if ($user['role'] === 'teacher') {
                            $pendingRegistrations = $pdo->query(
                                'SELECT id, full_name, email, role, reference_no, course_department, created_at
                                 FROM users
                                 WHERE status = "pending" AND role IN ("student", "parent", "class_treasurer")
                                 ORDER BY created_at ASC'
                            )->fetchAll();
                        }
                        $pendingCount = (int) $pdo->query('SELECT COUNT(*) FROM contributions WHERE status = "pending"')->fetchColumn();
                        $verifiedToday = (int) $pdo->query('SELECT COUNT(*) FROM contributions WHERE status = "verified" AND DATE(reviewed_at) = CURDATE()')->fetchColumn();
                        $totalStudents = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
                        $recentContributions = contributionQuery($user);
                        ?>
                        <div class="welcome-banner"><div><p class="eyebrow"><?= date('l, F j') ?></p><h2><span class="hero-accent">Hello,</span> <?= e($user['full_name']) ?></h2><p><?= $isVerifier ? 'Review class payment submissions and keep contribution records up to date.' : 'Keep track of your contribution requests and payment verification status.' ?></p></div></div>
                        <?php if ($isVerifier): ?>
                            <div class="metric-grid"><article class="metric-card tone-blue"><span>Total students</span><strong><?= $totalStudents ?></strong><small>Registered student records</small></article><article class="metric-card tone-amber"><span>Pending payments</span><strong><?= $pendingCount ?></strong><small>Waiting for verification</small></article><article class="metric-card tone-green"><span>Verified today</span><strong><?= $verifiedToday ?></strong><small>Payments confirmed</small></article></div>
                            <?php if ($user['role'] === 'teacher'): ?>
                                <div class="section-heading"><div><p class="eyebrow">ACCOUNT MANAGEMENT</p><h2>Student, parent, and class treasurer registrations</h2></div><span class="count-pill"><?= count($pendingRegistrations) ?> pending</span></div>
                                <?= pendingRegistrationTable($pendingRegistrations) ?>
                            <?php endif; ?>
                            <div class="section-heading"><div><p class="eyebrow">NEEDS YOUR ATTENTION</p><h2>Pending payment requests</h2></div><a class="text-link" href="index.php?page=requests">View requests →</a></div>
                        <?php $pendingRows = array_slice(contributionQuery($user, 'pending'), 0, 5); ?>
                        <div class="card"><?php if (!$pendingRows): ?><div class="empty-state"><span aria-hidden="true">✓</span><h3>No pending requests</h3><p>New payment submissions will appear here.</p></div><?php else: ?><div class="record-list"><?php foreach ($pendingRows as $row): ?><a class="record-row" href="index.php?page=review&amp;id=<?= (int) $row['id'] ?>"><span class="record-avatar" aria-hidden="true"><?= e(strtoupper(substr($row['student_name'], 0, 1))) ?></span><span class="record-main"><strong><?= e($row['student_name']) ?> <small>· <?= e($row['title']) ?></small></strong><small><?= e($row['course']) ?> <?= e($row['section']) ?> · <?= e(formatDate($row['payment_date'])) ?></small></span><span class="record-end"><strong><?= money($row['amount']) ?></strong><span class="status-badge status-pending">Pending</span></span></a><?php endforeach; ?></div><?php endif; ?></div>
                        <?php else: ?>
                            <?php if (in_array($user['role'], ['parent', 'student'], true)): ?>
                                <div class="metric-grid payment-metric-grid">
                                    <article class="metric-card tone-blue"><span>Linked students</span><strong><?= count($students) ?></strong><small>Connected to your account</small></article>
                                    <article class="metric-card tone-amber"><span>Pending requests</span><strong><?= count(array_filter($recentContributions, static fn(array $row): bool => $row['status'] === 'pending')) ?></strong><small>Awaiting verification</small></article>
                                    <article class="metric-card tone-green"><span>Total paid</span><strong><?= money($paymentSummary['totals']['paid']) ?></strong><small>Verified contributions</small></article>
                                    <article class="metric-card tone-blue"><span>Balance remaining</span><strong><?= money($paymentSummary['totals']['balance']) ?></strong><small>Pending requests provisionally reduce this</small></article>
                                </div>
                                <div class="section-heading"><div><p class="eyebrow">PAYMENT OVERVIEW</p><h2><?= $user['role'] === 'parent' ? "Children's payment summary" : 'My payment summary' ?></h2></div></div>
                                <div class="card table-card">
                                    <?php if (!$students): ?>
                                        <div class="empty-state"><span aria-hidden="true">♧</span><h3>No linked student record</h3><p>Your approved account is not linked to a student yet.</p></div>
                                    <?php else: ?>
                                        <div class="table-scroll" role="region" aria-label="Payment summary by student" tabindex="0">
                                            <table>
                                                <thead><tr><th scope="col">Student</th><th scope="col">Required</th><th scope="col">Total paid</th><th scope="col">Pending review</th><th scope="col">Balance</th></tr></thead>
                                                <tbody>
                                                    <?php foreach ($students as $student): ?>
                                                        <?php $studentSummary = $paymentSummary['students'][(int) $student['id']]; ?>
                                                        <tr><td><strong><?= e($studentSummary['student_name']) ?></strong></td><td><?= money($studentSummary['due']) ?></td><td><?= money($studentSummary['paid']) ?></td><td><?= money($studentSummary['pending']) ?></td><td><strong><?= money($studentSummary['balance']) ?></strong></td></tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="metric-grid"><article class="metric-card tone-blue"><span>Linked students</span><strong><?= count($students) ?></strong><small>Connected to your account</small></article><article class="metric-card tone-amber"><span>Pending requests</span><strong><?= count(array_filter($recentContributions, static fn(array $row): bool => $row['status'] === 'pending')) ?></strong><small>Awaiting verification</small></article><article class="metric-card tone-green"><span>Verified payments</span><strong><?= count(array_filter($recentContributions, static fn(array $row): bool => $row['status'] === 'verified')) ?></strong><small>Confirmed contributions</small></article></div>
                            <?php endif; ?>
                            <div class="section-heading"><div><p class="eyebrow">YOUR RECORDS</p><h2>Recent contributions</h2></div><a class="text-link" href="index.php?page=history">View history →</a></div>
                            <?php if (!$recentContributions): ?><div class="card empty-state"><span aria-hidden="true">▤</span><h3>No contribution requests yet</h3><p>Submit a payment request to start tracking contributions.</p><a class="button button-primary" href="index.php?page=requests">Send a request</a></div><?php else: ?><div class="card table-card"><div class="table-scroll" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th scope="col">Contribution</th><th scope="col">Student</th><th scope="col">Payment date</th><th scope="col">Amount</th><th scope="col">Status</th></tr></thead><tbody><?php foreach (array_slice($recentContributions, 0, 6) as $row): ?><tr><td><strong><?= e($row['title']) ?></strong><small class="table-sub"><?= e($row['payment_method'] ?: 'Payment') ?></small></td><td><?= e($row['student_name']) ?></td><td><?= e(formatDate($row['payment_date'])) ?></td><td><?= money($row['amount']) ?></td><td><span class="status-badge <?= e(statusClass($row['status'])) ?>"><?= e(statusLabel($row['status'])) ?></span></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php elseif ($page === 'students'): ?>
                    <?php if (in_array($user['role'], ['teacher', 'class_treasurer', 'admin'], true)): ?>
                        <?php $query = trim((string) ($_GET['q'] ?? '')); $studentSql = 'SELECT * FROM students'; $studentParams = []; if ($query !== '') { $studentSql .= ' WHERE full_name LIKE ? OR student_no LIKE ? OR parent_name LIKE ?'; $studentParams = ['%' . $query . '%', '%' . $query . '%', '%' . $query . '%']; } $studentSql .= ' ORDER BY full_name'; $studentStmt = $pdo->prepare($studentSql); $studentStmt->execute($studentParams); $studentRows = $studentStmt->fetchAll(); ?>
                        <div class="section-heading"><div><p class="eyebrow">CLASS DIRECTORY</p><h2>Student records</h2></div><span class="count-pill"><?= count($studentRows) ?> students</span></div><form class="search-form" method="get" role="search" aria-label="Search records"><input type="hidden" name="page" value="students"><label class="search-box"><span aria-hidden="true">⌕</span><input type="search" name="q" aria-label="Search students by name, parent, or ID" value="<?= e($query) ?>" placeholder="Search student, parent, or ID"></label><button class="button button-secondary" type="submit">Search</button></form>
                        <div class="card table-card"><div class="table-scroll" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th scope="col">Student</th><th scope="col">Student ID</th><th scope="col">Course &amp; section</th><th scope="col">Parent / guardian</th><th scope="col">Records</th></tr></thead><tbody><?php foreach ($studentRows as $student): ?><tr><td><strong><?= e($student['full_name']) ?></strong></td><td><?= e($student['student_no']) ?></td><td><?= e($student['course']) ?> · <?= e($student['section']) ?></td><td><?= e($student['parent_name'] ?: '—') ?></td><td><a class="text-link" href="index.php?page=history">View history →</a></td></tr><?php endforeach; ?><?php if (!$studentRows): ?><tr><td colspan="5" class="empty-table">No students found.</td></tr><?php endif; ?></tbody></table></div></div>
                    <?php else: ?>
                        <div class="section-heading"><div><p class="eyebrow">LINKED RECORDS</p><h2><?= $user['role'] === 'parent' ? 'Your child records' : 'My student record' ?></h2></div></div>
                        <?php if (!$students): ?><div class="card empty-state"><span aria-hidden="true">♧</span><h3>No linked student record</h3><p>Your approved account is not linked to a student yet. Ask your school administrator to link the account.</p></div><?php else: ?>
                            <div class="student-grid">
                                <?php foreach ($students as $student): ?>
                                    <article class="card student-card">
                                        <span class="student-avatar" aria-hidden="true"><?= e(strtoupper(substr($student['full_name'], 0, 1))) ?></span>
                                        <div>
                                            <h3><?= e($student['full_name']) ?></h3>
                                            <p><?= e($student['course']) ?> · <?= e($student['section']) ?></p>
                                            <p class="muted">Student ID: <?= e($student['student_no']) ?></p>
                                            <?php if ($user['role'] === 'student'): ?>
                                                <?php if (!empty($student['linked_parent_names'])): ?>
                                                    <p class="muted">Linked parent: <?= e($student['linked_parent_names']) ?></p>
                                                <?php elseif (!empty($student['parent_name'])): ?>
                                                    <p class="muted">Parent / guardian on record: <?= e($student['parent_name']) ?> · No account linked</p>
                                                <?php else: ?>
                                                    <p class="muted">No parent account linked yet.</p>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                        <a class="button button-secondary" href="index.php?page=history">Contribution history</a>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php elseif ($page === 'teachers'): ?>
                    <?php
                    $query = trim((string) ($_GET['q'] ?? ''));
                    $teacherSql = 'SELECT full_name, email, reference_no, course_department, status, created_at FROM users WHERE role = "teacher"';
                    $teacherParams = [];
                    if ($query !== '') {
                        $teacherSql .= ' AND (full_name LIKE ? OR email LIKE ? OR reference_no LIKE ? OR course_department LIKE ?)';
                        $searchTerm = '%' . $query . '%';
                        $teacherParams = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
                    }
                    $teacherSql .= ' ORDER BY full_name';
                    $teacherStmt = $pdo->prepare($teacherSql);
                    $teacherStmt->execute($teacherParams);
                    $teacherRows = $teacherStmt->fetchAll();
                    ?>
                    <div class="section-heading"><div><p class="eyebrow">ACCOUNT MANAGEMENT</p><h2>Teacher accounts</h2></div><span class="count-pill"><?= count($teacherRows) ?> teachers</span></div>
                    <form class="search-form" method="get" role="search" aria-label="Search records"><input type="hidden" name="page" value="teachers"><label class="search-box"><span aria-hidden="true">⌕</span><input type="search" name="q" aria-label="Search teachers by name, email, or department" value="<?= e($query) ?>" placeholder="Search teacher, email, or department"></label><button class="button button-secondary" type="submit">Search</button></form>
                    <div class="card table-card">
                        <?php if (!$teacherRows): ?>
                            <div class="empty-state"><span aria-hidden="true">✎</span><h3>No teacher accounts found</h3><p>Registered teacher accounts will appear here.</p></div>
                        <?php else: ?>
                            <div class="table-scroll" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th scope="col">Teacher</th><th scope="col">Email</th><th scope="col">Employee ID</th><th scope="col">Department</th><th scope="col">Status</th><th scope="col">Registered</th></tr></thead><tbody>
                                <?php foreach ($teacherRows as $teacher): ?>
                                    <tr><td><strong><?= e($teacher['full_name']) ?></strong></td><td><?= e($teacher['email']) ?></td><td><?= e($teacher['reference_no'] ?: '—') ?></td><td><?= e($teacher['course_department'] ?: '—') ?></td><td><span class="status-badge <?= e(statusClass($teacher['status'])) ?>"><?= e(ucfirst($teacher['status'])) ?></span></td><td><?= e(formatDate($teacher['created_at'])) ?></td></tr>
                                <?php endforeach; ?>
                            </tbody></table></div>
                        <?php endif; ?>
                    </div>
                <?php elseif (in_array($page, ['class_treasurers', 'parents'], true)): ?>
                    <?php
                    $isParentList = $page === 'parents';
                    $accountLabel = $isParentList ? 'Parent' : 'Class Treasurer';
                    $accountPlural = $isParentList ? 'parents' : 'class treasurers';
                    $query = trim((string) ($_GET['q'] ?? ''));
                    $accountParams = [];
                    if ($isParentList) {
                        $accountSql = 'SELECT u.full_name, u.email, u.reference_no, u.status, u.created_at,
                                              GROUP_CONCAT(DISTINCT CONCAT(s.full_name, " (", s.student_no, ")")
                                                           ORDER BY s.full_name SEPARATOR ", ") AS linked_students
                                       FROM users u
                                       LEFT JOIN student_parents sp ON sp.parent_id = u.id
                                       LEFT JOIN students s ON s.id = sp.student_id
                                       WHERE u.role = "parent"';
                        if ($query !== '') {
                            $accountSql .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR u.reference_no LIKE ?
                                               OR s.full_name LIKE ? OR s.student_no LIKE ?)';
                            $searchTerm = '%' . $query . '%';
                            $accountParams = [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm];
                        }
                        $accountSql .= ' GROUP BY u.id, u.full_name, u.email, u.reference_no, u.status, u.created_at
                                         ORDER BY u.full_name';
                    } else {
                        $accountSql = 'SELECT full_name, email, reference_no, course_department, status, created_at
                                       FROM users WHERE role = "class_treasurer"';
                        if ($query !== '') {
                            $accountSql .= ' AND (full_name LIKE ? OR email LIKE ? OR reference_no LIKE ? OR course_department LIKE ?)';
                            $searchTerm = '%' . $query . '%';
                            $accountParams = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
                        }
                        $accountSql .= ' ORDER BY full_name';
                    }
                    $accountStmt = $pdo->prepare($accountSql);
                    $accountStmt->execute($accountParams);
                    $accountRows = $accountStmt->fetchAll();
                    ?>
                    <div class="section-heading"><div><p class="eyebrow">ACCOUNT MANAGEMENT</p><h2><?= e($accountLabel) ?> accounts</h2></div><span class="count-pill"><?= count($accountRows) ?> <?= e($accountPlural) ?></span></div>
                    <form class="search-form" method="get" role="search" aria-label="Search records"><input type="hidden" name="page" value="<?= e($page) ?>"><label class="search-box"><span aria-hidden="true">⌕</span><input type="search" name="q" aria-label="<?= $isParentList ? 'Search parents, email, or student' : 'Search class treasurers, email, or class' ?>" value="<?= e($query) ?>" placeholder="<?= $isParentList ? 'Search parent, email, or student' : 'Search treasurer, email, or class' ?>"></label><button class="button button-secondary" type="submit">Search</button></form>
                    <div class="card table-card">
                        <?php if (!$accountRows): ?>
                            <div class="empty-state"><span aria-hidden="true"><?= $isParentList ? '♙' : '✓' ?></span><h3>No <?= e($accountPlural) ?> found</h3><p><?= $isParentList ? 'Registered parent accounts will appear here.' : 'Registered class treasurer accounts will appear here.' ?></p></div>
                        <?php elseif ($isParentList): ?>
                            <div class="table-scroll" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th scope="col">Parent</th><th scope="col">Email</th><th scope="col">Linked students</th><th scope="col">Status</th><th scope="col">Registered</th></tr></thead><tbody>
                                <?php foreach ($accountRows as $account): ?>
                                    <tr><td><strong><?= e($account['full_name']) ?></strong></td><td><?= e($account['email']) ?></td><td><?= e($account['linked_students'] ?: 'Not linked') ?></td><td><span class="status-badge <?= e(statusClass($account['status'])) ?>"><?= e(ucfirst($account['status'])) ?></span></td><td><?= e(formatDate($account['created_at'])) ?></td></tr>
                                <?php endforeach; ?>
                            </tbody></table></div>
                        <?php else: ?>
                            <div class="table-scroll" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th scope="col">Class Treasurer</th><th scope="col">Email</th><th scope="col">Treasurer ID</th><th scope="col">Class / department</th><th scope="col">Status</th><th scope="col">Registered</th></tr></thead><tbody>
                                <?php foreach ($accountRows as $account): ?>
                                    <tr><td><strong><?= e($account['full_name']) ?></strong></td><td><?= e($account['email']) ?></td><td><?= e($account['reference_no'] ?: '—') ?></td><td><?= e($account['course_department'] ?: '—') ?></td><td><span class="status-badge <?= e(statusClass($account['status'])) ?>"><?= e(ucfirst($account['status'])) ?></span></td><td><?= e(formatDate($account['created_at'])) ?></td></tr>
                                <?php endforeach; ?>
                            </tbody></table></div>
                        <?php endif; ?>
                    </div>
                <?php elseif ($page === 'contribution_types'): ?>
                    <?php if ($user['role'] === 'teacher'): ?>
                        <?php
                        $editTypeId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);
                        $editingType = null;
                        if ($editTypeId) {
                            $editStmt = $pdo->prepare(
                                'SELECT id, title, amount, deadline FROM contribution_types WHERE id = ? AND created_by = ?'
                            );
                            $editStmt->execute([$editTypeId, $user['id']]);
                            $editingType = $editStmt->fetch() ?: null;
                        }
                        $stmt = $pdo->prepare(
                            'SELECT id, title, amount, deadline, status, created_at, reviewed_at
                             FROM contribution_types WHERE created_by = ? ORDER BY created_at DESC, id DESC'
                        );
                        $stmt->execute([$user['id']]);
                        $contributionTypes = $stmt->fetchAll();
                        ?>
                        <?php if ($editTypeId && !$editingType): ?><div class="alert alert-error" role="alert">That contribution could not be found in your submissions.</div><?php endif; ?>
                        <div class="section-heading"><div><p class="eyebrow">CONTRIBUTION MANAGEMENT</p><h2><?= $editingType ? 'Edit contribution' : 'Add a contribution' ?></h2><p class="muted">Set the amount due and deadline. New or edited contributions need administrator approval.</p></div></div>
                        <form method="post" class="card form-card stack-form">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="action" value="<?= $editingType ? 'update_contribution_type' : 'add_contribution_type' ?>">
                            <?php if ($editingType): ?><input type="hidden" name="contribution_type_id" value="<?= (int) $editingType['id'] ?>"><?php endif; ?>
                            <div class="form-grid">
                                <label>Contribution name<input type="text" name="title" maxlength="150" required placeholder="e.g. Acquaintance Party" value="<?= e($editingType['title'] ?? '') ?>"></label>
                                <label>Amount due (₱)<input type="number" name="amount" min="0.01" max="99999999.99" step="0.01" required placeholder="150.00" value="<?= e((string) ($editingType['amount'] ?? '')) ?>"></label>
                                <label>Deadline<input type="date" name="deadline" required value="<?= e($editingType['deadline'] ?? '') ?>"></label>
                            </div>
                            <div class="inline-actions"><button class="button button-primary" type="submit"><?= $editingType ? 'Submit changes for approval' : 'Submit for approval' ?></button><?php if ($editingType): ?><a class="button button-secondary" href="index.php?page=contribution_types">Cancel</a><?php endif; ?></div>
                        </form>
                        <div class="section-heading"><div><p class="eyebrow">YOUR SUBMISSIONS</p><h2>Contribution status</h2></div><span class="count-pill"><?= count($contributionTypes) ?> contributions</span></div>
                        <div class="card table-card">
                            <?php if (!$contributionTypes): ?>
                                <div class="empty-state"><span aria-hidden="true">▤</span><h3>No contributions added yet</h3><p>Add a contribution above. Students can select it after the administrator approves it.</p></div>
                            <?php else: ?>
                                <div class="table-scroll" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th scope="col">Contribution</th><th scope="col">Amount due</th><th scope="col">Deadline</th><th scope="col">Status</th><th scope="col">Submitted</th><th scope="col">Reviewed</th><th scope="col">Action</th></tr></thead><tbody>
                                    <?php foreach ($contributionTypes as $type): ?>
                                        <tr><td><strong><?= e($type['title']) ?></strong></td><td><?= $type['amount'] !== null ? money($type['amount']) : 'Not set' ?></td><td><?= $type['deadline'] ? e(formatDate($type['deadline'])) : 'Not set' ?></td><td><span class="status-badge <?= e(statusClass($type['status'])) ?>"><?= e(ucfirst($type['status'])) ?></span></td><td><?= e(formatDate($type['created_at'])) ?></td><td><?= $type['reviewed_at'] ? e(formatDate($type['reviewed_at'])) : '—' ?></td><td><a class="text-link" href="index.php?page=contribution_types&amp;edit=<?= (int) $type['id'] ?>">Edit</a></td></tr>
                                    <?php endforeach; ?>
                                </tbody></table></div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <?php
                        $contributionTypes = $pdo->query(
                            'SELECT ct.id, ct.title, ct.amount, ct.deadline, ct.status, ct.created_at, u.full_name AS teacher_name
                             FROM contribution_types ct
                             LEFT JOIN users u ON u.id = ct.created_by
                             ORDER BY CASE ct.status WHEN "pending" THEN 0 WHEN "approved" THEN 1 ELSE 2 END,
                                      ct.created_at DESC, ct.id DESC'
                        )->fetchAll();
                        $pendingTypeCount = count(array_filter(
                            $contributionTypes,
                            static fn(array $type): bool => $type['status'] === 'pending'
                        ));
                        ?>
                        <div class="section-heading"><div><p class="eyebrow">CONTRIBUTION MANAGEMENT</p><h2>Teacher submissions</h2></div><span class="count-pill"><?= $pendingTypeCount ?> pending</span></div>
                        <div class="card table-card">
                            <?php if (!$contributionTypes): ?>
                                <div class="empty-state"><span aria-hidden="true">✓</span><h3>No contribution submissions yet</h3><p>Teacher-added contributions will appear here for approval.</p></div>
                            <?php else: ?>
                                <div class="table-scroll" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th scope="col">Contribution</th><th scope="col">Amount due</th><th scope="col">Deadline</th><th scope="col">Teacher</th><th scope="col">Status</th><th scope="col">Submitted</th><th scope="col">Action</th></tr></thead><tbody>
                                    <?php foreach ($contributionTypes as $type): ?>
                                        <tr><td><strong><?= e($type['title']) ?></strong></td><td><?= $type['amount'] !== null ? money($type['amount']) : 'Not set' ?></td><td><?= $type['deadline'] ? e(formatDate($type['deadline'])) : 'Not set' ?></td><td><?= e($type['teacher_name'] ?: 'Former teacher') ?></td><td><span class="status-badge <?= e(statusClass($type['status'])) ?>"><?= e(ucfirst($type['status'])) ?></span></td><td><?= e(formatDate($type['created_at'])) ?></td><td>
                                            <?php if ($type['status'] === 'pending'): ?>
                                                <div class="inline-actions">
                                                    <?php foreach (['approved' => 'Approve', 'rejected' => 'Reject'] as $decision => $label): ?>
                                                        <form method="post" <?= $decision === 'rejected' ? 'data-confirm="Reject this contribution?"' : '' ?>>
                                                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                            <input type="hidden" name="action" value="review_contribution_type">
                                                            <input type="hidden" name="contribution_type_id" value="<?= (int) $type['id'] ?>">
                                                            <input type="hidden" name="status" value="<?= e($decision) ?>">
                                                            <button class="button button-small <?= $decision === 'approved' ? 'button-primary' : 'button-light-danger' ?>" type="submit" <?= $decision === 'approved' && ($type['amount'] === null || (float) $type['amount'] <= 0 || !$type['deadline']) ? 'disabled' : '' ?>><?= e($label) ?></button>
                                                        </form>
                                                    <?php endforeach; ?>
                                                </div>
                                                <?php if ($type['amount'] === null || (float) $type['amount'] <= 0 || !$type['deadline']): ?><small class="muted">Teacher must set a valid amount and deadline before approval.</small><?php endif; ?>
                                            <?php else: ?>—<?php endif; ?>
                                        </td></tr>
                                    <?php endforeach; ?>
                                </tbody></table></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php elseif ($page === 'requests'): ?>
                    <?php if (in_array($user['role'], ['teacher', 'class_treasurer'], true)): ?>
                        <?php $pendingRows = contributionQuery($user, 'pending'); ?>
                        <div class="section-heading"><div><p class="eyebrow">PAYMENT VERIFICATION</p><h2>Requests awaiting review</h2></div><span class="count-pill"><?= count($pendingRows) ?> pending</span></div>
                        <?php if (!$pendingRows): ?><div class="card empty-state"><span aria-hidden="true">✓</span><h3>Nothing to verify</h3><p>All payment requests have been reviewed.</p></div><?php else: ?><div class="card"><div class="record-list"><?php foreach ($pendingRows as $row): ?><a class="record-row" href="index.php?page=review&amp;id=<?= (int) $row['id'] ?>"><span class="record-avatar" aria-hidden="true"><?= e(strtoupper(substr($row['student_name'], 0, 1))) ?></span><span class="record-main"><strong><?= e($row['student_name']) ?> <small>· <?= e($row['title']) ?></small></strong><small><?= e($row['course']) ?> <?= e($row['section']) ?> · Submitted <?= e(formatDate($row['created_at'])) ?></small></span><span class="record-end"><strong><?= money($row['amount']) ?></strong><span class="status-badge status-pending">Review →</span></span></a><?php endforeach; ?></div></div><?php endif; ?>
                    <?php elseif (in_array($user['role'], ['parent', 'student'], true)): ?>
                        <?php if (!$students): ?>
                            <div class="card empty-state"><span aria-hidden="true">!</span><h3>No student linked</h3><p>Contact your administrator before submitting a payment request.</p></div>
                        <?php elseif (!$approvedContributionTypes): ?>
                            <div class="card empty-state"><span aria-hidden="true">▤</span><h3>No contributions available</h3><p>A teacher must add a contribution and the administrator must approve it before it appears here.</p></div>
                        <?php else: ?>
                            <div class="section-heading"><div><p class="eyebrow">PAYMENT SUBMISSION</p><h2>Submit a verification request</h2><p class="muted">Enter the payment details and attach a receipt or screenshot as proof.</p></div></div>
                            <form method="post" enctype="multipart/form-data" class="card form-card stack-form">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="action" value="add_contribution">
                                <div class="form-grid">
                                    <label>Student
                                        <select id="payment-student" name="student_id" required>
                                            <?php foreach ($students as $student): ?>
                                                <option value="<?= (int) $student['id'] ?>"><?= e($student['full_name']) ?> (<?= e($student['course']) ?> <?= e($student['section']) ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>
                                    <label>Contribution type
                                        <select id="payment-contribution-type" name="contribution_type_id" required>
                                            <option value="" data-student-states="">Select contribution</option>
                                            <?php foreach ($approvedContributionTypes as $type): ?>
                                                <?php
                                                $typeStates = [];
                                                foreach ($students as $student) {
                                                    $studentId = (int) $student['id'];
                                                    $typeStates[(string) $studentId] = $paymentSummary['students'][$studentId]['types'][(int) $type['id']] ?? [
                                                        'remaining' => number_format((float) $type['amount'], 2, '.', ''),
                                                        'expired' => (string) $type['deadline'] < date('Y-m-d'),
                                                        'pending' => false,
                                                        'paid' => false,
                                                        'disabled' => (string) $type['deadline'] < date('Y-m-d'),
                                                    ];
                                                }
                                                $firstStudentState = $typeStates[(string) (int) $students[0]['id']];
                                                $typeStatesJson = json_encode($typeStates, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG);
                                                $isExpiredType = (string) $type['deadline'] < date('Y-m-d');
                                                ?>
                                                <option value="<?= (int) $type['id'] ?>" data-student-states="<?= e((string) $typeStatesJson) ?>" <?= $firstStudentState['disabled'] ? 'disabled' : '' ?>><?= e($type['title']) ?> — <?= money($type['amount']) ?> · Due <?= e(formatDate($type['deadline'])) ?><?= $isExpiredType ? ' · Deadline passed' : '' ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small id="payment-contribution-status" class="muted" aria-live="polite"></small>
                                    </label>
                                    <label>Amount paid (₱)
                                        <input id="payment-amount" type="number" name="amount" min="0.01" step="0.01" required placeholder="Enter the amount you paid" aria-describedby="payment-amount-help">
                                        <small id="payment-amount-help" class="muted">Prefilled with the remaining balance. Partial payments are allowed.</small>
                                    </label>
                                    <label>Payment date
                                        <input type="date" name="payment_date" required value="<?= date('Y-m-d') ?>">
                                    </label>
                                    <label>Payment method
                                        <select name="payment_method"><option value="">Select method</option><option>GCash</option><option>Bank transfer</option><option>Cash</option><option>Other</option></select>
                                    </label>
                                    <label>Transaction reference
                                        <input name="transaction_reference" maxlength="120" placeholder="Optional reference / receipt number">
                                    </label>
                                    <label class="full-span">Message / notes
                                        <textarea name="message" rows="3" maxlength="2000" placeholder="Add any details that may help verify this payment."></textarea>
                                    </label>
                                    <label class="full-span upload-field">Proof of payment
                                        <small id="proof-help">JPG, PNG, WebP or PDF · up to 5 MB</small>
                                        <input type="file" name="proof" accept=".jpg,.jpeg,.png,.webp,.pdf" aria-describedby="proof-help">
                                    </label>
                                </div>
                                <button class="button button-primary" type="submit">Submit for verification</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php elseif ($page === 'history'): ?>
                    <div class="section-heading"><div><p class="eyebrow">PAYMENT RECORDS</p><h2>Contribution history</h2></div><span class="count-pill"><?= count($contributions) ?> records</span></div>
                    <?php if ($historyIsVerifier): ?>
                        <div class="section-heading"><div><p class="eyebrow">CLASS PAYMENT STATUS</p><h2>Filter students by contribution</h2><p class="muted">Check paid, partial, unpaid, pending, rejected, and not-verified payments.</p></div></div>
                        <form class="history-filter-form card" method="get">
                            <input type="hidden" name="page" value="history">
                            <label>Contribution
                                <select name="contribution_type_id">
                                    <option value="">Choose a contribution</option>
                                    <?php foreach ($historyTypes as $type): ?>
                                        <option value="<?= (int) $type['id'] ?>" <?= $historyTypeId === (int) $type['id'] ? 'selected' : '' ?>><?= e($type['title']) ?> — <?= money($type['amount']) ?> · Due <?= e(formatDate($type['deadline'])) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>Payment status
                                <select name="payment_state">
                                    <?php foreach (['all' => 'All students', 'paid' => 'Paid', 'partial' => 'Partially paid', 'unpaid' => 'Unpaid', 'pending' => 'Pending review', 'rejected' => 'Rejected', 'not_verified' => 'Not verified'] as $state => $label): ?>
                                        <option value="<?= e($state) ?>" <?= $historyPaymentState === $state ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <button class="button button-primary" type="submit">Apply filters</button>
                        </form>
                        <?php if (!$historySelectedType): ?>
                            <div class="card empty-state"><span aria-hidden="true">⌕</span><h3>Select a contribution</h3><p>Choose a contribution above to see every student's payment status.</p></div>
                        <?php else: ?>
                            <p class="muted">Pending payments provisionally reduce the balance. Rejected and not-verified payments do not count as paid.</p>
                            <div class="card table-card">
                                <?php if (!$studentPaymentRoster): ?>
                                    <div class="empty-state"><span aria-hidden="true">⌕</span><h3>No students match this filter</h3><p>Try another payment status.</p></div>
                                <?php else: ?>
                                    <div class="table-scroll" role="region" aria-label="Student payment status" tabindex="0">
                                        <table>
                                            <thead><tr><th scope="col">Student</th><th scope="col">Student ID</th><th scope="col">Course / section</th><th scope="col">Required</th><th scope="col">Verified paid</th><th scope="col">Pending</th><th scope="col">Balance</th><th scope="col">Payment status</th><th scope="col">Latest request</th></tr></thead>
                                            <tbody>
                                                <?php foreach ($studentPaymentRoster as $student): ?>
                                                    <?php
                                                    $paymentStatusClass = match ($student['payment_state']) {
                                                        'paid' => 'status-success',
                                                        'partial' => 'status-pending',
                                                        default => 'status-danger',
                                                    };
                                                    $latestRequestStatus = $student['has_pending'] ? 'pending' : $student['latest_request_status'];
                                                    ?>
                                                    <tr>
                                                        <td><strong><?= e($student['full_name']) ?></strong></td>
                                                        <td><?= e($student['student_no']) ?></td>
                                                        <td><?= e($student['course']) ?> · <?= e($student['section']) ?></td>
                                                        <td><?= money($historySelectedType['amount']) ?></td>
                                                        <td><?= money($student['verified_amount']) ?></td>
                                                        <td><?= money($student['pending_amount']) ?></td>
                                                        <td><strong><?= money($student['balance']) ?></strong></td>
                                                        <td><span class="status-badge <?= e($paymentStatusClass) ?>"><?= e(match ($student['payment_state']) { 'paid' => 'Paid', 'partial' => 'Partially paid', default => 'Unpaid' }) ?></span></td>
                                                        <td><?php if ($latestRequestStatus): ?><span class="status-badge <?= e(statusClass($latestRequestStatus)) ?>"><?= e(statusLabel($latestRequestStatus)) ?></span><?php else: ?>No request<?php endif; ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php $filter = $historyRecordStatus; ?>
                    <div class="section-heading"><div><p class="eyebrow">PAYMENT REQUESTS</p><h2>Submitted payment records</h2></div></div>
                    <nav class="filter-chips" aria-label="Filter contribution history"><a class="<?= $filter === '' ? 'selected' : '' ?>" href="<?= e($historyFilterHref('')) ?>" <?= $filter === '' ? 'aria-current="page"' : '' ?>>All</a><a class="<?= $filter === 'verified' ? 'selected' : '' ?>" href="<?= e($historyFilterHref('verified')) ?>" <?= $filter === 'verified' ? 'aria-current="page"' : '' ?>>Verified</a><a class="<?= $filter === 'pending' ? 'selected' : '' ?>" href="<?= e($historyFilterHref('pending')) ?>" <?= $filter === 'pending' ? 'aria-current="page"' : '' ?>>Pending</a><a class="<?= $filter === 'not_verified' ? 'selected' : '' ?>" href="<?= e($historyFilterHref('not_verified')) ?>" <?= $filter === 'not_verified' ? 'aria-current="page"' : '' ?>>Not verified</a><a class="<?= $filter === 'rejected' ? 'selected' : '' ?>" href="<?= e($historyFilterHref('rejected')) ?>" <?= $filter === 'rejected' ? 'aria-current="page"' : '' ?>>Rejected</a></nav>
                    <div class="card table-card"><?php if (!$contributions): ?><div class="empty-state"><span aria-hidden="true">◷</span><h3>No matching contribution records</h3><p>Try a different filter or submit a new payment request.</p></div><?php else: ?><div class="table-scroll" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th scope="col">Contribution</th><?php if (!in_array($user['role'], ['parent', 'student'], true)): ?><th scope="col">Student</th><?php endif; ?><th scope="col">Payment date</th><th scope="col">Amount</th><th scope="col">Status</th><th scope="col">Proof</th></tr></thead><tbody><?php foreach ($contributions as $row): ?><tr><td><strong><?= e($row['title']) ?></strong><small class="table-sub"><?= e($row['payment_method'] ?: 'Payment') ?><?= $row['transaction_reference'] ? ' · Ref ' . e($row['transaction_reference']) : '' ?></small></td><?php if (!in_array($user['role'], ['parent', 'student'], true)): ?><td><?= e($row['student_name']) ?><small class="table-sub"><?= e($row['course']) ?> <?= e($row['section']) ?></small></td><?php endif; ?><td><?= e(formatDate($row['payment_date'])) ?></td><td><?= money($row['amount']) ?></td><td><span class="status-badge <?= e(statusClass($row['status'])) ?>"><?= e(statusLabel($row['status'])) ?></span></td><td><?php if ($row['proof_path']): ?><?= proofPreview($row['proof_path']) ?><?php else: ?>—<?php endif; ?><?php if ($row['status'] === 'pending' && in_array($user['role'], ['teacher', 'class_treasurer'], true)): ?><a class="table-sub text-link" href="index.php?page=review&amp;id=<?= (int) $row['id'] ?>">Review</a><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
                <?php elseif ($page === 'review'): ?>
                    <?php
                    if (!in_array($user['role'], ['teacher', 'class_treasurer'], true)) {
                        redirect();
                    }
                    $row = getContribution((int) ($_GET['id'] ?? 0));
                    if (!$row) {
                        http_response_code(404);
                        echo '<div class="card empty-state"><h3>Contribution not found</h3><a href="index.php?page=requests">Back to requests</a></div>';
                    } else {
                    ?>
                        <div class="section-heading"><div><p class="eyebrow">PAYMENT REVIEW</p><h2>Verify contribution details</h2><p class="muted">Check the receipt and payment details before updating the record.</p></div><a class="button button-secondary" href="index.php?page=requests">← Back</a></div>
                        <div class="review-layout"><article class="card detail-card"><div class="detail-student"><span class="student-avatar" aria-hidden="true"><?= e(strtoupper(substr($row['student_name'], 0, 1))) ?></span><div><h3><?= e($row['student_name']) ?></h3><p><?= e($row['course']) ?> · <?= e($row['section']) ?> · <?= e($row['student_no']) ?></p></div></div><dl class="detail-list"><div><dt>Contribution type</dt><dd><?= e($row['title']) ?></dd></div><div><dt>Amount paid</dt><dd class="amount-highlight"><?= money($row['amount']) ?></dd></div><div><dt>Payment date</dt><dd><?= e(formatDate($row['payment_date'])) ?></dd></div><div><dt>Payment method</dt><dd><?= e($row['payment_method'] ?: 'Not specified') ?></dd></div><div><dt>Transaction reference</dt><dd><?= e($row['transaction_reference'] ?: 'Not provided') ?></dd></div><div><dt>Message</dt><dd><?= nl2br(e($row['message'] ?: 'No message provided.')) ?></dd></div></dl><?php if ($row['proof_path']): ?><?= proofPreview($row['proof_path']) ?><?php else: ?><p class="alert alert-warning">No proof file was attached.</p><?php endif; ?></article><aside class="card review-action"><span class="status-badge <?= e(statusClass($row['status'])) ?>"><?= e(statusLabel($row['status'])) ?></span><h3>Review decision</h3><p class="muted">This decision updates the contribution record immediately.</p><?php if ($row['status'] === 'pending'): ?><form method="post" class="stack-form"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="review_contribution"><input type="hidden" name="contribution_id" value="<?= (int) $row['id'] ?>"><button class="button button-primary full-width" name="status" value="verified">✓ Verify payment</button><button class="button button-light-danger full-width" name="status" value="rejected" data-confirm="Reject this payment request?">Reject request</button></form><?php else: ?><p>This payment has already been reviewed.</p><?php endif; ?></aside></div>
                    <?php } ?>
                <?php elseif ($page === 'profile'): ?>
                    <div class="profile-layout"><section class="card profile-card"><span class="profile-avatar" aria-hidden="true"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></span><h2><?= e($user['full_name']) ?></h2><span class="status-badge status-success"><?= e(roleLabel($user['role'])) ?></span><dl class="detail-list"><div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div><div><dt>ID / reference</dt><dd><?= e($user['reference_no'] ?: 'Not provided') ?></dd></div><div><dt>Course / department</dt><dd><?= e($user['course_department'] ?: 'Not provided') ?></dd></div></dl><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="logout"><button class="button button-light-danger full-width" type="submit">Sign out</button></form></section><section class="card info-card"><p class="eyebrow">ACCOUNT INFORMATION</p><h3>Need to update your details?</h3><p class="muted">Contact your school administrator if you need to change your name, email, student link, or account information.</p></section></div>
                <?php endif; ?>
            </section>
        </main>
    </div>
