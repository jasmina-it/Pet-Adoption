<?php

date_default_timezone_set('Asia/Almaty');

// Қауіпсіздік тақырыптары: clickjacking, MIME sniffing және сыртқы скрипттерден қорғау.
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' https: data:; "
        . "style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; "
        . "script-src 'self'; frame-ancestors 'self'; form-action 'self'; base-uri 'self'");
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}
require_once __DIR__ . '/../config/db.php';

const REQUEST_STATUSES = [
    'new'        => 'Жаңа',
    'processing' => 'Өңделуде',
    'done'       => 'Аяқталды',
];

set_exception_handler(function (Throwable $ex): void {
    error_log((string) $ex);
    if (!headers_sent()) {
        http_response_code(500);
    }
    $hint = $ex instanceof PDOException
        ? 'Дерекқорға қосылу мүмкін болмады. XAMPP-та MySQL іске қосылғанын, database/schema.sql импортталғанын және config/db.php ішіндегі логин/парольді тексеріңіз.'
        : 'Күтпеген қате пайда болды. Бетті жаңартып көріңіз.';
    echo '<!DOCTYPE html><html lang="kk"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>Қате | PawHome</title><link rel="stylesheet" href="css/style.css"></head><body>'
        . '<main class="auth-page"><section class="auth-card"><div class="auth-icon">😿</div><h1>Бір нәрсе дұрыс емес</h1>'
        . '<p class="auth-subtitle">' . htmlspecialchars($hint, ENT_QUOTES, 'UTF-8') . '</p>'
        . '<a href="index.php" class="btn btn-primary auth-submit">Басты бетке</a></section></main></body></html>';
});

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

const AVATAR_MAX_BYTES  = 2 * 1024 * 1024;
const AVATAR_MAX_PIXELS = 4000;
const AVATAR_TYPES      = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

/** Ағымдағы пайдаланушы (рөлі әр сұраныста дерекқордан алынады, сессияға сенбейміз). */
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (isset($_SESSION['user_id'])) {
            $stmt = db()->prepare('SELECT id, full_name, email, role, avatar, created_at FROM users WHERE id = :id');
            $stmt->execute([':id' => $_SESSION['user_id']]);
            $user = $stmt->fetch() ?: null;
        }
    }
    return $user;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

/** Тек admin кіре алатын беттер үшін. Қарапайым пайдаланушы жеке кабинетке қайтарылады. */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        flash('error', 'Бұл бөлімге тек әкімші кіре алады.');
        redirect('dashboard.php');
    }
}

function role_label(string $role): string
{
    return $role === 'admin' ? 'Әкімші' : 'Пайдаланушы';
}

function avatar_filename_valid(?string $name): bool
{
    return $name !== null && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name) === 1;
}

/** Аватар суреті немесе аты бойынша бірінші әріпі бар дөңгелек. */
function avatar_html(?string $avatar, string $name, string $class = ''): string
{
    $cls = trim('avatar ' . $class);
    if (avatar_filename_valid($avatar)) {
        return '<img class="' . e($cls) . '" src="uploads/avatars/' . e($avatar) . '" alt="' . e($name) . '">';
    }
    $initial = mb_strtoupper(mb_substr(trim($name) !== '' ? trim($name) : '?', 0, 1));
    return '<span class="' . e($cls . ' avatar-initial') . '" aria-hidden="true">' . e($initial) . '</span>';
}

/**
 * Жүктелген суретті тексеріп, uploads/avatars ішіне сақтайды.
 * Қайтарады: [сақталған файл аты, null] немесе [null, қате хабары].
 */
