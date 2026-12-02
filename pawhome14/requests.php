<?php
require_once __DIR__ . '/includes/functions.php';
require_admin(); // тек әкімші

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = 'requests.php';
    $ret  = (string) ($_POST['return'] ?? '');
    if (preg_match('/^requests\.php(\?[A-Za-z0-9_=&%.\-]*)?$/', $ret)) {
        $back = $ret;
    }
    if (!csrf_valid()) {
        flash('error', 'Сұраныс қабылданмады. Қайталап көріңіз.');
        redirect($back);
    }
    $id     = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'status') {
        $status = $_POST['status'] ?? '';
        if (!isset(REQUEST_STATUSES[$status])) {
            flash('error', 'Күй дұрыс емес.');
        } else {
            $stmt = db()->prepare('UPDATE adoption_requests SET status = :s WHERE id = :id');
            $stmt->execute([':s' => $status, ':id' => $id]);
            flash('success', 'Өтініш күйі жаңартылды: ' . status_label($status) . '.');
        }
    } elseif ($action === 'delete') {
        $stmt = db()->prepare('DELETE FROM adoption_requests WHERE id = :id');
        $stmt->execute([':id' => $id]);
        flash($stmt->rowCount() > 0 ? 'success' : 'error', $stmt->rowCount() > 0 ? 'Өтінім жойылды.' : 'Өтінім табылмады.');
    }
    redirect($back);
}

$status   = $_GET['status'] ?? 'all';
if ($status !== 'all' && !isset(REQUEST_STATUSES[$status])) {
    $status = 'all';
}
$animalId = (int) ($_GET['animal_id'] ?? 0);

$where  = ' WHERE 1=1';
$params = [];
if ($status !== 'all') {
    $where .= ' AND r.status = :status';
    $params[':status'] = $status;
}
if ($animalId > 0) {
    $where .= ' AND r.animal_id = :animal_id';
    $params[':animal_id'] = $animalId;
}

$stmt = db()->prepare(
    'SELECT r.id, r.animal_id, r.animal_name, r.name, r.email, r.message, r.status, r.created_at, r.user_id,
            a.image_url
     FROM adoption_requests r LEFT JOIN animals a ON a.id = r.animal_id'
    . $where . ' ORDER BY r.created_at DESC, r.id DESC'
);
$stmt->execute($params);
$requests = $stmt->fetchAll();

$counts = ['all' => 0] + array_fill_keys(array_keys(REQUEST_STATUSES), 0);
foreach (db()->query('SELECT status, COUNT(*) AS c FROM adoption_requests GROUP BY status')->fetchAll() as $row) {
    $counts[$row['status']] = (int) $row['c'];
    $counts['all'] += (int) $row['c'];
}

$filterAnimal = null;
if ($animalId > 0) {
    $s = db()->prepare('SELECT id, name FROM animals WHERE id = :id');
    $s->execute([':id' => $animalId]);
    $filterAnimal = $s->fetch() ?: null;
}

function requests_url(string $status, int $animalId): string
{
    $p = [];
    if ($status !== 'all') $p['status'] = $status;
    if ($animalId > 0)     $p['animal_id'] = $animalId;
    return 'requests.php' . ($p ? '?' . http_build_query($p) : '');
}
$returnUrl = requests_url($status, $animalId);

$pageTitle = 'Өтінімдер';
$activePage = 'requests';
require __DIR__ . '/includes/header.php';
?>
<main class="catalog">
    <div class="catalog-heading">
        <span class="eyebrow">Асырап алу өтінімдері</span>
        <h1>Өтінімдер</h1>
        <p>Байланыс формасынан келген барлық өтінім осында жиналады.</p>
    </div>

    <div class="filters">
        <a class="filter-btn<?= $status === 'all' ? ' active' : '' ?>" href="<?= e(requests_url('all', $animalId)) ?>">Барлығы (<?= $counts['all'] ?>)</a>
        <?php foreach (REQUEST_STATUSES as $key => $label): ?>
            <a class="filter-btn<?= $status === $key ? ' active' : '' ?>" href="<?= e(requests_url($key, $animalId)) ?>"><?= e($label) ?> (<?= $counts[$key] ?>)</a>
        <?php endforeach; ?>
    </div>

    <?php if ($filterAnimal): ?>
        <p class="results-info">Жануар бойынша сүзгі: <strong><?= e($filterAnimal['name']) ?></strong> · <a href="<?= e(requests_url($status, 0)) ?>">сүзгіні алу</a></p>
    <?php endif; ?>

    <?php if (!$requests): ?>
        <div class="empty-state">
            <span>📭</span>
            <p>Бұл бөлімде өтінім жоқ.</p>
            <a class="btn btn-outline" href="animals.php">Каталогқа өту</a>
        </div>
    <?php else: ?>
        <div class="request-list">
            <?php foreach ($requests as $r): ?>
                <article class="request-card">
                    <?php if ($r['image_url']): ?>
                        <img class="request-thumb" src="<?= e($r['image_url']) ?>" alt="">
                    <?php else: ?>
                        <div class="request-thumb request-thumb-empty">💬</div>
                    <?php endif; ?>
                    <div class="request-body">
                        <div class="request-top">
                            <h3>
                                <?= e($r['animal_name'] ?? 'Жалпы сұрақ') ?>
                                <?php if ($r['animal_id'] === null && $r['animal_name'] !== null): ?><small class="muted">(жануар жойылған)</small><?php endif; ?>
                            </h3>
                            <span class="badge badge-<?= e($r['status']) ?>"><?= e(status_label($r['status'])) ?></span>
                        </div>
                        <p class="request-meta">
                            <?= e($r['name']) ?> ·
                            <a href="mailto:<?= e($r['email']) ?>?subject=<?= e(rawurlencode('PawHome: ' . ($r['animal_name'] ?? 'сұрағыңыз'))) ?>"><?= e($r['email']) ?></a>
                            <?= $r['user_id'] ? ' · <span class="muted">тіркелген пайдаланушы</span>' : '' ?>
                        </p>
                        <p class="request-text"><?= e($r['message']) ?></p>
                        <div class="request-footer">
                            <small><?= e(fmt_date($r['created_at'], true)) ?></small>
                            <div class="row-actions">
                                <form method="post" action="requests.php" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="status">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                    <select name="status" aria-label="Күйі" data-autosubmit>
                                        <?php foreach (REQUEST_STATUSES as $key => $label): ?>
                                            <option value="<?= e($key) ?>"<?= $r['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <noscript><button type="submit" class="btn-small">Сақтау</button></noscript>
                                </form>
                                <form method="post" action="requests.php" data-confirm="Бұл өтінімді жоясыз ба?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                    <button type="submit" class="btn-small btn-danger">Жою</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
