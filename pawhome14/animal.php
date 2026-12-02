<?php
require_once __DIR__ . '/includes/functions.php';

$id = (int) ($_POST['animal_id'] ?? $_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT id, name, type, age, description, image_url, created_at FROM animals WHERE id = :id');
$stmt->execute([':id' => $id]);
$animal = $stmt->fetch();
if (!$animal) {
    http_response_code(404);
    flash('error', 'Жануар табылмады.');
    redirect('animals.php');
}

$errors = [];
$body   = '';
$self   = 'animal.php?id=' . (int) $animal['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login(); // пікір жазу және жою үшін кіру керек
    $action = $_POST['action'] ?? '';

    if (!csrf_valid()) {
        flash('error', 'Сұраныс қабылданбады. Қайталап көріңіз.');
        redirect($self);
    }

    if ($action === 'add_comment') {
        $body = trim($_POST['body'] ?? '');
        if (mb_strlen($body) < 3 || mb_strlen($body) > 500) {
            $errors[] = 'Пікір 3 пен 500 таңба аралығында болуы керек.';
        }
        // Спамнан қорғау: бір пайдаланушы 10 секундта бір реттен көп жаза алмайды.
        if (!$errors && time() - (int) ($_SESSION['last_comment_at'] ?? 0) < 10) {
            $errors[] = 'Тым жиі жазып жатырсыз. Бірнеше секунд күтіңіз.';
        }
        if (!$errors) {
            db()->prepare('INSERT INTO comments (animal_id, user_id, body) VALUES (:animal, :user, :body)')
                ->execute([':animal' => $animal['id'], ':user' => $_SESSION['user_id'], ':body' => $body]);
            $_SESSION['last_comment_at'] = time();
            flash('success', 'Пікіріңіз қосылды.');
            redirect($self . '#comments');
        }
    } elseif ($action === 'delete_comment') {
        $commentId = (int) ($_POST['comment_id'] ?? 0);
        if (is_admin()) {
            $del = db()->prepare('DELETE FROM comments WHERE id = :id AND animal_id = :animal');
            $del->execute([':id' => $commentId, ':animal' => $animal['id']]);
        } else {
            // Қарапайым пайдаланушы тек өз пікірін жоя алады.
            $del = db()->prepare('DELETE FROM comments WHERE id = :id AND animal_id = :animal AND user_id = :user');
            $del->execute([':id' => $commentId, ':animal' => $animal['id'], ':user' => $_SESSION['user_id']]);
        }
        if ($del->rowCount() > 0) {
            flash('success', 'Пікір жойылды.');
        } else {
            flash('error', 'Пікірді жою мүмкін болмады.');
        }
        redirect($self . '#comments');
    }
}

$cStmt = db()->prepare(
    'SELECT c.id, c.user_id, c.body, c.created_at, u.full_name, u.avatar, u.role
     FROM comments c JOIN users u ON u.id = c.user_id
     WHERE c.animal_id = :id ORDER BY c.created_at DESC, c.id DESC'
);
$cStmt->execute([':id' => $animal['id']]);
$comments = $cStmt->fetchAll();

$pageTitle  = $animal['name'];
$activePage = 'animals';
require __DIR__ . '/includes/header.php';
?>
<main class="catalog">
    <p class="back-link"><a href="animals.php">&larr; Барлық жануарлар</a></p>

    <section class="animal-detail">
        <img src="<?= e($animal['image_url']) ?>" alt="<?= e($animal['name']) ?>">
        <div class="animal-detail-info">
            <span class="eyebrow"><?= e(type_icon($animal['type']) . ' ' . type_label($animal['type'])) ?> · <?= e($animal['age']) ?></span>
            <h1><?= e($animal['name']) ?></h1>
            <p><?= e($animal['description']) ?></p>
            <p class="muted">Қосылған күні: <?= e(fmt_date($animal['created_at'])) ?></p>
            <a class="btn btn-primary" href="contact.php?animal_id=<?= (int) $animal['id'] ?>">Асырап алу сұрауы &rarr;</a>
        </div>
    </section>

    <section id="comments" class="comments">
        <h2 class="section-title">Пікірлер (<?= count($comments) ?>)</h2>

        <?php if (is_logged_in()): ?>
            <form method="post" action="<?= e($self) ?>#comments" class="comment-form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_comment">
                <input type="hidden" name="animal_id" value="<?= (int) $animal['id'] ?>">
                <div class="form-group">
                    <label for="body">Пікір қалдыру</label>
                    <textarea id="body" name="body" rows="3" minlength="3" maxlength="500" placeholder="Осы жануар туралы ойыңызды жазыңыз..." required><?= e($body) ?></textarea>
                </div>
                <?php if ($errors): ?>
                    <div class="form-message error" role="alert">
                        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <button class="btn btn-primary" type="submit">Жіберу</button>
            </form>
        <?php else: ?>
            <p class="auth-note"><a href="login.php">Кіріңіз</a> немесе <a href="register.php">тіркеліңіз</a>, сонда пікір қалдыра аласыз.</p>
        <?php endif; ?>

        <?php if (!$comments): ?>
            <div class="empty-state"><span>💬</span><p>Әзірге пікір жоқ. Біріншілердің бірі болыңыз.</p></div>
        <?php else: ?>
            <div class="comment-list">
                <?php foreach ($comments as $c): ?>
                    <article class="comment">
                        <?= avatar_html($c['avatar'], $c['full_name'], 'avatar-md') ?>
                        <div class="comment-body">
                            <div class="comment-top">
                                <strong><?= e($c['full_name']) ?></strong>
                                <?php if ($c['role'] === 'admin'): ?><span class="role-badge role-admin">Әкімші</span><?php endif; ?>
                                <small class="muted"><?= e(fmt_date($c['created_at'], true)) ?></small>
                            </div>
                            <p class="request-text"><?= e($c['body']) ?></p>
                        </div>
                        <?php if (is_logged_in() && (is_admin() || (int) $c['user_id'] === (int) $_SESSION['user_id'])): ?>
                            <form method="post" action="<?= e($self) ?>" data-confirm="Пікірді жоясыз ба?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_comment">
                                <input type="hidden" name="animal_id" value="<?= (int) $animal['id'] ?>">
                                <input type="hidden" name="comment_id" value="<?= (int) $c['id'] ?>">
                                <button type="submit" class="btn-small btn-danger">Жою</button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
