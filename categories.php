<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle       = 'All Categories';
$metaDescription = 'Browse all ReMarket categories: electronics, mobiles, vehicles, furniture, books, fashion, sports and more.';

$categories = get_categories($pdo);
$counts = [];
foreach ($pdo->query("SELECT category_id, COUNT(*) AS total FROM ads WHERE status = 'Available' GROUP BY category_id") as $row) {
    $counts[(int) $row['category_id']] = (int) $row['total'];
}

$blurbs = [
    'Electronics'     => 'Laptops, cameras, headphones, TVs and gadgets.',
    'Mobiles'         => 'Smartphones, tablets and accessories.',
    'Vehicles'        => 'Bikes, scooters, cars and cycles.',
    'Furniture'       => 'Sofas, beds, tables, chairs and storage.',
    'Books'           => 'Textbooks, novels and exam preparation material.',
    'Fashion'         => 'Clothing, footwear, bags and accessories.',
    'Sports'          => 'Fitness equipment, rackets, bats and outdoor gear.',
    'Home Appliances' => 'Refrigerators, washing machines, ACs and kitchen items.',
    'Other'           => 'Musical instruments, collectibles and everything else.',
];

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <h1>Browse by category</h1>
        <p>Pick a category to see all available ads.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cat-grid cat-grid--big">
            <?php foreach ($categories as $c):
                $meta = category_meta($c['category_name']);
                $n    = $counts[(int) $c['id']] ?? 0; ?>
                <a class="cat-photo cat-photo--big reveal" href="listings.php?category=<?= (int) $c['id'] ?>" style="--h:<?= (int) $meta['hue'] ?>">
                    <span class="cat-photo__img">
                        <?php if (!empty($meta['photo'])): ?>
                            <img src="<?= e(commons_url($meta['photo'], 640)) ?>" alt="<?= e($c['category_name']) ?>" loading="lazy" decoding="async"
                                 data-fallback-icon="<?= e($meta['icon']) ?>" data-fallback-hue="<?= (int) $meta['hue'] ?>">
                        <?php else: ?>
                            <span class="ph"><i class="fa-solid <?= e($meta['icon']) ?>"></i></span>
                        <?php endif; ?>
                    </span>
                    <span class="cat-photo__label">
                        <i class="fa-solid <?= e($meta['icon']) ?>"></i>
                        <span><?= e($c['category_name']) ?><small><?= e($blurbs[$c['category_name']] ?? '') ?> · <?= $n ?> ad<?= $n === 1 ? '' : 's' ?></small></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
