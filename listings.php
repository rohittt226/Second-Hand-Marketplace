<?php
require_once __DIR__ . '/includes/auth.php';

$categories  = get_categories($pdo);
$categoryIds = array_map(function ($c) { return (int) $c['id']; }, $categories);
$catNames    = [];
foreach ($categories as $c) {
    $catNames[(int) $c['id']] = $c['category_name'];
}

/* ---------- Read & sanitise filters ---------- */
$q    = trim((string) ($_GET['q'] ?? ''));
$q    = function_exists('mb_substr') ? mb_substr($q, 0, 100, 'UTF-8') : substr($q, 0, 100);
$cat  = (int) ($_GET['category'] ?? 0);
if (!in_array($cat, $categoryIds, true)) {
    $cat = 0;
}
$min  = (isset($_GET['min']) && is_numeric($_GET['min']) && $_GET['min'] >= 0) ? (float) $_GET['min'] : null;
$max  = (isset($_GET['max']) && is_numeric($_GET['max']) && $_GET['max'] >= 0) ? (float) $_GET['max'] : null;
if ($min !== null && $max !== null && $min > $max) {
    [$min, $max] = [$max, $min];
}
$cond = (string) ($_GET['condition'] ?? '');
if (!in_array($cond, AD_CONDITIONS, true)) {
    $cond = '';
}
$sortOptions = [
    'newest'     => ['Newest first',        'a.created_at DESC, a.id DESC'],
    'oldest'     => ['Oldest first',        'a.created_at ASC, a.id ASC'],
    'price_asc'  => ['Price: low to high',  'a.price ASC, a.id DESC'],
    'price_desc' => ['Price: high to low',  'a.price DESC, a.id DESC'],
];
$sort = (string) ($_GET['sort'] ?? 'newest');
if (!isset($sortOptions[$sort])) {
    $sort = 'newest';
}
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;

/* ---------- Cookie: remember the last category the visitor browsed ---------- */
if ($cat > 0) {
    set_site_cookie('pref_category', (string) $cat, 60);
}
$lastCategory = (int) ($_COOKIE['pref_category'] ?? 0);
$showLastCategory = ($cat === 0 && isset($catNames[$lastCategory]));

/* ---------- Build the query with prepared statements ---------- */
$where  = ["a.status = 'Available'"];
$params = [];

