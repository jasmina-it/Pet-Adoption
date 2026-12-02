<?php
require_once __DIR__ . '/includes/functions.php';
require_admin(); // тек әкімші


$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$errors = [];
$animal = ['name' => '', 'type' => 'dog', 'age' => '', 'description' => '', 'image_url' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $animal = [
        'name'        => trim($_POST['name'] ?? ''),
        'type'        => $_POST['type'] ?? '',
        'age'         => trim($_POST['age'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'image_url'   => trim($_POST['image_url'] ?? ''),
    ];

    if (!csrf_valid()) {
        $errors[] = 'Форма токені жарамсыз. Бетті жаңартып, қайталап көріңіз.';
    }
    if ($animal['name'] === '' || mb_strlen($animal['name']) > 100) {
        $errors[] = 'Атын енгізіңіз (100 таңбаға дейін).';
    }
    if (!in_array($animal['type'], ['dog', 'cat'], true)) {
        $errors[] = 'Жануар түрін таңдаңыз.';
    }
    if ($animal['age'] === '' || mb_strlen($animal['age']) > 30) {
        $errors[] = 'Жасын енгізіңіз (30 таңбаға дейін).';
    }
    if ($animal['description'] === '' || mb_strlen($animal['description']) > 255) {
        $errors[] = 'Сипаттама 1 мен 255 таңба аралығында болуы керек.';
    }
    if (!preg_match('#^https?://#i', $animal['image_url'])
        || !filter_var($animal['image_url'], FILTER_VALIDATE_URL)
        || mb_strlen($animal['image_url']) > 500) {
        $errors[] = 'Сурет сілтемесі http:// немесе https:// деп басталуы керек.';
    }

    if (!$errors) {
        $params = [
            ':name' => $animal['name'], ':type' => $animal['type'], ':age' => $animal['age'],
            ':description' => $animal['description'], ':image_url' => $animal['image_url'],
        ];
        if ($id > 0) {
            // UPDATE
            $params[':id'] = $id;
            $stmt = db()->prepare(
                'UPDATE animals SET name = :name, type = :type, age = :age,
                 description = :description, image_url = :image_url WHERE id = :id'
            );
            $stmt->execute($params);
            $exists = db()->prepare('SELECT COUNT(*) FROM animals WHERE id = :id');
            $exists->execute([':id' => $id]);
            if ((int) $exists->fetchColumn() === 0) {
                flash('error', 'Жануар табылмады (ол жойылған болуы мүмкін).');
            } else {
                db()->prepare('UPDATE adoption_requests SET animal_name = :name WHERE animal_id = :id')
                    ->execute([':name' => $animal['name'], ':id' => $id]);
                flash('success', 'Жануар деректері жаңартылды.');
            }
        } else {
            db()->prepare(
                'INSERT INTO animals (name, type, age, description, image_url)
                 VALUES (:name, :type, :age, :description, :image_url)'
            )->execute($params);
            flash('success', 'Жаңа жануар қосылды. Ол каталогта көрінеді.');
        }
        redirect('manage.php');
    }
} elseif ($id > 0) {
    $stmt = db()->prepare('SELECT name, type, age, description, image_url FROM animals WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        flash('error', 'Жануар табылмады.');
        redirect('manage.php');
    }
    $animal = $row;
}

$pageTitle = $id > 0 ? 'Жануарды өңдеу' : 'Жануар қосу';
$activePage = 'manage';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page">
    <section class="auth-card auth-card-wide">
        <div class="auth-icon"><?= $id > 0 ? '✏️' : '➕' ?></div>
        <h1><?= e($pageTitle) ?></h1>
        <p class="auth-subtitle">Барлық өрісті толтырыңыз.</p>

        <form method="post" action="animal_form.php" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <div class="form-group">
                <label for="name">Аты</label>
                <input type="text" id="name" name="name" value="<?= e($animal['name']) ?>" maxlength="100" required>
            </div>
            <div class="form-group">
                <label for="type">Түрі</label>
                <select id="type" name="type">
                    <option value="dog"<?= $animal['type'] === 'dog' ? ' selected' : '' ?>>Ит</option>
                    <option value="cat"<?= $animal['type'] === 'cat' ? ' selected' : '' ?>>Мысық</option>
                </select>
            </div>
            <div class="form-group">
                <label for="age">Жасы</label>
                <input type="text" id="age" name="age" value="<?= e($animal['age']) ?>" maxlength="30" placeholder="Мысалы, 2 жас" required>
            </div>
            <div class="form-group">
                <label for="description">Сипаттамасы</label>
                <input type="text" id="description" name="description" value="<?= e($animal['description']) ?>" maxlength="255" required>
            </div>
            <div class="form-group">
                <label for="image_url">Сурет сілтемесі</label>
                <input type="url" id="image_url" name="image_url" value="<?= e($animal['image_url']) ?>" maxlength="500" placeholder="https://..." required>
                <img id="image-preview" class="image-preview" alt="Суреттің алдын ала көрінісі"<?= $animal['image_url'] === '' ? ' hidden' : ' src="' . e($animal['image_url']) . '"' ?>>
            </div>

            <?php if ($errors): ?>
                <div class="form-message error" role="alert">
                    <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <button class="btn btn-primary auth-submit" type="submit">Сақтау</button>
            <a href="manage.php" class="btn btn-outline auth-submit cancel-link">Бас тарту</a>
        </form>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
