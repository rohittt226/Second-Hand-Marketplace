<?php
require_once __DIR__ . '/includes/auth.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT a.*, c.category_name, u.name AS seller_name, u.created_at AS seller_since
     FROM ads a
     JOIN categories c ON c.id = a.category_id
     JOIN users u ON u.id = a.user_id
     WHERE a.id = ?
     LIMIT 1"
);
$stmt->execute([$id]);
$ad = $stmt->fetch();

if (!$ad) {
    http_response_code(404);
    $pageTitle = 'Ad not found';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="container section">
        <div class="empty-state">
            <div class="empty-state__icon"><i class="fa-solid fa-ghost"></i></div>
            <h3>This ad doesn't exist</h3>
            <p>It may have been removed by the seller. Browse other listings instead.</p>
            <a href="listings.php" class="btn btn-primary">Browse ads</a>
        </div>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$isOwner = is_logged_in() && current_user_id() === (int) $ad['user_id'];

// Count a view (not for the owner) and remember it in the "recently viewed" cookie
if (!$isOwner) {
    $pdo->prepare('UPDATE ads SET views = views + 1 WHERE id = ?')->execute([$id]);
    $ad['views']++;
}
add_recent_ad($id);

// Related ads from the same category
$stmt = $pdo->prepare(
    "SELECT a.*, c.category_name
     FROM ads a
     JOIN categories c ON c.id = a.category_id
     WHERE a.category_id = ? AND a.id <> ? AND a.status = 'Available'
     ORDER BY a.created_at DESC
     LIMIT 4"
);
$stmt->execute([$ad['category_id'], $id]);
$related = $stmt->fetchAll();

$meta      = category_meta($ad['category_name']);
$isSold    = $ad['status'] === 'Sold';
$canMsg    = !$isOwner && !$isSold;

$pageTitle       = $ad['title'];
$metaDescription = mb_strimwidth($ad['description'], 0, 150, '…', 'UTF-8');
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb" style="padding-top:22px" aria-label="Breadcrumb">
        <a href="index.php">Home</a> <i class="fa-solid fa-chevron-right"></i>
        <a href="listings.php">Browse Ads</a> <i class="fa-solid fa-chevron-right"></i>
        <a href="listings.php?category=<?= (int) $ad['category_id'] ?>"><?= e($ad['category_name']) ?></a> <i class="fa-solid fa-chevron-right"></i>
        <span><?= e(mb_strimwidth($ad['title'], 0, 50, '…', 'UTF-8')) ?></span>
    </nav>

    <?php if ($isSold): ?>
        <div class="notice-sold"><i class="fa-solid fa-circle-xmark"></i> This item has been sold and is no longer available.</div>
    <?php endif; ?>

    <div class="details-layout" style="padding-top:0">
        <!-- ============ Main column ============ -->
        <div>
            <div class="gallery">
                <div class="gallery__main">
                    <?= ad_image_html($ad, '', 1200) ?>
                    <?php if ($isSold): ?><span class="sold-overlay">SOLD</span><?php endif; ?>
                    <button type="button" class="fav-btn fav-btn--lg" data-fav-id="<?= (int) $ad['id'] ?>" aria-pressed="false" aria-label="Save this ad to favourites" title="Save to favourites">
                        <i class="fa-regular fa-heart"></i>
                    </button>
                </div>
                <?php if (is_commons_image($ad['image'])): ?>
                    <p class="photo-credit"><i class="fa-regular fa-image"></i> Sample photo from
                        <a href="<?= e(commons_page_url(substr($ad['image'], 8))) ?>" target="_blank" rel="noopener noreferrer">Wikimedia Commons</a>
                        (free licence – see page for author &amp; terms)</p>
                <?php endif; ?>
                <div class="details-body">
                    <h1 class="details-title"><?= e($ad['title']) ?></h1>
                    <div class="details-meta">
                        <span><i class="fa-solid fa-location-dot"></i><?= e($ad['location']) ?></span>
                        <span><i class="fa-regular fa-calendar"></i>Posted on <?= e(format_date($ad['created_at'])) ?> (<?= e(time_ago($ad['created_at'])) ?>)</span>
                        <span><i class="fa-regular fa-eye"></i><?= number_format((int) $ad['views']) ?> views</span>
                        <span><i class="fa-solid fa-hashtag"></i>Ad ID <?= (int) $ad['id'] ?></span>
                    </div>

                    <div class="spec-grid">
                        <div class="spec"><small>Category</small><strong><i class="fa-solid <?= e($meta['icon']) ?>"></i> <?= e($ad['category_name']) ?></strong></div>
                        <div class="spec"><small>Condition</small><strong><?= e($ad['item_condition']) ?></strong></div>
                        <div class="spec"><small>Location</small><strong><?= e($ad['location']) ?></strong></div>
                        <div class="spec"><small>Posted</small><strong><?= e(format_date($ad['created_at'])) ?></strong></div>
                    </div>

                    <h2 style="font-size:1.15rem">Description</h2>
                    <p class="description"><?= e($ad['description']) ?></p>
                </div>
            </div>
        </div>

        <!-- ============ Sidebar ============ -->
        <aside class="side-sticky">
            <div class="side-card">
                <div class="price-big"><?= e(format_price($ad['price'])) ?></div>
                <span class="status-pill <?= $isSold ? 'sold' : 'available' ?>"><i class="fa-solid <?= $isSold ? 'fa-circle-xmark' : 'fa-circle-check' ?>"></i> <?= e($ad['status']) ?></span>

                <div class="seller">
                    <div class="seller__avatar"><?= e(strtoupper(mb_substr($ad['seller_name'], 0, 1, 'UTF-8'))) ?></div>
                    <div>
                        <strong><?= e($ad['seller_name']) ?></strong>
                        <small>Member since <?= e(date('M Y', strtotime($ad['seller_since']))) ?></small>
                    </div>
                </div>

                <?php if ($isOwner): ?>
                    <div class="alert alert-info"><i class="fa-solid fa-circle-info"></i><span>This is your own advertisement.</span></div>
                    <div class="stack">
                        <a class="btn btn-primary" href="edit-ad.php?id=<?= (int) $ad['id'] ?>"><i class="fa-solid fa-pen"></i> Edit ad</a>
                        <a class="btn btn-light" href="my-ads.php"><i class="fa-solid fa-list-check"></i> Manage my ads</a>
                    </div>
                <?php else: ?>
                    <div class="contact-reveal">
                        <i class="fa-solid fa-phone"></i>
                        <span id="contactNumber" data-number="<?= e($ad['contact']) ?>"><?= e(mask_mobile($ad['contact'])) ?></span>
                    </div>
                    <div class="stack">
                        <?php if (is_logged_in()): ?>
                            <button type="button" class="btn btn-primary" id="revealContact"><i class="fa-solid fa-phone"></i> Contact Seller</button>
                            <a class="btn btn-primary" id="callSeller" href="tel:<?= e($ad['contact']) ?>" style="display:none"><i class="fa-solid fa-phone-volume"></i> Call now</a>
                        <?php else: ?>
                            <a class="btn btn-primary" href="login.php?next=<?= urlencode('ad-details.php?id=' . (int) $ad['id']) ?>"><i class="fa-solid fa-phone"></i> Login to view contact</a>
                        <?php endif; ?>
                        <?php if ($canMsg): ?>
                            <a class="btn btn-accent" href="#messageBox"><i class="fa-solid fa-comment-dots"></i> Send Message</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($canMsg): ?>
                <div class="side-card" id="messageBox">
                    <h3 style="margin-bottom:12px"><i class="fa-regular fa-comments" style="color:var(--primary)"></i> Message the seller</h3>
                    <?php if (is_logged_in()): ?>
                        <form method="post" action="messages.php" data-validate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="send">
                            <input type="hidden" name="ad_id" value="<?= (int) $ad['id'] ?>">
                            <div class="form-group">
                                <textarea class="form-control" name="message" rows="4" placeholder="Hi, is this still available?" data-rules="required|minlen:2|maxlen:1000" data-counter="1000" aria-label="Your message"></textarea>
                            </div>
                            <button type="submit" class="btn btn-accent btn-block js-loading"><i class="fa-solid fa-paper-plane"></i> Send message</button>
                        </form>
                    <?php else: ?>
                        <p class="text-muted" style="margin-bottom:14px">Log in to chat with the seller.</p>
                        <a href="login.php?next=<?= urlencode('ad-details.php?id=' . (int) $ad['id']) ?>" class="btn btn-accent btn-block">Login to send a message</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="side-card" style="font-size:.88rem">
                <strong style="color:var(--ink)"><i class="fa-solid fa-shield-halved" style="color:var(--primary)"></i> Safety tips</strong>
                <ul class="checklist" style="margin-top:10px">
                    <li><i class="fa-solid fa-circle-check"></i><span>Meet in a public place.</span></li>
                    <li><i class="fa-solid fa-circle-check"></i><span>Inspect the item before paying.</span></li>
                    <li><i class="fa-solid fa-circle-check"></i><span>Never share OTPs or bank passwords.</span></li>
                </ul>
            </div>
        </aside>
    </div>

    <?php if ($related): ?>
        <section style="padding-bottom:56px">
            <div class="section-head">
                <h2>Similar ads</h2>
                <a class="link-arrow" href="listings.php?category=<?= (int) $ad['category_id'] ?>">More in <?= e($ad['category_name']) ?> <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="ad-grid">
                <?php foreach ($related as $r) { render_ad_card($r); } ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
