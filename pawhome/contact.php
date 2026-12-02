<?php
require_once __DIR__ . '/includes/functions.php';

$user = null;
if (is_logged_in()) {
    $stmt = db()->prepare('SELECT full_name, email FROM users WHERE id = :id');
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $user = $stmt->fetch() ?: null;
}

$animals = db()->query('SELECT id, name, type, age, image_url FROM animals ORDER BY name ASC, id ASC')->fetchAll();
$byId = [];
foreach ($animals as $a) {
    $byId[(int) $a['id']] = $a;
}

$errors  = [];
$name    = $user['full_name'] ?? '';
$email   = $user['email'] ?? '';
$message = '';

$animalId = (int) ($_POST['animal_id'] ?? $_GET['animal_id'] ?? 0);
if ($animalId === 0 && isset($_GET['pet'])) {
    foreach ($animals as $a) {
        if (mb_strtolower($a['name']) === mb_strtolower(trim((string) $_GET['pet']))) {
            $animalId = (int) $a['id'];
            break;
        }
    }
}
if (!isset($byId[$animalId])) {
    $animalId = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!csrf_valid()) {
        $errors[] = 'Форма токені жарамсыз. Бетті жаңартып, қайталап көріңіз.';
    }
    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Атыңызды енгізіңіз (100 таңбаға дейін).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
        $errors[] = 'Дұрыс электрондық пошта мекенжайын енгізіңіз.';
    }
    if (mb_strlen($message) < 10 || mb_strlen($message) > 1000) {
        $errors[] = 'Хабарлама 10 бен 1000 таңба аралығында болуы керек.';
    }

    if (!$errors) {
        // CREATE: the request is stored and linked to the animal and (if logged in) to the user.
        db()->prepare(
            'INSERT INTO adoption_requests (animal_id, animal_name, user_id, name, email, message)
             VALUES (:animal_id, :animal_name, :user_id, :name, :email, :message)'
        )->execute([
            ':animal_id'   => $animalId ?: null,
            ':animal_name' => $animalId ? $byId[$animalId]['name'] : null,
            ':user_id'     => is_logged_in() ? (int) $_SESSION['user_id'] : null,
            ':name'        => $name,
            ':email'       => $email,
            ':message'     => $message,
        ]);
        flash('success', 'Рахмет! Өтініміңіз қабылданды. Біз сізбен жақын арада байланысамыз.');
        redirect(is_logged_in() ? 'dashboard.php' : 'contact.php');
    }
}

$chosen = $byId[$animalId] ?? null;
$pageTitle = 'Байланыс';
$activePage = 'contact';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-page">
    <section class="auth-card auth-card-wide">
        <div class="auth-icon">✉️</div>
        <h1>Панаханамен байланысу</h1>
        <p class="auth-subtitle"><?= $chosen ? 'Сіз ' . e($chosen['name']) . ' туралы өтінім қалдырып жатырсыз.' : 'Асырап алу туралы кез келген сұрақ қойыңыз.' ?></p>

        <?php if ($chosen): ?>
            <div class="chosen-animal">
                <img src="<?= e($chosen['image_url']) ?>" alt="<?= e($chosen['name']) ?>">
                <div>
                    <strong><?= e($chosen['name']) ?></strong>
                    <span><?= e(type_icon($chosen['type']) . ' ' . type_label($chosen['type'])) ?> · <?= e($chosen['age']) ?></span>
                </div>
                <a href="animals.php">Басқасын таңдау</a>
            </div>
        <?php endif; ?>

        <form method="post" action="contact.php<?= $animalId ? '?animal_id=' . $animalId : '' ?>" novalidate>
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="animal_id">Жануар (міндетті емес)</label>
                <select id="animal_id" name="animal_id">
                    <option value="0">— Жалпы сұрақ —</option>
                    <?php foreach ($animals as $a): ?>
                        <option value="<?= (int) $a['id'] ?>"<?= (int) $a['id'] === $animalId ? ' selected' : '' ?>><?= e($a['name'] . ' · ' . type_label($a['type']) . ', ' . $a['age']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="name">Атыңыз</label>
                <input type="text" id="name" name="name" value="<?= e($name) ?>" maxlength="100" autocomplete="name" required>
            </div>
            <div class="form-group">
                <label for="email">Электрондық пошта</label>
                <input type="email" id="email" name="email" value="<?= e($email) ?>" maxlength="255" autocomplete="email" required>
            </div>
            <div class="form-group">
                <label for="message">Хабарлама</label>
                <textarea id="message" name="message" rows="5" minlength="10" maxlength="1000" placeholder="Өзіңіз және үйіңіз туралы қысқаша жазыңыз..." required><?= e($message) ?></textarea>
            </div>

            <?php if ($errors): ?>
                <div class="form-message error" role="alert">
                    <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <button class="btn btn-primary auth-submit" type="submit">Өтінімді жіберу</button>
        </form>
        <?php if (!is_logged_in()): ?>
            <p class="auth-note"><a href="login.php">Кіріңіз</a>, сонда өтініміңіздің күйін жеке кабинеттен көре аласыз.</p>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