function save_avatar(array $file): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return [null, 'Файл дұрыс жүктелмеді.'];
    }
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return [null, 'Файл таңдалмады.'];
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return [null, 'Файл тым үлкен (ең көбі 2 МБ).'];
        default:
            return [null, 'Файлды жүктеу кезінде қате шықты.'];
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return [null, 'Файл дұрыс жүктелмеді.'];
    }
    if ($file['size'] <= 0 || $file['size'] > AVATAR_MAX_BYTES) {
        return [null, 'Файл өлшемі 2 МБ-тан аспауы керек.'];
    }

    // Түрін клиент жіберген атынан емес, файлдың өз мазмұнынан анықтаймыз.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(AVATAR_TYPES[$mime])) {
        return [null, 'Тек JPG, PNG немесе WebP суреттері рұқсат етіледі.'];
    }
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || $info[0] < 1 || $info[1] < 1
        || $info[0] > AVATAR_MAX_PIXELS || $info[1] > AVATAR_MAX_PIXELS) {
        return [null, 'Сурет бүлінген немесе тым үлкен (ең көбі 4000x4000 пиксель).'];
    }

    $dir = __DIR__ . '/../uploads/avatars';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return [null, 'Сурет сақталатын бума жасалмады.'];
    }
    // Файл атын өзіміз құрамыз: түпнұсқа атау жолға түспейді.
    $name = bin2hex(random_bytes(16)) . '.' . AVATAR_TYPES[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, 'Файлды сақтау мүмкін болмады.'];
    }
    return [$name, null];
}

function delete_avatar_file(?string $name): void
{
    if (avatar_filename_valid($name)) {
        $path = __DIR__ . '/../uploads/avatars/' . $name;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

function require_login(): void
{
    if (!is_logged_in()) {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $path  = basename((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
            $query = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
            $_SESSION['intended'] = $path . ($query !== '' ? '?' . $query : '');
        }
        flash('error', 'Бұл бетті көру үшін жүйеге кіріңіз.');
        redirect('login.php');
    }
}

function pull_intended(string $default = 'dashboard.php'): string
{
    $target = $_SESSION['intended'] ?? '';
    unset($_SESSION['intended']);
    return preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$/', $target) ? $target : $default;
}

function require_guest(): void
{
    if (is_logged_in()) {
        redirect('dashboard.php');
    }
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}


function type_label(string $type): string
{
    return $type === 'dog' ? 'Ит' : 'Мысық';
}

function type_icon(string $type): string
{
    return $type === 'dog' ? '🐶' : '🐱';
}

function status_label(string $status): string
{
    return REQUEST_STATUSES[$status] ?? $status;
}

function fmt_date(?string $timestamp, bool $withTime = false): string
{
    $time = $timestamp ? strtotime($timestamp) : false;
    return $time ? date($withTime ? 'd.m.Y H:i' : 'd.m.Y', $time) : '—';
}

function new_request_count(): int
{
    static $count = null;
    if ($count === null) {
        $count = 0;
        if (!is_admin()) {
            return $count;
        }
        try {
            $count = (int) db()->query("SELECT COUNT(*) FROM adoption_requests WHERE status = 'new'")->fetchColumn();
        } catch (Throwable $ex) {
            $count = 0; // the table may not exist yet; do not break the whole page
        }
    }
    return $count;
}

function render_animal_card(array $a): void
{
    ?>
    <article class="animal-card">
        <div class="animal-photo">
            <img src="<?= e($a['image_url']) ?>" alt="<?= e($a['name']) ?>" loading="lazy">
            <span class="animal-type"><?= e(type_icon($a['type']) . ' ' . type_label($a['type'])) ?></span>
        </div>
        <div class="animal-info">
            <h2><?= e($a['name']) ?></h2>
            <p class="animal-age"><?= e($a['age']) ?></p>
            <p><?= e($a['description']) ?></p>
            <a class="animal-btn" href="contact.php?animal_id=<?= (int) $a['id'] ?>">Асырап алу сұрауы &rarr;</a>
            <a class="animal-more" href="animal.php?id=<?= (int) $a['id'] ?>">Толығырақ және пікірлер</a>
        </div>
    </article>
    <?php
}
