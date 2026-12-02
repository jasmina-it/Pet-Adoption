<?php
require_once __DIR__ . '/includes/functions.php';

$stats = db()->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(type = 'dog'), 0) AS dogs,
            COALESCE(SUM(type = 'cat'), 0) AS cats
     FROM animals"
)->fetch();
$latest = db()->query(
    'SELECT id, name, type, age, description, image_url FROM animals ORDER BY created_at DESC, id DESC LIMIT 4'
)->fetchAll();

$pageTitle = 'Панахана';
$activePage = 'home';
require __DIR__ . '/includes/header.php';
?>
<main>
    <section class="hero">
        <div class="hero-content">
            <span class="eyebrow">Әр жануар үйге лайық</span>
            <h1>Кішкентай табандар.<br><span>Үлкен махаббат.</span></h1>
            <p>Біз жануарларға қамқор отбасы табуға көмектесеміз. Мүмкін, жаңа ең жақын досың дәл осында күтіп отыр.</p>
            <div class="hero-actions">
                <a href="animals.php" class="btn btn-primary">Дос табу &rarr;</a>
                <a href="#about" class="btn btn-outline">Біз туралы</a>
            </div>
            <ul class="hero-stats" aria-label="Панахана саны">
                <li><strong><?= (int) $stats['total'] ?></strong><span>жануар үй күтуде</span></li>
                <li><strong><?= (int) $stats['dogs'] ?></strong><span>ит</span></li>
                <li><strong><?= (int) $stats['cats'] ?></strong><span>мысық</span></li>
            </ul>
        </div>
        <div class="hero-image">
            <img src="https://images.unsplash.com/photo-1552053831-71594a27632d?w=1000" alt="Отбасын күтіп отырған ит">
            <div class="image-label">❤️ Біреуге үй сыйла</div>
        </div>
    </section>

    <section class="features">
        <div class="feature"><span>🏡</span><h3>Жаңа үй</h3><p>Әр жануарға отбасы табуға көмектесеміз.</p></div>
        <div class="feature"><span>❤️</span><h3>Қамқорлық</h3><p>Әр жануар махаббатқа лайық.</p></div>
        <div class="feature"><span>🐾</span><h3>Адал дос</h3><p>Отбасыңның бір мүшесіне айналатын жануарды тап.</p></div>
    </section>

    <?php if ($latest): ?>
    <section class="latest">
        <div class="section-head">
            <div>
                <span class="eyebrow">Жаңа достар</span>
                <h2>Жақында қосылғандар</h2>
            </div>
            <a href="animals.php?sort=newest" class="btn btn-outline">Барлығын көру &rarr;</a>
        </div>
        <div class="animal-grid">
            <?php foreach ($latest as $a) { render_animal_card($a); } ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="steps">
        <span class="eyebrow">Қалай асырап алуға болады</span>
        <h2>Үш қарапайым қадам</h2>
        <ol class="steps-list">
            <li><span>1</span><h3>Таңдаңыз</h3><p>Каталогтан іздеп, сүзгілеп өзіңізге ұнаған жануарды табыңыз.</p></li>
            <li><span>2</span><h3>Өтінім қалдырыңыз</h3><p>Жануар картасындағы батырма арқылы қысқа өтінім жіберіңіз.</p></li>
            <li><span>3</span><h3>Жауап күтіңіз</h3><p>Өтініміңіздің күйін <a href="dashboard.php">жеке кабинеттен</a> бақылаңыз.</p></li>
        </ol>
    </section>

    <section class="about" id="about">
        <span class="eyebrow">Жоба туралы</span>
        <h2>Үй қамқорлықтан басталады</h2>
        <p>PawHome болашақ иелерін панаханадағы жануарлармен таныстырады. Мұнда үй жануарлары туралы біліп, жауапты асырап алуға бірінші қадам жасауға болады.</p>
        <a href="animals.php" class="btn btn-primary">Жануарларды қарау &rarr;</a>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
