<?php
// Application configuration and shared helpers (security services, layout, notifications)
declare(strict_types=1);

const APP_NAME = 'BlueCollar Connect';
const SESSION_TIMEOUT = 1800;               // NFR2: 30 minutes of inactivity
const UPLOAD_MAX_BYTES = 2 * 1024 * 1024;   // NFR2: 2 MB
const UPLOAD_DIR = __DIR__ . '/../storage/uploads/';   // outside the public web folder
const BASIC_PLAN_LIMIT_DEFAULT = 3;

// ---- Database settings: change these four lines for your computer or web host ----
// XAMPP defaults: host localhost, user root, empty password.
const DB_HOST = 'localhost';
const DB_NAME = 'bluecollar';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = getenv('DB_DSN') ?: 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, getenv('DB_USER') ?: DB_USER, getenv('DB_PASS') !== false ? getenv('DB_PASS') : DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,     // real prepared statements
        ]);
    }
    return $pdo;
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
    session_start();
    $timeout = (int)(getenv('SESSION_TIMEOUT') ?: SESSION_TIMEOUT);
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > $timeout) {
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['flash'] = ['error', 'Your session expired. Please log in again.'];
    }
    $_SESSION['last_activity'] = time();
}

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function current_user(): ?array { return $_SESSION['user'] ?? null; }

function require_role(string ...$roles): array
{
    $u = current_user();
    if (!$u) { redirect('login.php'); }
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        render_header('Access denied');
        echo '<div class="card"><h2>Access denied</h2><p>Your account does not have permission to open this page.</p></div>';
        render_footer();
        exit;
    }
    return $u;
}

function redirect(string $to): never { header('Location: ' . $to); exit; }

function flash(string $type, string $msg): void { $_SESSION['flash'] = [$type, $msg]; }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function check_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid form token. Please go back and try again.');
    }
}

/** Validate and store an uploaded file outside the web root. Returns stored file name or throws. */
function store_upload(array $file, array $allowedExt = ['pdf', 'jpg', 'jpeg', 'png']): string
{
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) throw new RuntimeException('Files must be 2 MB or smaller.');
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('The file could not be uploaded.');
    if ($file['size'] > UPLOAD_MAX_BYTES) throw new RuntimeException('Files must be 2 MB or smaller.');
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $okMime = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
    if (!in_array($ext, $allowedExt, true) || ($okMime[$ext] ?? '') !== $mime) {
        throw new RuntimeException('Only PDF, JPG and PNG files are allowed.');
    }
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0750, true);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) throw new RuntimeException('The file could not be saved.');
    return $name;
}

// ---------- Notification module ----------
final class NotificationService
{
    public static function notify(int $userId, string $message, ?string $link = null): void
    {
        $st = db()->prepare('INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)');
        $st->execute([$userId, $message, $link]);
    }
    public static function unreadCount(int $userId): int
    {
        $st = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $st->execute([$userId]);
        return (int)$st->fetchColumn();
    }
}

// ---------- Layout ----------
function menu_for(string $role): array
{
    return match ($role) {
        'client' => ['request.php' => 'Request a Service', 'my_requests.php' => 'My Requests', 'subscription.php' => 'Subscription', 'notifications.php' => 'Notifications'],
        'provider' => ['provider_dashboard.php' => 'Dashboard', 'provider_profile_edit.php' => 'My Profile', 'notifications.php' => 'Notifications'],
        'admin' => ['admin_providers.php' => 'Service Providers', 'admin_clients.php' => 'Clients', 'admin_services.php' => 'Services and Areas',
            'admin_payments.php' => 'Subscription Payments', 'admin_weights.php' => 'Matching Weights', 'admin_reports.php' => 'Reports'],
        default => [],
    };
}

function render_header(string $title): void
{
    $u = current_user();
    $self = basename($_SERVER['SCRIPT_NAME']);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' – ' . APP_NAME . '</title><link rel="stylesheet" href="assets/style.css"></head><body>';
    echo '<header class="top"><a class="brand" href="index.php">' . APP_NAME . '</a>';
    if ($u) {
        $n = NotificationService::unreadCount((int)$u['user_id']);
        echo '<nav class="topnav"><a class="bell" href="notifications.php" title="Notifications">&#128276;' . ($n ? '<span class="badge">' . $n . '</span>' : '') . '</a>';
        echo '<span class="who">' . e($u['full_name']) . ' (' . e(ucfirst($u['role'])) . ')</span> <a href="logout.php">Log out</a></nav>';
    }
    echo '</header><div class="wrap">';
    if ($u) {
        echo '<aside class="side">';
        foreach (menu_for($u['role']) as $href => $label) {
            echo '<a href="' . $href . '"' . ($href === $self ? ' class="on"' : '') . '>' . e($label) . '</a>';
        }
        echo '</aside>';
    }
    echo '<main class="main">';
    if (!empty($_SESSION['flash'])) {
        [$t, $m] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="flash ' . e($t) . '">' . e($m) . '</div>';
    }
}

function render_footer(): void { echo '</main></div></body></html>'; }

function stars(float $r): string
{
    $full = (int)round($r);
    return '<span class="stars" aria-label="' . number_format($r, 1) . ' out of 5">' . str_repeat('★', $full) . str_repeat('☆', 5 - $full) . '</span>';
}
