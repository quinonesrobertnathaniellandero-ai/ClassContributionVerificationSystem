<?php
declare(strict_types=1);

function appConfigValue(string $key, string $default): string
{
    $environmentValue = getenv($key);
    if (is_string($environmentValue) && $environmentValue !== '') {
        return $environmentValue;
    }

    static $settings;
    if ($settings === null) {
        $envPath = __DIR__ . '/.env';
        if (!is_file($envPath)) {
            $settings = [];
        } else {
            $settings = parse_ini_file($envPath, false, INI_SCANNER_RAW);
            if ($settings === false) {
                throw new RuntimeException('The .env file could not be parsed.');
            }
        }
    }

    $value = $settings[$key] ?? $default;
    if (!is_string($value)) {
        throw new RuntimeException($key . ' must be a string value.');
    }

    return trim($value);
}

define('DB_HOST', appConfigValue('DB_HOST', '127.0.0.1'));
define('DB_NAME', appConfigValue('DB_NAME', 'class_contribution_verification'));
define('DB_USER', appConfigValue('DB_USER', 'root'));
define('DB_PASS', appConfigValue('DB_PASS', ''));
const MAX_PROOF_SIZE = 5 * 1024 * 1024;
const DEMO_PASSWORD_HASH = '$2y$10$5KvwtBtjX6t7HyrcxGQxKebZ4oXGxIHlqV3RshsqDR06r6P1y6SQ.';
const LEGACY_DEMO_PASSWORD_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

function db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    return $pdo;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $page = 'home'): void
{
    header('Location: index.php?page=' . rawurlencode($page));
    exit;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrfToken(), $submitted)) {
        http_response_code(400);
        exit('Invalid request token. Please reload the page and try again.');
    }
}

function currentUser(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, full_name, email, role, status, reference_no, course_department FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || $user['status'] !== 'approved') {
        unset($_SESSION['user_id']);
        return null;
    }
    return $user;
}

function requireRole(array $allowed): void
{
    $user = currentUser();
    if (!$user || !in_array($user['role'], $allowed, true)) {
        http_response_code(403);
        exit('You do not have permission to perform this action.');
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function getFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function roleLabel(string $role): string
{
    return match ($role) {
        'class_treasurer' => 'Class Treasurer',
        'admin' => 'Administrator',
        default => ucfirst($role),
    };
}
