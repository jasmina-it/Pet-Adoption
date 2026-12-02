<?php

date_default_timezone_set('Asia/Almaty');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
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
        </div>
    </article>
    <?php
}
