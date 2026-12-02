<?php
require_once __DIR__ . '/includes/functions.php';

const PER_PAGE = 8;

$sortOptions = [
    'name_asc'  => ['Аты: А → Я',        'name ASC, id ASC'],
    'name_desc' => ['Аты: Я → А',        'name DESC, id DESC'],
    'newest'    => ['Жаңалары бірінші',  'created_at DESC, id DESC'],
    'oldest'    => ['Ескілері бірінші',  'created_at ASC, id ASC'],
];

function valid_date(string $value): ?string
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return ($d && $d->format('Y-m-d') === $value) ? $value : null;
}

function animals_url(array $state, array $change = []): string
{
    $p = array_merge($state, $change);
    if (($p['type'] ?? '') === 'all')       unset($p['type']);
    if (($p['sort'] ?? '') === 'name_asc')  unset($p['sort']);
    if ((int) ($p['page'] ?? 1) <= 1)       unset($p['page']);
    $p = array_filter($p, fn($v) => $v !== '' && $v !== null);
    return 'animals.php' . ($p ? '?' . http_build_query($p) : '');
}

function page_window(int $page, int $totalPages): array
{
    $pages = [];
    for ($i = 1; $i <= $totalPages; $i++) {
        if ($i === 1 || $i === $totalPages || abs($i - $page) <= 2) {
            $pages[] = $i;
        } elseif (end($pages) !== '…') {
            $pages[] = '…';
        }
    }
    return $pages;
}

$q    = mb_substr(trim($_GET['q'] ?? ''), 0, 50);
$type = $_GET['type'] ?? 'all';
if (!in_array($type, ['all', 'dog', 'cat'], true)) {
    $type = 'all';
}
$sort = $_GET['sort'] ?? 'name_asc';
if (!isset($sortOptions[$sort])) {
    $sort = 'name_asc';
}
$dateFrom = valid_date((string) ($_GET['date_from'] ?? ''));
$dateTo   = valid_date((string) ($_GET['date_to'] ?? ''));
if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
    [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
}

$where  = ' WHERE 1=1';
$params = [];
if ($type !== 'all') {
    $where .= ' AND type = :type';
    $params[':type'] = $type;
}
if ($q !== '') {
    $like = '%' . addcslashes($q, '\\%_') . '%';
    $where .= ' AND (name LIKE :q OR description LIKE :q2)';
    $params[':q']  = $like;
    $params[':q2'] = $like;
}
if ($dateFrom) {
    $where .= ' AND created_at >= :date_from';
    $params[':date_from'] = $dateFrom . ' 00:00:00';
}
if ($dateTo) {
    $where .= ' AND created_at < :date_to';
    $params[':date_to'] = (new DateTime($dateTo))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
}

$countStmt = db()->prepare('SELECT COUNT(*) FROM animals' . $where);
$countStmt->execute($params);
$total      = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / PER_PAGE));
$page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
$offset     = ($page - 1) * PER_PAGE;

$stmt = db()->prepare(
    'SELECT id, name, type, age, description, image_url, created_at FROM animals'
    . $where . ' ORDER BY ' . $sortOptions[$sort][1] . ' LIMIT :limit OFFSET :offset'
);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$animals = $stmt->fetchAll();

$state = [
    'q' => $q, 'type' => $type, 'sort' => $sort,
    'date_from' => $dateFrom ?? '', 'date_to' => $dateTo ?? '', 'page' => $page,
];
$hasFilters = $q !== '' || $type !== 'all' || $dateFrom || $dateTo || $sort !== 'name_asc';

$pageTitle = 'Біздің жануарлар';
$activePage = 'animals';
require __DIR__ . '/includes/header.php';
?>
<main class="catalog">
    <div class="catalog-heading">
        <span class="eyebrow">Біздің достарымызбен танысыңыз</span>
        <h1>Олар дәл сені күтіп жүр</h1>
        <p>Олардың әрқайсысы мейірімді отбасы құруды армандайды.</p>
    </div>

    <form class="search-container filter-form" method="get" action="animals.php">
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <input type="search" name="q" value="<?= e($q) ?>" maxlength="50" placeholder="🔍 Аты немесе сипаттамасы бойынша іздеу..." aria-label="Жануарларды іздеу">

        <div class="filter-row">
            <label>Қосылған күні (бастап)
                <input type="date" name="date_from" value="<?= e($dateFrom ?? '') ?>">
            </label>
            <label>Қосылған күні (дейін)
                <input type="date" name="date_to" value="<?= e($dateTo ?? '') ?>">
            </label>
            <label>Сұрыптау
                <select name="sort">
                    <?php foreach ($sortOptions as $key => [$label]): ?>
                        <option value="<?= e($key) ?>"<?= $sort === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <div class="filter-row filter-buttons">
            <button type="submit" class="btn btn-primary">Қолдану</button>
            <?php if ($hasFilters): ?><a class="btn btn-outline" href="animals.php">Тазалау</a><?php endif; ?>
        </div>
    </form>

    <div class="filters">
        <a class="filter-btn<?= $type === 'all' ? ' active' : '' ?>" href="<?= e(animals_url($state, ['type' => 'all', 'page' => 1])) ?>">Барлығы</a>
        <a class="filter-btn<?= $type === 'dog' ? ' active' : '' ?>" href="<?= e(animals_url($state, ['type' => 'dog', 'page' => 1])) ?>">🐶 Иттер</a>
        <a class="filter-btn<?= $type === 'cat' ? ' active' : '' ?>" href="<?= e(animals_url($state, ['type' => 'cat', 'page' => 1])) ?>">🐱 Мысықтар</a>
    </div>

    <p class="results-info">Табылды: <strong><?= $total ?></strong> · Бет <?= $page ?> / <?= $totalPages ?></p>

    <div class="animal-grid">
        <?php foreach ($animals as $a) { render_animal_card($a); } ?>
        <?php if (!$animals): ?>
            <div class="empty-state">
                <span>🐾</span>
                <p>Сұранысыңыз бойынша жануарлар табылмады.</p>
                <a class="btn btn-outline" href="animals.php">Сүзгілерді тазалау</a>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Беттер">
            <?php if ($page > 1): ?>
                <a href="<?= e(animals_url($state, ['page' => $page - 1])) ?>">&larr; Алдыңғы</a>
            <?php endif; ?>
            <?php foreach (page_window($page, $totalPages) as $i): ?>
                <?php if ($i === '…'): ?>
                    <span class="gap">…</span>
                <?php elseif ($i === $page): ?>
                    <span class="current" aria-current="page"><?= $i ?></span>
                <?php else: ?>
                    <a href="<?= e(animals_url($state, ['page' => $i])) ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if ($page < $totalPages): ?>
                <a href="<?= e(animals_url($state, ['page' => $page + 1])) ?>">Келесі &rarr;</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
