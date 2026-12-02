<?php
require_once __DIR__ . '/includes/functions.php';
require_login(); 

$user = current_user();
if (!$user) {  
    $_SESSION = [];
    redirect('login.php');
}

$reqStmt = db()->prepare(
    'SELECT r.id, r.animal_id, r.animal_name, r.message, r.status, r.created_at, a.image_url
     FROM adoption_requests r LEFT JOIN animals a ON a.id = r.animal_id
     WHERE r.user_id = :uid ORDER BY r.created_at DESC, r.id DESC'
);
$reqStmt->execute([':uid' => $_SESSION['user_id']]);
$myRequests = $reqStmt->fetchAll();

$animalsTotal = (int) db()->query('SELECT COUNT(*) FROM animals')->fetchColumn();
$newTotal     = new_request_count();
$isAdmin      = is_admin();

$pageTitle = 'Жеке кабинет';
$activePage = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<main class="catalog">
    <div class="catalog-heading">
        <span class="eyebrow">Жеке кабинет</span>
        <h1>Сәлем, <?= e($user['full_name']) ?>! 👋</h1>
        <p><?= e($user['email']) ?> · <span class="role-badge role-<?= e($user['role']) ?>"><?= e(role_label($user['role'])) ?></span> · тіркелген күні: <?= e(fmt_date($user['created_at'])) ?></p>
    </div>

    <div class="stat-grid">
        <a class="stat-card" href="#my-requests"><strong><?= count($myRequests) ?></strong><span>менің өтінімдерім</span></a>
        <?php if ($isAdmin): ?>
            <a class="stat-card" href="manage.php"><strong><?= $animalsTotal ?></strong><span>жануар базада</span></a>
            <a class="stat-card" href="requests.php"><strong><?= $newTotal ?></strong><span>жаңа өтінім (барлығы)</span></a>
        <?php else: ?>
            <a class="stat-card" href="animals.php"><strong><?= $animalsTotal ?></strong><span>жануар үй күтуде</span></a>
            <a class="stat-card" href="profile.php"><strong>👤</strong><span>менің профилім</span></a>
        <?php endif; ?>
    </div>

    <div class="quick-actions">
        <a href="animals.php" class="btn btn-primary">Жануарларды қарау</a>
        <a href="contact.php" class="btn btn-outline">Жаңа өтінім</a>
        <a href="profile.php" class="btn btn-outline">Профиль</a>
        <?php if ($isAdmin): ?>
            <a href="manage.php" class="btn btn-outline">Жануарларды басқару</a>
            <a href="requests.php" class="btn btn-outline">Барлық өтінімдер</a>
        <?php endif; ?>
    </div>

    <h2 class="section-title" id="my-requests">Менің өтінімдерім</h2>
    <?php if (!$myRequests): ?>
        <div class="empty-state">
            <span>📭</span>
            <p>Әзірге өтінім жоқ. Жануарды таңдап, алғашқы өтініміңізді қалдырыңыз.</p>
            <a class="btn btn-primary" href="animals.php">Жануарларды қарау</a>
        </div>
    <?php else: ?>
        <div class="request-list">
            <?php foreach ($myRequests as $r): ?>
                <article class="request-card">
                    <?php if ($r['image_url']): ?>
                        <img class="request-thumb" src="<?= e($r['image_url']) ?>" alt="">
                    <?php else: ?>
                        <div class="request-thumb request-thumb-empty">💬</div>
                    <?php endif; ?>
                    <div class="request-body">
                        <div class="request-top">
                            <h3>
                                <?php if ($r['animal_id']): ?>
                                    <a href="contact.php?animal_id=<?= (int) $r['animal_id'] ?>"><?= e($r['animal_name'] ?? 'Жануар') ?></a>
                                <?php else: ?>
                                    <?= e($r['animal_name'] ?? 'Жалпы сұрақ') ?>
                                <?php endif; ?>
                            </h3>
                            <span class="badge badge-<?= e($r['status']) ?>"><?= e(status_label($r['status'])) ?></span>
                        </div>
                        <p class="request-text"><?= e($r['message']) ?></p>
                        <small><?= e(fmt_date($r['created_at'], true)) ?></small>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
