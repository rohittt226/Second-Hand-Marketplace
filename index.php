<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle       = 'Buy & Sell Used Products Near You';
$metaDescription = 'Find great deals on used mobiles, laptops, vehicles, furniture and more – or post your own ad for free on ReMarket.';

$categories = get_categories($pdo);

// Ads per category (for the category tiles)
$counts = [];
foreach ($pdo->query("SELECT category_id, COUNT(*) AS total FROM ads WHERE status = 'Available' GROUP BY category_id") as $row) {
    $counts[(int) $row['category_id']] = (int) $row['total'];
}

$baseSelect = "SELECT a.*, c.category_name
               FROM ads a
               JOIN categories c ON c.id = a.category_id";

// Featured ads
$featured = $pdo->query("$baseSelect WHERE a.status = 'Available' AND a.is_featured = 1 ORDER BY a.created_at DESC LIMIT 4")->fetchAll();

// Recently posted ads
$recent = $pdo->query("$baseSelect WHERE a.status = 'Available' ORDER BY a.created_at DESC LIMIT 8")->fetchAll();

// Recently viewed ads (stored in a cookie)
$viewed = [];
$viewedIds = get_recent_ad_ids();
if ($viewedIds) {
    $in   = implode(',', array_fill(0, count($viewedIds), '?'));
    $stmt = $pdo->prepare("$baseSelect WHERE a.id IN ($in)");
    $stmt->execute($viewedIds);
    $byId = [];
    foreach ($stmt->fetchAll() as $row) {
        $byId[(int) $row['id']] = $row;
    }
    foreach ($viewedIds as $id) {
        if (isset($byId[$id])) {
            $viewed[] = $byId[$id];
        }
    }
    $viewed = array_slice($viewed, 0, 4);
}

// Site statistics
$totalAds   = (int) $pdo->query("SELECT COUNT(*) FROM ads WHERE status = 'Available'")->fetchColumn();
$totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalSold  = (int) $pdo->query("SELECT COUNT(*) FROM ads WHERE status = 'Sold'")->fetchColumn();

require __DIR__ . '/includes/header.php';
?>

