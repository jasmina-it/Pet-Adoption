<?php
require_once __DIR__ . '/functions.php';
$pageTitle  = $pageTitle  ?? 'PawHome';
$activePage = $activePage ?? '';
$flash      = get_flash();
$newCount   = is_logged_in() ? new_request_count() : 0;
if (!function_exists('nav_class')) {
    function nav_class(string $name, string $active): string
    {
        return $name === $active ? ' class="active" aria-current="page"' : '';
    }
}
?>
<!DOCTYPE html>
<html lang="kk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="PawHome: панахана жануарларына жаңа үй табуға көмектесеміз.">
    <title><?= e($pageTitle) ?> | PawHome</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="header">
    <nav class="navbar">
        <a href="index.php" class="logo">🐾 PawHome</a>
        <button type="button" class="menu-toggle" aria-label="Мәзірді ашу" aria-expanded="false">☰</button>
        <div class="nav-links">
            <a href="index.php"<?= nav_class('home', $activePage) ?>>Басты бет</a>
            <a href="animals.php"<?= nav_class('animals', $activePage) ?>>Біздің жануарлар</a>
            <a href="contact.php"<?= nav_class('contact', $activePage) ?>>Байланыс</a>
            <a href="index.php#about">Біз туралы</a>
            <?php if (is_logged_in()): ?>
                <?php if (is_admin()): ?>
                    <a href="manage.php"<?= nav_class('manage', $activePage) ?>>Жануарларды басқару</a>
                    <a href="requests.php"<?= nav_class('requests', $activePage) ?>>Өтінімдер<?php if ($newCount > 0): ?> <span class="nav-badge" title="Жаңа өтінімдер"><?= $newCount ?></span><?php endif; ?></a>
                <?php endif; ?>
                <a href="dashboard.php"<?= nav_class('dashboard', $activePage) ?>>Жеке кабинет</a>
                <a href="profile.php" class="nav-profile<?= $activePage === 'profile' ? ' active' : '' ?>"<?= $activePage === 'profile' ? ' aria-current="page"' : '' ?>>
                    <?php $me = current_user(); ?>
                    <?= avatar_html($me['avatar'] ?? null, $me['full_name'] ?? '', 'avatar-sm') ?>
                    <span>Профиль</span>
                </a>
                <form action="logout.php" method="post" class="logout-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="login-btn">Шығу</button>
                </form>
            <?php else: ?>
                <a href="login.php" class="login-btn">Кіру</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
<?php if ($flash): ?>
    <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
