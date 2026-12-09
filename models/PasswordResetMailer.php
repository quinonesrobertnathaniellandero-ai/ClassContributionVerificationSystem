<?php
declare(strict_types=1);

function passwordResetMailSettings(): array
{
    static $settings;
    if ($settings !== null) {
        return $settings;
    }

    $envPath = APP_ROOT . '/.env';
    if (!is_file($envPath)) {
        throw new RuntimeException('The .env file is missing.');
    }

    $settings = parse_ini_file($envPath, false, INI_SCANNER_RAW);
    if ($settings === false) {
        throw new RuntimeException('The .env file could not be parsed.');
    }

    return $settings;
}

function passwordResetMailValue(array $settings, string $key): string
{
    $value = getenv($key);
    if (!is_string($value) || $value === '') {
        $value = $settings[$key] ?? '';
    }
    if (!is_string($value)) {
        return '';
    }

    $value = trim($value);
    return in_array(strtolower($value), ['null', 'none', 'false'], true) ? '' : $value;
}

function passwordResetMailIsConfigured(?array $settings = null): bool
{
    $settings ??= passwordResetMailSettings();
    $mailer = strtolower(passwordResetMailValue($settings, 'MAIL_MAILER'));
    $host = passwordResetMailValue($settings, 'MAIL_HOST');
    $port = filter_var(passwordResetMailValue($settings, 'MAIL_PORT'), FILTER_VALIDATE_INT);
    $scheme = strtolower(passwordResetMailValue($settings, 'MAIL_SCHEME'));
    $username = passwordResetMailValue($settings, 'MAIL_USERNAME');
    $password = preg_replace('/\s+/', '', passwordResetMailValue($settings, 'MAIL_PASSWORD'));
    $sender = passwordResetMailValue($settings, 'MAIL_FROM_ADDRESS');
    $appUrl = passwordResetMailValue($settings, 'APP_URL');
    $urlParts = parse_url($appUrl);
    $appUrlPort = is_array($urlParts) ? ($urlParts['port'] ?? null) : null;

    return $mailer === 'smtp' &&
        $host !== '' &&
        $port !== false && $port >= 1 && $port <= 65535 &&
        in_array($scheme, ['tls', 'ssl'], true) &&
        $username !== '' &&
        $password !== '' &&
        filter_var($sender, FILTER_VALIDATE_EMAIL) !== false &&
        is_array($urlParts) &&
        in_array(strtolower((string) ($urlParts['scheme'] ?? '')), ['http', 'https'], true) &&
        !empty($urlParts['host']) &&
        ($appUrlPort === null || ($appUrlPort >= 1 && $appUrlPort <= 65535)) &&
        !isset($urlParts['user']) &&
        !isset($urlParts['pass']);
}

function passwordResetUrl(string $token, array $settings): string
{
    $appUrl = passwordResetMailValue($settings, 'APP_URL');
    $urlParts = parse_url($appUrl);
    if (!is_array($urlParts) || empty($urlParts['scheme']) || empty($urlParts['host'])) {
        throw new RuntimeException('APP_URL must contain an absolute URL.');
    }

    $origin = $urlParts['scheme'] . '://' . $urlParts['host'];
    if (isset($urlParts['port'])) {
        $origin .= ':' . $urlParts['port'];
    }

    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $appDirectory = dirname($scriptName);
    $appPath = $appDirectory === '/' || $appDirectory === '.' ? '' : '/' . trim($appDirectory, '/');

    return $origin . $appPath . '/index.php?' . http_build_query([
        'page' => 'reset_password',
        'token' => $token,
    ]);
}

function sendPasswordResetEmail(string $recipientEmail, string $recipientName, string $resetUrl, array $settings): void
{
    $mailer = new PHPMailer\PHPMailer\PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = passwordResetMailValue($settings, 'MAIL_HOST');
    $mailer->Port = (int) passwordResetMailValue($settings, 'MAIL_PORT');
    $mailer->SMTPAuth = true;
    $mailer->Username = passwordResetMailValue($settings, 'MAIL_USERNAME');
    $mailer->Password = preg_replace('/\s+/', '', passwordResetMailValue($settings, 'MAIL_PASSWORD'));
    $mailer->SMTPSecure = passwordResetMailValue($settings, 'MAIL_SCHEME') === 'ssl'
        ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mailer->Timeout = 12;
    $mailer->CharSet = PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8;
    $mailer->setFrom(
        passwordResetMailValue($settings, 'MAIL_FROM_ADDRESS'),
        passwordResetMailValue($settings, 'MAIL_FROM_NAME') ?: 'Class Contribution'
    );
    $mailer->addAddress($recipientEmail, $recipientName);
    $mailer->isHTML(true);
    $mailer->Subject = 'Reset your Class Contribution password';
    $safeName = htmlspecialchars($recipientName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $mailer->Body = '<p>Hello ' . $safeName . ',</p><p>We received a request to reset your Class Contribution password.</p><p><a href="' . $safeUrl . '">Reset your password</a></p><p>This link expires in one hour and can only be used once. If you did not request this, you can ignore this email.</p>';
    $mailer->AltBody = "Hello {$recipientName},\n\nWe received a request to reset your Class Contribution password.\n\nReset your password: {$resetUrl}\n\nThis link expires in one hour and can only be used once. If you did not request this, you can ignore this email.";
    $mailer->send();
}