if ($q !== '') {
    $like    = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(a.title LIKE ? OR a.description LIKE ? OR a.location LIKE ?)';
    array_push($params, $like, $like, $like);
}
if ($cat > 0) {
    $where[]  = 'a.category_id = ?';
    $params[] = $cat;
}
if ($min !== null) {
    $where[]  = 'a.price >= ?';
    $params[] = $min;
}
if ($max !== null) {
    $where[]  = 'a.price <= ?';
    $params[] = $max;
}
if ($cond !== '') {
    $where[]  = 'a.item_condition = ?';
    $params[] = $cond;
}
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM ads a WHERE $whereSql");
$stmt->execute($params);
$total      = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$orderSql = $sortOptions[$sort][1];
$stmt = $pdo->prepare(
    "SELECT a.*, c.category_name
     FROM ads a
     JOIN categories c ON c.id = a.category_id
     WHERE $whereSql
     ORDER BY $orderSql
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$ads = $stmt->fetchAll();

/** Build a URL that keeps the current filters but changes some of them. */
function listing_url(array $override = []): string
{
    $query = array_merge($_GET, $override);
    foreach ($query as $k => $v) {
        if ($v === '' || $v === null) {
            unset($query[$k]);
        }
    }
    return 'listings.php' . ($query ? '?' . http_build_query($query) : '');
}

$hasFilters = ($q !== '' || $cat > 0 || $min !== null || $max !== null || $cond !== '');

$pageTitle = $cat > 0 ? $catNames[$cat] . ' – Browse Ads' : 'Browse Ads';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <h1><?= $cat > 0 ? e($catNames[$cat]) : 'Browse all ads' ?></h1>
        <p><?= $q !== '' ? 'Search results for “' . e($q) . '”' : 'Find great deals on pre-loved products near you.' ?></p>
    </div>
</section>

<div class="container">
    <div class="listing-layout">

        <!-- ================= Filters ================= -->
        <aside class="filters" id="filters">
            <form method="get" action="listings.php" id="filterForm" autocomplete="off">
                <h3><span><i class="fa-solid fa-sliders"></i> Filters</span>
                    <?php if ($hasFilters): ?><a href="listings.php" style="font-size:.82rem;font-weight:600">Clear all</a><?php endif; ?>
                </h3>

                <div class="form-group">
                    <label for="f_q">Keyword</label>
                    <input class="form-control" type="search" id="f_q" name="q" value="<?= e($q) ?>" placeholder="Search title, description, city" maxlength="100" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" enterkeyhint="search">
                </div>

                <div class="form-group">
                    <label for="f_cat">Category</label>
                    <select class="form-control" id="f_cat" name="category">
                        <option value="">All categories</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $cat === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <span class="label">Price range (₹)</span>
                    <div class="price-row">
                        <input class="form-control" type="number" name="min" min="0" step="1" placeholder="Min" value="<?= $min !== null ? e($min) : '' ?>" aria-label="Minimum price">
                        <input class="form-control" type="number" name="max" min="0" step="1" placeholder="Max" value="<?= $max !== null ? e($max) : '' ?>" aria-label="Maximum price">
                    </div>
                </div>

                <div class="form-group">
                    <label for="f_cond">Condition</label>
                    <select class="form-control" id="f_cond" name="condition">
                        <option value="">Any condition</option>
                        <?php foreach (AD_CONDITIONS as $c): ?>
                            <option value="<?= e($c) ?>" <?= $cond === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary btn-block"><i class="fa-solid fa-filter"></i> Apply filters</button>
            </form>
        </aside>

        <!-- ================= Results ================= -->
        <section>
            <div class="results-bar">
                <div>
                    <button type="button" class="btn btn-light btn-sm filter-toggle" id="filterToggle"><i class="fa-solid fa-sliders"></i> Filters</button>
                    <span style="margin-left:6px"><strong><?= number_format($total) ?></strong> ad<?= $total === 1 ? '' : 's' ?> found</span>
                </div>
                <div class="results-tools">
                    <select name="sort" form="filterForm" aria-label="Sort ads">
                        <?php foreach ($sortOptions as $key => $opt): ?>
                            <option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($opt[0]) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="view-toggle" role="group" aria-label="Change layout">
                        <button type="button" class="active" data-view="grid" aria-label="Grid view"><i class="fa-solid fa-grip"></i></button>
                        <button type="button" data-view="list" aria-label="List view"><i class="fa-solid fa-list"></i></button>
                    </div>
                </div>
            </div>

            <?php if ($hasFilters || $showLastCategory): ?>
                <div class="chips">
                    <?php if ($q !== ''): ?><span class="chip"><i class="fa-solid fa-magnifying-glass"></i> <?= e($q) ?> <a href="<?= e(listing_url(['q' => '', 'page' => ''])) ?>" aria-label="Remove keyword">&times;</a></span><?php endif; ?>
                    <?php if ($cat > 0): ?><span class="chip"><?= e($catNames[$cat]) ?> <a href="<?= e(listing_url(['category' => '', 'page' => ''])) ?>" aria-label="Remove category">&times;</a></span><?php endif; ?>
                    <?php if ($min !== null || $max !== null): ?>
                        <span class="chip">₹<?= $min !== null ? e(number_format($min)) : '0' ?> – <?= $max !== null ? '₹' . e(number_format($max)) : 'any' ?> <a href="<?= e(listing_url(['min' => '', 'max' => '', 'page' => ''])) ?>" aria-label="Remove price filter">&times;</a></span>
                    <?php endif; ?>
                    <?php if ($cond !== ''): ?><span class="chip"><?= e($cond) ?> <a href="<?= e(listing_url(['condition' => '', 'page' => ''])) ?>" aria-label="Remove condition">&times;</a></span><?php endif; ?>
                    <?php if ($showLastCategory): ?>
                        <a class="chip chip--link" href="listings.php?category=<?= $lastCategory ?>"><i class="fa-regular fa-clock"></i> Continue browsing <?= e($catNames[$lastCategory]) ?></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($ads): ?>
                <div class="ad-grid" id="adGrid">
                    <?php foreach ($ads as $ad) { render_ad_card($ad); } ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="pagination" aria-label="Pagination">
                        <?php if ($page > 1): ?>
                            <a href="<?= e(listing_url(['page' => $page - 1])) ?>" aria-label="Previous page"><i class="fa-solid fa-chevron-left"></i></a>
                        <?php else: ?>
                            <span class="disabled"><i class="fa-solid fa-chevron-left"></i></span>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++):
                            if ($i === 1 || $i === $totalPages || abs($i - $page) <= 1):
                                if ($i === $page): ?>
                                    <span class="current" aria-current="page"><?= $i ?></span>
                                <?php else: ?>
                                    <a href="<?= e(listing_url(['page' => $i])) ?>"><?= $i ?></a>
                                <?php endif;
                            elseif (abs($i - $page) === 2): ?>
                                <span class="disabled">…</span>
                            <?php endif;
                        endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="<?= e(listing_url(['page' => $page + 1])) ?>" aria-label="Next page"><i class="fa-solid fa-chevron-right"></i></a>
                        <?php else: ?>
                            <span class="disabled"><i class="fa-solid fa-chevron-right"></i></span>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state__icon"><i class="fa-solid fa-magnifying-glass"></i></div>
                    <h3>No ads found</h3>
                    <p>We couldn't find anything matching your search. Try different keywords or remove some filters.</p>
                    <a href="listings.php" class="btn btn-primary">Clear filters</a>
                    <a href="post-ad.php" class="btn btn-outline">Post an ad</a>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
