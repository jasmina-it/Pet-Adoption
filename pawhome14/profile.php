<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$user = current_user();
if (!$user) {
    $_SESSION = [];
    redirect('login.php');
}

$errors = [];
$name   = $user['full_name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!csrf_valid()) {
        $errors[] = 'Форма токені жарамсыз. Бетті жаңартып, қайталап көріңіз.';
    } elseif ($action === 'info') {
        $name = trim($_POST['full_name'] ?? '');
        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Атыңызды енгізіңіз (100 таңбаға дейін).';
        } else {
            db()->prepare('UPDATE users SET full_name = :name WHERE id = :id')
                ->execute([':name' => $name, ':id' => $user['id']]);
            $_SESSION['user_name'] = $name;
            flash('success', 'Профиль жаңартылды.');
            redirect('profile.php');
        }
    } elseif ($action === 'avatar') {
        [$saved, $error] = save_avatar($_FILES['avatar'] ?? []);
        if ($error !== null) {
            $errors[] = $error;
        } else {
            db()->prepare('UPDATE users SET avatar = :avatar WHERE id = :id')
                ->execute([':avatar' => $saved, ':id' => $user['id']]);
            delete_avatar_file($user['avatar']); // ескі суретті қалдырмаймыз
            flash('success', 'Аватар жаңартылды.');
            redirect('profile.php');
        }
    } elseif ($action === 'avatar_remove') {
        db()->prepare('UPDATE users SET avatar = NULL WHERE id = :id')->execute([':id' => $user['id']]);
        delete_avatar_file($user['avatar']);
        flash('success', 'Аватар жойылды.');
        redirect('profile.php');
    }
}

$commentCount = db()->prepare('SELECT COUNT(*) FROM comments WHERE user_id = :id');
$commentCount->execute([':id' => $user['id']]);
$commentTotal = (int) $commentCount->fetchColumn();

$pageTitle  = 'Профиль';
$activePage = 'profile';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page">
    <section class="auth-card auth-card-wide">
        <div class="profile-head">
            <?= avatar_html($user['avatar'], $user['full_name'], 'avatar-lg') ?>
            <div>
                <h1><?= e($user['full_name']) ?></h1>
                <p class="auth-subtitle">
                    <?= e($user['email']) ?><br>
                    <span class="role-badge role-<?= e($user['role']) ?>"><?= e(role_label($user['role'])) ?></span>
                    · пікір саны: <?= $commentTotal ?>
                </p>
            </div>
        </div>

        <?php if ($errors): ?>
            <div class="form-message error" role="alert">
                <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h2 class="profile-h2">Аты</h2>
        <form method="post" action="profile.php" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="info">
            <div class="form-group">
                <label for="full_name">Атыңыз</label>
                <input type="text" id="full_name" name="full_name" value="<?= e($name) ?>" maxlength="100" required>
            </div>
            <button class="btn btn-primary auth-submit" type="submit">Сақтау</button>
        </form>

        <h2 class="profile-h2">Аватар</h2>
        <form method="post" action="profile.php" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="avatar">
            <div class="form-group">
                <label for="avatar">Сурет (JPG, PNG немесе WebP, 2 МБ-қа дейін)</label>
                <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" required>
            </div>
            <button class="btn btn-primary auth-submit" type="submit">Жүктеу</button>
        </form>
        <?php if (avatar_filename_valid($user['avatar'])): ?>
            <form method="post" action="profile.php" data-confirm="Аватарды жоясыз ба?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="avatar_remove">
                <button class="btn btn-outline auth-submit cancel-link" type="submit">Аватарды жою</button>
            </form>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
