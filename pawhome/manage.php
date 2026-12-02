<?php
require_once __DIR__ . '/includes/functions.php';
require_login(); // protected page

// READ: all animals, newest first, with the number of adoption requests for each one.
$animals = db()->query(
    'SELECT a.id, a.name, a.type, a.age, a.description, a.image_url,
            (SELECT COUNT(*) FROM adoption_requests r WHERE r.animal_id = a.id) AS req_count
     FROM animals a ORDER BY a.id DESC'
)->fetchAll();

$pageTitle = 'Жануарларды басқару';
$activePage = 'manage';
require __DIR__ . '/includes/header.php';
?>
<main class="catalog">
    <div class="catalog-heading">
        <span class="eyebrow">CRUD</span>
        <h1>Жануарларды басқару</h1>
        <p>Жануарларды қосуға, өзгертуге және жоюға болады. Өзгерістер бірден каталогта көрінеді.</p>
    </div>

    <p class="manage-actions">
        <a href="requests.php" class="btn btn-outline">Өтінімдер</a>
        <a href="animal_form.php" class="btn btn-primary">+ Жануар қосу</a>
    </p>

    <div class="table-wrap">
        <table class="manage-table">
            <thead>
                <tr><th>№</th><th>Сурет</th><th>Аты</th><th>Түрі</th><th>Жасы</th><th>Сипаттамасы</th><th>Өтінім</th><th>Әрекет</th></tr>
            </thead>
            <tbody>
            <?php foreach ($animals as $a): ?>
                <tr>
                    <td><?= (int) $a['id'] ?></td>
                    <td><img class="table-thumb" src="<?= e($a['image_url']) ?>" alt="<?= e($a['name']) ?>" loading="lazy"></td>
                    <td><strong><?= e($a['name']) ?></strong></td>
                    <td><?= e(type_icon($a['type']) . ' ' . type_label($a['type'])) ?></td>
                    <td><?= e($a['age']) ?></td>
                    <td><?= e($a['description']) ?></td>
                    <td>
                        <?php if ((int) $a['req_count'] > 0): ?>
                            <a class="badge badge-new" href="requests.php?animal_id=<?= (int) $a['id'] ?>"><?= (int) $a['req_count'] ?></a>
                        <?php else: ?>
                            <span class="muted">0</span>
                        <?php endif; ?>
                    </td>
                    <td class="row-actions">
                        <a class="btn-small" href="animal_form.php?id=<?= (int) $a['id'] ?>">Өңдеу</a>
                        <form method="post" action="animal_delete.php" data-confirm="<?= e($a['name'] . ' жануарын жоясыз ба?') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                            <button type="submit" class="btn-small btn-danger">Жою</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$animals): ?>
                <tr><td colspan="8" class="no-results">Әзірге жануарлар жоқ.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