<?php
// Up to three featured ads that have a photo -> shown as a collage in the hero
$collage = [];
foreach (array_merge($featured, $recent) as $cand) {
    if (count($collage) >= 3) { break; }
    if (ad_image_url($cand['image'] ?? null, 640) && !isset($collage[$cand['id']])) {
        $collage[$cand['id']] = $cand;
    }
}
$collage = array_values($collage);
?>
<section class="hero">
    <div class="container hero__grid">
        <div class="hero__copy">
            <span class="hero__eyebrow"><i class="fa-solid fa-leaf"></i> Give pre-loved things a second life</span>
            <h1>Buy &amp; sell <span>second hand</span> products near you</h1>
            <p class="lead">Discover great deals on used mobiles, laptops, vehicles, furniture and more – or turn your unused stuff into cash in minutes.</p>

            <form class="search-box" action="listings.php" method="get" role="search" autocomplete="off">
                <label class="search-box__field">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" name="q" placeholder="Search iPhone, sofa, bike…" aria-label="Search keyword" maxlength="100"
                           autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" enterkeyhint="search">
                </label>
                <label class="search-box__field">
                    <i class="fa-solid fa-layer-group"></i>
                    <select name="category" aria-label="Category" autocomplete="off">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= e($c['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="btn btn-accent btn-lg"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
            </form>

            <div class="hero__actions">
                <a href="post-ad.php" class="btn btn-lg btn-white"><i class="fa-solid fa-plus"></i> Post Your Ad</a>
                <a href="listings.php" class="btn btn-lg btn-outline-light">Browse all ads</a>
            </div>

            <div class="hero__stats">
                <div><strong><?= number_format($totalAds) ?>+</strong><span>Active ads</span></div>
                <div><strong><?= number_format($totalUsers) ?>+</strong><span>Happy members</span></div>
                <div><strong><?= number_format($totalSold) ?>+</strong><span>Items sold</span></div>
            </div>
        </div>

        <?php if ($collage): ?>
        <div class="hero__collage" aria-label="Featured products">
            <?php foreach ($collage as $i => $c): ?>
                <a class="collage-card collage-card--<?= $i + 1 ?>" href="ad-details.php?id=<?= (int) $c['id'] ?>">
                    <?= ad_image_html($c, '', 640) ?>
                    <span class="collage-card__info"><strong><?= e(format_price($c['price'])) ?></strong><small><?= e($c['category_name']) ?> · <?= e($c['location']) ?></small></span>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Browse by category</h2>
                <p>Find exactly what you need in a few clicks.</p>
            </div>
            <a class="link-arrow" href="categories.php">All categories <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="cat-grid">
            <?php foreach ($categories as $c):
                $meta = category_meta($c['category_name']);
                $n    = $counts[(int) $c['id']] ?? 0; ?>
                <a class="cat-photo reveal" href="listings.php?category=<?= (int) $c['id'] ?>" style="--h:<?= (int) $meta['hue'] ?>">
                    <span class="cat-photo__img">
                        <?php if (!empty($meta['photo'])): ?>
                            <img src="<?= e(commons_url($meta['photo'], 480)) ?>" alt="<?= e($c['category_name']) ?>" loading="lazy" decoding="async"
                                 data-fallback-icon="<?= e($meta['icon']) ?>" data-fallback-hue="<?= (int) $meta['hue'] ?>">
                        <?php else: ?>
                            <span class="ph"><i class="fa-solid <?= e($meta['icon']) ?>"></i></span>
                        <?php endif; ?>
                    </span>
                    <span class="cat-photo__label">
                        <i class="fa-solid <?= e($meta['icon']) ?>"></i>
                        <span><?= e($c['category_name']) ?><small><?= $n ?> ad<?= $n === 1 ? '' : 's' ?></small></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($featured): ?>
<section class="section section--white">
    <div class="container">
        <div class="section-head">
            <div>
                <h2><i class="fa-solid fa-star" style="color:var(--accent)"></i> Featured advertisements</h2>
                <p>Hand-picked deals from trusted sellers.</p>
            </div>
            <a class="link-arrow" href="listings.php">View all <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="ad-grid">
            <?php foreach ($featured as $ad) { render_ad_card($ad); } ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Recently posted</h2>
                <p>Fresh listings added by people in your community.</p>
            </div>
            <a class="link-arrow" href="listings.php?sort=newest">See more <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <?php if ($recent): ?>
            <div class="ad-grid">
                <?php foreach ($recent as $ad) { render_ad_card($ad); } ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state__icon"><i class="fa-solid fa-box-open"></i></div>
                <h3>No ads posted yet</h3>
                <p>Be the first to post an ad and reach buyers in your area.</p>
                <a href="post-ad.php" class="btn btn-accent"><i class="fa-solid fa-plus"></i> Post Your Ad</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($viewed): ?>
<section class="section section--white">
    <div class="container">
        <div class="section-head">
            <div>
                <h2><i class="fa-regular fa-clock" style="color:var(--primary)"></i> Recently viewed by you</h2>
                <p>Pick up where you left off.</p>
            </div>
        </div>
        <div class="ad-grid">
            <?php foreach ($viewed as $ad) { render_ad_card($ad); } ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section section--tight">
    <div class="container">
        <div class="section-head"><div><h2>How ReMarket works</h2><p>Three simple steps to buy or sell.</p></div></div>
        <div class="steps">
            <div class="step reveal"><span class="step__num">1</span><div class="step__icon"><i class="fa-solid fa-user-plus"></i></div><h3>Create a free account</h3><p>Sign up with your email and mobile number in under a minute.</p></div>
            <div class="step reveal"><span class="step__num">2</span><div class="step__icon"><i class="fa-solid fa-camera"></i></div><h3>Post your ad</h3><p>Add photos, set your price and describe your item. It goes live instantly.</p></div>
            <div class="step reveal"><span class="step__num">3</span><div class="step__icon"><i class="fa-solid fa-comments"></i></div><h3>Chat &amp; close the deal</h3><p>Message buyers or sellers, agree on a price and meet safely.</p></div>
        </div>
    </div>
</section>

<section class="section section--tight" style="padding-top:0">
    <div class="container">
        <div class="sell-promo">
            <div class="sell-promo__copy">
                <span class="sell-promo__eyebrow"><i class="fa-solid fa-bolt"></i> Sell in minutes</span>
                <h2>Got something you no longer use?<br>Turn it into cash today.</h2>
                <p>Post a free ad with photos, set your own price and chat with genuine buyers near you.</p>
                <ul class="sell-promo__perks">
                    <li><i class="fa-solid fa-circle-check"></i> 100% free to post</li>
                    <li><i class="fa-solid fa-circle-check"></i> No commissions</li>
                    <li><i class="fa-solid fa-circle-check"></i> Chat with buyers</li>
                </ul>
                <a href="post-ad.php" class="btn btn-lg btn-white"><i class="fa-solid fa-plus"></i> Post Your Ad Now</a>
            </div>
            <div class="sell-promo__art" aria-hidden="true">
                <?php foreach (['Mobiles', 'Furniture', 'Vehicles'] as $k => $cn):
                    $m = category_meta($cn); ?>
                    <span class="sell-promo__tile sell-promo__tile--<?= $k + 1 ?>">
                        <img src="<?= e(commons_url($m['photo'], 420)) ?>" alt="" loading="lazy" data-fallback-icon="<?= e($m['icon']) ?>" data-fallback-hue="<?= (int) $m['hue'] ?>">
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
