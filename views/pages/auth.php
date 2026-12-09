    <a class="skip-link" href="#main-content">Skip to main content</a>
    <div class="auth-landing">
        <header class="auth-nav">
            <a class="auth-nav-brand" href="index.php"><img class="auth-nav-mark" src="assets/images/class-contribution-emblem.png" alt="" aria-hidden="true"><span>CLASS CONTRIBUTION<small>VERIFICATION SYSTEM</small></span></a>
            <nav class="auth-nav-links" aria-label="Account navigation">
                <a href="<?= $page === 'home' ? '#system-overview' : 'index.php#system-overview' ?>">Overview</a>
                <a href="<?= $page === 'home' ? '#secure-records' : 'index.php#secure-records' ?>">Secure records</a>
            </nav>
            <div class="auth-nav-actions">
                <a class="auth-nav-login" href="<?= $page === 'login' ? '#auth-panel' : 'index.php?page=login#auth-panel' ?>" <?= $page === 'login' ? 'data-auth-toggle aria-controls="auth-panel" aria-expanded="true"' : '' ?>>Log in</a>
                <a class="auth-nav-register" href="<?= $page === 'register' ? '#auth-panel' : 'index.php?page=register#auth-panel' ?>" <?= $page === 'register' ? 'data-auth-toggle aria-controls="auth-panel" aria-expanded="true"' : '' ?>>Register</a>
            </div>
        </header>
    <main class="login-card auth-shell <?= $page === 'home' ? 'auth-hero-only' : '' ?>" id="main-content" tabindex="-1">
        <aside class="auth-showcase" aria-label="Class contribution verification system">
            <div class="showcase-copy" id="class-contribution">
                <p class="showcase-kicker">MADE FOR YOUR CLASS</p>
                <h2>Every contribution.<br>Clear and <span>accounted</span> for.</h2>
                <p>Keep class records organized, stay on top of requests, and make every contribution easy to verify.</p>
            </div>
            <div class="showcase-highlight" id="trusted-records">
                <span class="highlight-check" aria-hidden="true">✓</span>
                <span class="highlight-copy"><small>CLASS CONTRIBUTION RECORDS</small><strong>One trusted place</strong><span>Requests, payment proof, and review status—together.</span></span>
                <span class="highlight-status"><span aria-hidden="true"></span>Organized</span>
            </div>
            <div class="auth-hero-actions">
                <a class="button button-primary" href="index.php?page=register#auth-panel">Get started <span aria-hidden="true">→</span></a>
                <a class="auth-hero-secondary" href="index.php?page=login#auth-panel">Log in</a>
            </div>
            <?php if ($page === 'home'): ?>
                <a class="hero-scroll" href="#system-overview"><span>Explore how the system works</span><span aria-hidden="true">↓</span></a>
            <?php endif; ?>
            <div class="showcase-orbit showcase-orbit-one" aria-hidden="true"></div>
            <div class="showcase-orbit showcase-orbit-two" aria-hidden="true"></div>
        </aside>
        <?php if ($page !== 'home'): ?>
        <div class="auth-content" id="auth-panel">
        <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>" aria-live="<?= $flash['type'] === 'error' ? 'assertive' : 'polite' ?>"><?= e($flash['message']) ?></div><?php endif; ?>
        <?php if ($page === 'forgot_password'): ?>
            <div class="auth-heading"><p class="eyebrow">ACCOUNT RECOVERY</p><h1>Forgot your password?</h1><p class="muted">Enter your email and, if it belongs to an eligible account, we’ll send a one-time reset link.</p></div>
            <?php if (!$passwordResetMailReady): ?><div class="alert alert-warning" role="status">Password reset email is not configured yet. Set up Gmail SMTP in the private <code>.env</code> file or contact the system administrator.</div><?php endif; ?>
            <form method="post" class="stack-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="request_password_reset">
                <label>Email address<input type="email" name="email" required autocomplete="email" placeholder="name@school.edu"></label>
                <button class="button button-primary full-width" type="submit" <?= $passwordResetMailReady ? '' : 'disabled' ?>>Send reset link</button>
            </form>
            <p class="auth-footer"><a href="index.php?page=login#auth-panel">Back to sign in</a></p>
        <?php elseif ($page === 'reset_password'): ?>
            <div class="auth-heading"><p class="eyebrow">ACCOUNT RECOVERY</p><h1>Choose a new password</h1><p class="muted">Use at least 8 characters. Your reset link works once and expires after one hour.</p></div>
            <?php if (!$resetTokenIsValid): ?>
                <div class="alert alert-warning" role="alert">This reset link is invalid, expired, or already used. <a href="index.php?page=forgot_password">Request a new link</a>.</div>
            <?php else: ?>
                <form method="post" class="stack-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="reset_password"><input type="hidden" name="token" value="<?= e($resetToken) ?>">
                    <div class="password-group">
                        <label for="reset-password">New password</label>
                        <span class="password-field">
                            <input id="reset-password" type="password" name="password" required minlength="8" autocomplete="new-password">
                            <button class="password-toggle" type="button" data-password-toggle aria-controls="reset-password" aria-label="Show password" aria-pressed="false">
                                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle><path class="password-eye-slash" d="m3 3 18 18"></path></svg>
                            </button>
                        </span>
                    </div>
                    <div class="password-group">
                        <label for="reset-password-confirmation">Confirm new password</label>
                        <span class="password-field">
                            <input id="reset-password-confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
                            <button class="password-toggle" type="button" data-password-toggle aria-controls="reset-password-confirmation" aria-label="Show password" aria-pressed="false">
                                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle><path class="password-eye-slash" d="m3 3 18 18"></path></svg>
                            </button>
                        </span>
                    </div>
                    <button class="button button-primary full-width" type="submit">Reset password</button>
                </form>
            <?php endif; ?>
            <p class="auth-footer"><a href="index.php?page=login#auth-panel">Back to sign in</a></p>
        <?php elseif ($page === 'register'): ?>
            <div class="auth-heading"><p class="eyebrow">GET STARTED</p><h1>Register an account</h1><p class="muted">Teacher accounts need administrator approval. Student, parent, and class treasurer accounts need teacher approval.</p></div>
            <form method="post" class="stack-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="register">
                <label>Account type<select id="registration-role" name="role" required><option value="student">Student</option><option value="parent">Parent</option><option value="teacher">Teacher</option><option value="class_treasurer">Class Treasurer</option></select></label>
                <label>Full name<input name="full_name" required maxlength="150" placeholder="Last name, First name"></label>
                <label>Email address<input type="email" name="email" required maxlength="190" autocomplete="email"></label>
                <label><span id="reference-label" aria-live="polite">Student ID number</span><input id="registration-reference" name="reference_no" maxlength="80" placeholder="e.g. 2024-00121" required></label>
                <label id="course-field"><span id="course-label" aria-live="polite">Course &amp; section</span><input id="registration-course" name="course_department" maxlength="160" placeholder="e.g. BSCS 2 - Section A" required></label>
                <div class="password-group">
                    <label for="register-password">Password</label>
                    <span class="password-field">
                        <input id="register-password" type="password" name="password" required minlength="8" autocomplete="new-password">
                        <button class="password-toggle" type="button" data-password-toggle aria-controls="register-password" aria-label="Show password" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle><path class="password-eye-slash" d="m3 3 18 18"></path></svg>
                        </button>
                    </span>
                </div>
                <div class="password-group">
                    <label for="register-password-confirmation">Confirm password</label>
                    <span class="password-field">
                        <input id="register-password-confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
                        <button class="password-toggle" type="button" data-password-toggle aria-controls="register-password-confirmation" aria-label="Show password" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle><path class="password-eye-slash" d="m3 3 18 18"></path></svg>
                        </button>
                    </span>
                </div>
                <button class="button button-primary full-width" type="submit">Submit registration</button>
            </form>
            <p class="auth-footer">You can sign in after the appropriate school staff member approves your account.</p>
            <p class="auth-footer">Already registered? <a href="index.php?page=login#auth-panel">Sign in</a></p>
        <?php else: ?>
            <div class="auth-heading"><p class="eyebrow">WELCOME BACK</p><h1>Sign in to your account</h1><p class="muted">Access your class contribution records securely.</p></div>
            <?php $loginHasError = $flash !== null && $flash['type'] === 'error'; ?>
            <form method="post" class="stack-form" <?= $loginHasError ? 'data-clear-credentials autocomplete="off"' : '' ?>>
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="login">
                <label>Email address<input type="email" name="email" required autocomplete="<?= $loginHasError ? 'off' : 'username' ?>" placeholder="name@school.edu"></label>
                <div class="password-group">
                    <label for="login-password">Password</label>
                    <span class="password-field">
                        <input id="login-password" type="password" name="password" required autocomplete="<?= $loginHasError ? 'off' : 'current-password' ?>">
                        <button class="password-toggle" type="button" data-password-toggle aria-controls="login-password" aria-label="Show password" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle><path class="password-eye-slash" d="m3 3 18 18"></path></svg>
                        </button>
                    </span>
                </div>
                <button class="button button-primary full-width" type="submit">Sign in</button>
            </form>
            <p class="auth-footer">Need an account? <a href="index.php?page=register#auth-panel">Register here</a></p>
            <p class="auth-footer"><a href="index.php?page=forgot_password#auth-panel">Forgot password?</a></p>
        <?php endif; ?>
        </div>
        <?php endif; ?>
    </main>
    <?php if ($page === 'home'): ?>
        <section class="landing-details" id="system-overview" aria-labelledby="system-overview-title">
            <div class="landing-section-heading">
                <p class="showcase-kicker">HOW IT WORKS</p>
                <h2 id="system-overview-title">From contribution setup to verified record.</h2>
                <p>A simple workflow helps families and school staff stay on the same page about class contributions.</p>
            </div>
            <div class="overview-grid">
                <article class="overview-card">
                    <span class="overview-number">01 / SET UP</span>
                    <h3>Contributions are clearly defined</h3>
                    <p>Teachers enter the contribution amount and deadline. An administrator reviews new contribution types before they become available.</p>
                </article>
                <article class="overview-card">
                    <span class="overview-number">02 / SUBMIT</span>
                    <h3>Payment details stay together</h3>
                    <p>Parents or students can submit a payment request with the date, amount, payment method, and optional proof of payment.</p>
                </article>
                <article class="overview-card">
                    <span class="overview-number">03 / REVIEW</span>
                    <h3>Requests get a clear status</h3>
                    <p>Teachers and class treasurers review submitted payments. Students and families can follow the result in contribution history.</p>
                </article>
            </div>
        </section>
        <section class="landing-details secure-records-section" id="secure-records" aria-labelledby="secure-records-title">
            <div class="landing-section-heading">
                <p class="showcase-kicker">CLEAR &amp; ACCOUNTABLE</p>
                <h2 id="secure-records-title">Records that are easier to check and follow.</h2>
                <p>Keep contribution information organized without losing sight of who needs to act next.</p>
            </div>
            <div class="security-grid">
                <article class="security-card">
                    <span class="security-icon" aria-hidden="true">01</span>
                    <div><h3>Role-based access</h3><p>Students, parents, teachers, class treasurers, and administrators get tools suited to their role.</p></div>
                </article>
                <article class="security-card">
                    <span class="security-icon" aria-hidden="true">02</span>
                    <div><h3>Proof with the request</h3><p>Payment references and optional proof stay alongside the details that reviewers need.</p></div>
                </article>
                <article class="security-card">
                    <span class="security-icon" aria-hidden="true">03</span>
                    <div><h3>Review status and history</h3><p>See whether a contribution is pending, verified, or needs attention, with records kept in one history.</p></div>
                </article>
            </div>
            <div class="record-status-overview" aria-labelledby="record-status-title">
                <div class="record-status-heading">
                    <p class="showcase-kicker">PAYMENT STATUS</p>
                    <h3 id="record-status-title">Know what happens next.</h3>
                    <p>Each request has a clear outcome, and your balance reflects the review.</p>
                </div>
                <div class="record-status-grid">
                    <article class="record-status-card">
                        <span class="record-status-label record-status-pending">Pending review</span>
                        <p>Waiting for a teacher or class treasurer to check the request.</p>
                    </article>
                    <article class="record-status-card">
                        <span class="record-status-label record-status-verified">Verified</span>
                        <p>Confirmed payments count toward the verified total.</p>
                    </article>
                    <article class="record-status-card">
                        <span class="record-status-label record-status-declined">Rejected or not verified</span>
                        <p>These requests do not count as paid toward the contribution.</p>
                    </article>
                </div>
            </div>
        </section>
    <?php endif; ?>
    </div>
